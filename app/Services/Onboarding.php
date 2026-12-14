<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Invitation;
use App\Models\Media;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\Profile;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** The way of an employee: roster entry, own page, invitation, leaving. */
class Onboarding
{
    public const HEADER = 'employeehead';
    public const CONTACT = 'employeecard';
    public const LINKS = 'employeelinks';
    public const ABOUT = 'employeeabout';

    public function __construct(private PlanLimits $limits, private Accounts $accounts, private Slugs $slugs,
        private Profiles $profiles, private Companies $companies, private Events $events, private MediaLibrary $library) {}

    /** Adds somebody to the roster and prepares their page. */
    public function add(Organization $organization, array $data, string $status = 'invited'): Employee
    {
        $email = Str::lower(trim($data['email']));
        $existing = Employee::where('organization_id', $organization->id)->where('email', $email)->first();
        if ($existing && $existing->status !== 'offboarded') {
            throw ValidationException::withMessages(['email' => __(':email ist bereits erfasst.', ['email' => $email])]);
        }
        if ($status !== 'requested') {
            $this->limits->ensureRoom($organization, 'employees');
        }

        return DB::transaction(function () use ($organization, $data, $status, $email, $existing) {
            $employee = $existing ?? new Employee(['organization_id' => $organization->id, 'email' => $email]);
            $employee->fill([
                'name' => trim($data['name']), 'status' => $status, 'user_id' => null,
                'slug' => $this->slugs->forEmployee($organization, $data['slug'] ?? $data['name'], $existing?->id),
                'job_title' => $data['job_title'] ?? null, 'department' => $data['department'] ?? null,
                'phone' => $data['phone'] ?? null, 'link_ids' => $data['link_ids'] ?? [],
            ])->save();
            if ($status !== 'requested') {
                $this->provision($employee);
            } else {
                $this->events->emit($organization, 'member.requested', ['name' => $employee->name]);
            }

            return $employee;
        });
    }

    /** Creates the page of an employee as a draft, if there is none yet. */
    public function provision(Employee $employee): Profile
    {
        if ($employee->profile) {
            return $employee->profile;
        }
        $organization = $employee->organization;

        return Tenant::run($organization, function () use ($employee, $organization) {
            $settings = $organization->companySettings();
            $profile = Profile::create([
                'organization_id' => $organization->id, 'slug' => $employee->slug, 'title' => $employee->name, 'kind' => 'personal',
                'theme_id' => $settings['mode'] === 'suggest' ? $settings['theme_id'] : null,
            ]);
            $components = [
                ['uid' => self::HEADER, 'type' => 'header', 'config' => ['name' => $employee->name, 'description' => $employee->job_title ?? '']],
                ['uid' => self::CONTACT, 'type' => 'contact', 'config' => ['email' => $employee->email, 'phone' => $employee->phone ?? '', 'vcard' => true]],
            ];
            // A suggestion becomes part of the page and can be changed freely.
            $links = $settings['mode'] === 'suggest' ? $this->companies->linksFor($organization, $employee->link_ids) : [];
            $components[] = ['uid' => self::LINKS, 'type' => 'links', 'config' => ['items' => array_map($this->companies->item(...), $links)]];
            $this->profiles->saveDraft($profile, $components, []);
            $employee->profile()->associate($profile)->save();

            return $profile;
        });
    }

    public function publish(Employee $employee, ?int $userId = null): void
    {
        $profile = $this->provision($employee);
        Tenant::run($employee->organization, fn () => $this->profiles->publish($profile->refresh(), $userId, notify: false));
    }

    /** Writes changed values into single blocks of the page and republishes it. */
    public function updatePage(Employee $employee, array $blocks, ?int $userId = null): void
    {
        $profile = $this->provision($employee);
        Tenant::run($employee->organization, function () use ($employee, $profile, $blocks, $userId) {
            $components = $profile->components()->get()->map(fn ($c) => $c->only('uid', 'type', 'config', 'style', 'active'))->keyBy('uid');
            foreach ($blocks as $uid => [$type, $values]) {
                $block = $components->get($uid) ?? ['uid' => $uid, 'type' => $type, 'config' => [], 'style' => [], 'active' => true];
                $block['config'] = $values + $block['config'];
                // The introduction belongs right below the name, not at the end of the page.
                if ($uid === self::ABOUT && ! $components->has($uid)) {
                    if (($values['body'] ?? '') === '') {
                        continue;
                    }
                    $position = $components->keys()->search(self::HEADER);
                    $after = $position === false ? 0 : $position + 1;
                    $components = $components->slice(0, $after)->union([$uid => $block])->union($components->slice($after));

                    continue;
                }
                $components->put($uid, $block);
            }
            $this->profiles->saveDraft($profile, $components->values()->all(), $profile->design ?? []);
            $profile->update(['title' => $employee->name]);
            if ($profile->published_version_id) {
                $this->profiles->publish($profile->refresh(), $userId, notify: false);
            }
        });
    }

    /**
     * Sends a personal invitation. Returns the link when the e-mail could not be
     * delivered, so the administrator can pass it on.
     */
    public function invite(Employee $employee, ?User $by, bool $mail = true): ?string
    {
        $organization = $employee->organization;
        $token = Str::random(48);
        $link = route('invite.show', $token);
        $sent = $mail && $this->mayMail($employee) && rescue(function () use ($employee, $organization, $link) {
            Mail::raw(__('Hallo :name, :org hat eine persönliche Seite für dich vorbereitet. Hier aktivierst du sie (14 Tage gültig): :link',
                ['name' => $employee->name, 'org' => $organization->name, 'link' => $link]),
                fn ($m) => $m->to($employee->email)->subject(__('Einladung zu :org', ['org' => $organization->name])));

            return true;
        }, false);
        // The log and array mailers accept a message without delivering it.
        $delivered = $sent && ! in_array(config('mail.default'), ['log', 'array'], true);

        Invitation::where(['organization_id' => $organization->id, 'email' => $employee->email])->whereNull('accepted_at')->update(['revoked_at' => now()]);
        Invitation::create([
            'organization_id' => $organization->id, 'role_id' => $this->accounts->systemRole('member')->id, 'email' => $employee->email,
            'token_hash' => hash('sha256', $token), 'expires_at' => now()->addDays(14), 'invited_by' => $by?->id,
            'proves_email' => $delivered,
        ]);
        $employee->forceFill(['invited_at' => now()])->save();

        return $delivered ? null : $link;
    }

