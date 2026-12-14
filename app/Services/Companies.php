<?php

namespace App\Services;

use App\Models\Media;
use App\Models\Organization;
use App\Models\Profile;
use App\Models\Theme;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Company and club accounts: creation, approval and the parts they put on employee pages. */
class Companies
{
    public const LINK_BLOCK = 'companylinks';

    public function __construct(private Accounts $accounts, private Slugs $slugs, private Components $components, private Settings $settings) {}

    public function create(User $owner, string $type, string $name, string $slug): Organization
    {
        return DB::transaction(function () use ($owner, $type, $name, $slug) {
            $this->slugs->claim($slug);
            // Open mode still needs a confirmed address of the owner.
            $open = $owner->is_super_admin || ($this->open() && $owner->hasVerifiedEmail());
            $organization = $this->accounts->createOrganization($owner, $name, ['type' => $type, 'slug' => $slug, 'approved_at' => $open ? now() : null]);
            $owner->forceFill(['current_organization_id' => $organization->id])->save();

            return $organization;
        });
    }

    public function open(): bool
    {
        return $this->settings->get('company_approval', 'verify') === 'open';
    }

    /** After the owner confirmed their address. Returns a company that still has to be set up. */
    public function ownerVerified(User $user): ?Organization
    {
        $owned = $user->memberships()->with('organization', 'role')->get()
            ->filter(fn ($m) => $m->role->key === 'owner' && $m->organization->isCompany())->pluck('organization');
        if ($this->open()) {
            $owned->reject(fn ($o) => $o->rejected_at)->each(fn ($o) => $this->approve($o));
        }

        return $owned->first(fn ($o) => ! $o->companySettings()['setup_done'] && $o->id === $user->current_organization_id);
    }

    public function approve(Organization $organization): void
    {
        $organization->forceFill(['approved_at' => $organization->approved_at ?? now(), 'rejected_at' => null, 'review_requested_at' => null])->save();
    }

    public function reject(Organization $organization): void
    {
        $organization->forceFill(['approved_at' => null, 'rejected_at' => now(), 'review_requested_at' => null])->save();
    }

    /** Called after DNS verification: proving the domain is enough to go live. */
    public function domainVerified(Organization $organization): void
    {
        if ($organization->isCompany() && ! $organization->approved_at && ! $organization->rejected_at) {
            $this->approve($organization);
        }
    }

    /** Company links as they are stored: cleaned, with a stable id. */
    public function links(array $rows): array
    {
        return collect($rows)->take(30)->map(fn ($row) => [
            'id' => preg_match('/^[a-z0-9]{8}$/', $row['id'] ?? '') ? $row['id'] : Str::lower(Str::random(8)),
            'title' => mb_substr(trim((string) ($row['title'] ?? '')), 0, 100),
            'url' => $this->components->url(trim((string) ($row['url'] ?? '')), false),
            'description' => mb_substr(trim((string) ($row['description'] ?? '')), 0, 200),
            'icon' => preg_match('/^bx[sl]?-[a-z0-9-]+$/', (string) ($row['icon'] ?? '')) ? $row['icon'] : '',
            'required' => ! empty($row['required']),
        ])->filter(fn ($link) => $link['url'] !== '')->values()->all();
    }

    /** The links one employee gets: all mandatory ones plus those chosen for them. */
    public function linksFor(Organization $organization, ?array $chosen): array
    {
        return array_values(array_filter($organization->companySettings()['links'],
            fn ($link) => $link['required'] || in_array($link['id'], $chosen ?? [], true)));
    }

    /** A company link in the shape of an item of the links block. */
    public function item(array $link): array
    {
        return ['title' => $link['title'], 'url' => $link['url'], 'description' => $link['description'], 'icon' => $link['icon'],
            'new_tab' => true, 'active' => true, 'starts_at' => '', 'ends_at' => ''];
    }

    public function theme(Organization $organization): ?array
    {
        $settings = $organization->companySettings();
        $tokens = $settings['theme_id']
            ? Theme::where(fn ($q) => $q->whereNull('organization_id')->orWhere('organization_id', $organization->id))->find($settings['theme_id'])?->tokens
            : null;
        if ($settings['color']) {
            $tokens = ['primary' => $settings['color'], 'on_primary' => $this->readableOn($settings['color'])] + ($tokens ?? []);
        }

        return $tokens;
    }

    public function readableOn(string $hex): string
    {
        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');

        return (0.299 * $r + 0.587 * $g + 0.114 * $b) > 150 ? '#0b0f14' : '#ffffff';
    }

    /**
     * What visitors get for an employee page. Company parts are added when the
     * page is shown, so a changed link applies to everybody at once.
     */
    public function compose(Profile $profile, array $snapshot): array
    {
        if (! $profile->namespace || ! ($employee = $profile->employee)) {
            return $snapshot;
        }
        $organization = $profile->organization;
        $settings = $organization->companySettings();
        if ($settings['mode'] === 'suggest') {
            return $snapshot;
        }
        $components = $snapshot['components'];
        if ($settings['mode'] === 'strict') {
            $components = array_values(array_filter($components, fn ($c) => in_array($c['uid'], [Onboarding::HEADER, Onboarding::CONTACT], true)));
        }
        $block = fn (string $uid, string $type, array $config) => ['uid' => $uid, 'type' => $type, 'config' => $config, 'style' => [], 'active' => true];

        $added = [$block('companycard', 'company', [
            'name' => $organization->name, 'slug' => $organization->slug, 'logo' => $settings['logo'],
            'website' => $settings['website'], 'address' => $settings['address'],
        ])];
        if ($links = $this->linksFor($organization, $employee->link_ids)) {
            $added[] = $block(self::LINK_BLOCK, 'links', ['title' => '', 'preview' => false, 'items' => array_map($this->item(...), $links)]);
        }
        $after = collect($components)->search(fn ($c) => $c['type'] === 'header');
        $after = $after === false ? 0 : $after + 1;
        // Who someone is comes first: name, then their introduction, then the company.
        if (($components[$after]['uid'] ?? null) === Onboarding::ABOUT) {
            $after++;
        }
        array_splice($components, $after, 0, $added);

        $design = $snapshot['design'];
        // The company's look wins over personal choices.
        $design = array_diff_key($design, array_flip(['background', 'background2', 'background_image', 'primary', 'ring', ...array_keys(Components::LOOK)]));
        $design['layout'] = 'flow';

        return ['components' => $components, 'design' => $design, 'theme' => $this->theme($organization) ?? []] + $snapshot;
    }

    /** True for the logo of a company that visitors may see. */
    public function isPublicLogo(Media $media): bool
    {
        $organization = $media->organization;

        return $organization->isCompany() && $organization->isLive() && $organization->companySettings()['logo'] === $media->uuid;
    }
}