    /** Invitations must not become a way to flood somebody's mailbox. */
    private function mayMail(Employee $employee): bool
    {
        if ($employee->invited_at?->gt(now()->subMinutes(10))) {
            return false;
        }
        // Companies nobody has checked yet get a much smaller daily amount.
        $organization = $employee->organization;

        return RateLimiter::attempt("invite-mail:{$organization->id}", $organization->approved_at ? 500 : 20, fn () => true, 86400);
    }

    /** Connects an account with its roster entry and puts the page online. */
    public function activate(Employee $employee, User $user): void
    {
        DB::transaction(function () use ($employee, $user) {
            Membership::firstOrCreate(['organization_id' => $employee->organization_id, 'user_id' => $user->id],
                ['role_id' => $this->accounts->systemRole('member')->id]);
            $employee->forceFill(['user_id' => $user->id, 'status' => 'active'])->save();
        });
        // The account is connected even if moderation rejects the page.
        rescue(fn () => $this->publish($employee, $user->id));
    }

    /** Approves a request made through the join link. */
    public function approve(Employee $employee): void
    {
        $this->limits->ensureRoom($employee->organization, 'employees');
        $this->activate($employee, $employee->user);
    }

    /** Somebody who registered and may belong to this company, via join link or verified domain. */
    public function join(Organization $organization, User $user): Employee
    {
        $employee = Employee::where('organization_id', $organization->id)->where('email', Str::lower($user->email))->first();
        if ($employee && $employee->status === 'active') {
            return $employee;
        }
        $domainMatches = $user->email_verified_at && $organization->domain_verified_at
            && Str::lower(Str::after($user->email, '@')) === $organization->email_domain;
        // An entry prepared by an administrator only needs the proof that the address is theirs.
        $invited = $employee && $employee->status === 'invited' && $user->email_verified_at;

        if (! $employee || $employee->status === 'offboarded') {
            $employee = $this->add($organization, ['name' => $user->name, 'email' => $user->email], 'requested');
        }
        $employee->forceFill(['user_id' => $user->id])->save();

        if ($invited) {
            $this->activate($employee, $user);
        } elseif ($domainMatches) {
            $limit = $this->limits->limit($organization, 'employees');
            if ($limit === null || $this->limits->usage($organization, 'employees') < $limit) {
                $this->activate($employee, $user);
            }
        }

        return $employee->refresh();
    }

    /** Removes the page and the access. The row stays so old links lead to the company page. */
    public function offboard(Employee $employee): void
    {
        DB::transaction(function () use ($employee) {
            $userId = $employee->user_id;
            $profile = $employee->profile;
            $photos = $profile ? $this->photos($profile) : [];
            $employee->forceFill(['status' => 'offboarded', 'user_id' => null, 'profile_id' => null, 'job_title' => null, 'department' => null, 'phone' => null, 'link_ids' => []])->save();
            $profile?->delete();
            $this->discard($employee->organization, $photos, $userId);
            Invitation::where(['organization_id' => $employee->organization_id, 'email' => $employee->email])->whereNull('accepted_at')->update(['revoked_at' => now()]);
            // Only plain employee access is taken away, never an administrator role.
            if ($userId) {
                Membership::where(['organization_id' => $employee->organization_id, 'user_id' => $userId])
                    ->whereHas('role', fn ($q) => $q->where('key', 'member'))->get()->each->delete();
            }
        });
    }

    /** Uploads referenced by the header of a page. */
    public function photos(Profile $profile): array
    {
        return $profile->components()->where('type', 'header')->get()->map(fn ($c) => $c->config['avatar'] ?? '')->filter()->values()->all();
    }

    /** Deletes photos a person uploaded themselves once nothing uses them any more. */
    public function discard(Organization $organization, array $uuids, ?int $userId): void
    {
        if (! $userId || ! $uuids) {
            return;
        }
        Tenant::run($organization, function () use ($organization, $uuids, $userId) {
            foreach (Media::where('organization_id', $organization->id)->whereIn('uuid', $uuids)->where('user_id', $userId)->get() as $media) {
                if (! $this->library->usage($media)) {
                    $this->library->purge($media);
                }
            }
        });
    }

    /** Employees that wait for this person: verified company domains add matching users. */
    public function autoJoin(User $user): void
    {
        if (! $user->email_verified_at) {
            return;
        }
        $email = Str::lower($user->email);
        foreach (Employee::with('organization')->where('email', $email)->where('status', 'requested')->where('user_id', $user->id)->get() as $employee) {
            rescue(fn () => $this->join($employee->organization, $user));
        }
        $organizations = Organization::where('email_domain', Str::after($email, '@'))->where('domain_auto_join', true)
            ->whereNotNull('domain_verified_at')->whereNull('suspended_at')->get();
        foreach ($organizations as $organization) {
            if ($organization->isCompany()) {
                rescue(fn () => $this->join($organization, $user));
            } else {
                $this->accounts->autoJoin($user, $organization);
            }
        }
    }
}
