<?php

namespace App\Http\Controllers;

use App\Models\Domain;
use App\Models\Employee;
use App\Models\Media;
use App\Models\Organization;
use App\Models\Profile;
use App\Models\Report;
use App\Models\Submission;
use App\Services\Workspace;
use App\Services\Access;
use App\Services\Analytics;
use App\Services\Branding;
use App\Services\Companies;
use App\Services\Events;
use App\Services\Onboarding;
use App\Services\PublicPage;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

/** Everything visitors can reach. Visibility is enforced here, never in the view. */
class PublicController extends Controller
{
    public function __construct(private Analytics $analytics, private PublicPage $page, private Access $access, private Companies $companies) {}

    public function home(Request $request)
    {
        if (Workspace::panel($request)) {
            return redirect(auth()->check() ? '/dashboard' : '/login');
        }

        $domain = Domain::withoutGlobalScope('tenant')->where('host', $request->getHost())->whereNotNull('verified_at')->whereNotNull('profile_id')
            ->whereHas('organization', fn ($q) => $q->whereIn('type', ['company', 'club']))->first();
        if ($domain) {
            return $this->show($request, Profile::withoutGlobalScope('tenant')->findOrFail($domain->profile_id)->path());
        }

        return auth()->check() ? redirect('/dashboard') : view('welcome');
    }

    private function member(Profile $profile): bool
    {
        $user = auth()->user();

        return $user && ($profile->employee?->user_id === $user->id || $this->access->allows($user, $profile->organization, 'profiles.view'));
    }

    /** "name" is a page at the root, "company/name" one of a company. */
    private function query(string $path)
    {
        $query = Profile::withoutGlobalScope('tenant')->with('organization', 'publishedVersion');
        if (! str_contains($path, '/')) {
            return $query->where('namespace', 0)->where('slug', $path);
        }
        [$company, $slug] = explode('/', $path, 2);
        $id = Organization::where('slug', $company)->whereIn('type', ['company', 'club'])->value('id');

        return $query->where('namespace', $id ?? -1)->where('slug', $slug);
    }

    /** Resolves a published profile the current visitor may see. */
    private function resolve(string $slug, bool $allowLocked = false): Profile
    {
        $profile = $this->query($slug)->firstOrFail();
        abort_if($profile->suspended_at || $profile->organization->suspended_at, 410);
        abort_unless($profile->publishedVersion, 404);
        if ($this->member($profile)) {
            return $profile;
        }
        abort_unless($profile->organization->isLive(), 404);
        abort_if($profile->visibility === 'private', 404);
        abort_if($profile->visible_from?->isFuture() || $profile->visible_until?->isPast(), 404);
        if (! $allowLocked && $profile->visibility === 'password') {
            abort_unless($this->unlocked($profile), 403);
        }

        return $profile;
    }

    private function unlocked(Profile $profile): bool
    {
        // Bound to the current hash: changing the password locks everyone again.
        return session("unlocked.{$profile->id}") === sha1($profile->password);
    }

    public function show(Request $request, string $slug)
    {
        if (! $this->query($slug)->exists() && ($response = $this->companyFallback($request, $slug))) {
            return $response;
        }
        $profile = $this->resolve($slug, allowLocked: true);
        if ($profile->visibility === 'password' && ! $this->member($profile) && ! $this->unlocked($profile)) {
            return response()->view('public.locked', ['profile' => $profile], 401);
        }
        if (! $this->member($profile)) {
            $this->analytics->record($request, $profile->organization_id, 'view', ['profile_id' => $profile->id]);
        }

        return $this->page->render($request, $profile, $profile->publishedVersion->snapshot);
    }

    /** /company shows the company page; the address of a former employee leads there. */
    private function companyFallback(Request $request, string $path)
    {
        [$company, $slug] = explode('/', $path, 2) + [1 => null];
        $organization = Organization::where('slug', $company)->whereIn('type', ['company', 'club'])->first();
        if (! $organization) {
            return null;
        }
        if ($slug !== null) {
            return Employee::where(['organization_id' => $organization->id, 'slug' => $slug, 'status' => 'offboarded'])->exists()
                ? redirect($organization->slug) : null;
        }
        abort_if($organization->suspended_at, 410);
        $user = auth()->user();
        $manages = $user && $this->access->allows($user, $organization, 'members.manage');
        abort_unless($organization->isLive() || $manages, 404);

        $settings = $organization->companySettings();
        if (! $manages) {
            $this->analytics->record($request, $organization->id, 'view', []);
        }

        return response()->view('public.company', [
            'company' => $organization,
            'settings' => $settings,
            'links' => $settings['links'],
            'team' => $settings['directory'] ? $this->team($organization) : collect(),
            'theme' => ($this->companies->theme($organization) ?? []) + config('themes.default'),
            'brand' => app(Branding::class)->for($organization),
            'pending' => ! $organization->isLive(),
        ])->header('X-Robots-Tag', $organization->isLive() ? 'index, follow' : 'noindex, nofollow');
    }

    /** Only people who agreed to be listed and whose page is public. */
    private function team(Organization $organization)
    {
        return Employee::with('profile.publishedVersion')->where('organization_id', $organization->id)
            ->whereIn('status', Employee::COUNTED)->where('listed', true)->orderBy('name')->get()
            ->filter(fn ($e) => $e->profile && $e->profile->publishedVersion && ! $e->profile->suspended_at && $e->profile->visibility === 'public')
            ->map(function (Employee $e) {
                $head = collect($e->profile->publishedVersion->snapshot['components'])->firstWhere('uid', Onboarding::HEADER);

                return ['name' => $e->name, 'slug' => $e->profile->slug, 'title' => $e->job_title, 'avatar' => $head['config']['avatar'] ?? ''];
            })->values();
    }

    public function unlock(Request $request, string $slug)
    {
        $profile = $this->resolve($slug, allowLocked: true);
        if (! $profile->password || ! Hash::check((string) $request->input('password'), $profile->password)) {
            return back()->withErrors(['password' => __('Falsches Passwort.')]);
        }
        $request->session()->put("unlocked.{$profile->id}", sha1($profile->password));

        return redirect(url($profile->path()));
    }

    private function component(Profile $profile, string $uid, array $types): array
    {
        $snapshot = $this->companies->compose($profile, $profile->publishedVersion->snapshot);
        $component = collect($snapshot['components'])->firstWhere('uid', $uid);
        abort_unless($component && $component['active'] && in_array($component['type'], $types, true), 404);

        return $component;
    }

    /** Counted redirect. The target comes from the published data, not the URL. */
    public function click(Request $request, string $slug, string $uid, int $index)
    {
        $profile = $this->resolve($slug);
        $component = $this->component($profile, $uid, ['links', 'social', 'commerce']);
        $url = $component['type'] === 'commerce'
            ? ($index === 999 ? $component['config']['donation_url'] : ($component['config']['products'][$index]['url'] ?? ''))
            : ($component['config']['items'][$index]['url'] ?? '');
        abort_if($url === '', 404);
        $this->analytics->record($request, $profile->organization_id, 'click', ['profile_id' => $profile->id, 'component_uid' => $uid, 'name' => mb_substr($url, 0, 80)]);

        return redirect()->away($url);
    }

    public function submit(Request $request, string $slug, string $uid, Events $events)
    {
        $profile = $this->resolve($slug);
        $component = $this->component($profile, $uid, ['contact', 'commerce']);
        $booking = $component['type'] === 'commerce';
        abort_unless($component['config'][$booking ? 'booking' : 'form'], 404);
        if ($request->filled('website')) { // honeypot
            return $this->ok('Danke, deine Nachricht wurde gesendet.');
        }
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:190',
            'message' => 'required|string|max:3000',
            'date' => $booking ? 'required|date|after:now' : 'nullable',
            'consent' => 'accepted',
        ]);
        unset($data['consent']);
        Submission::create([
            'organization_id' => $profile->organization_id, 'profile_id' => $profile->id, 'component_uid' => $uid,
            'kind' => $booking ? 'booking' : 'contact', 'data' => $data, 'visitor' => $this->analytics->visitor($request),
        ]);
        $this->analytics->record($request, $profile->organization_id, 'conversion', ['profile_id' => $profile->id, 'component_uid' => $uid, 'name' => $booking ? 'booking' : 'contact']);
        if ($recipient = $component['config']['recipient']) {
            rescue(fn () => Mail::raw(implode("\n", array_map(fn ($k, $v) => "$k: $v", array_keys($data), $data)),
                fn ($m) => $m->to($recipient)->replyTo($data['email'])->subject($profile->title)));
        }
        Tenant::run($profile->organization, fn () => $events->emit($profile->organization, $booking ? 'booking.requested' : 'form.submitted', $data + ['profile' => $profile->title]));

        return $this->ok('Danke, deine Nachricht wurde gesendet.');
    }

    public function vote(Request $request, string $slug, string $uid)
    {
        $profile = $this->resolve($slug);
        $component = $this->component($profile, $uid, ['widget']);
        $option = (int) $request->validate(['option' => 'required|integer|min:0'])['option'];
        abort_unless(isset($component['config']['options'][$option]), 422);
        $visitor = $this->analytics->visitor($request);
        $exists = Submission::withoutGlobalScope('tenant')->where(['profile_id' => $profile->id, 'component_uid' => $uid, 'kind' => 'vote', 'visitor' => $visitor])->exists();
        if (! $exists) {
            Submission::create(['organization_id' => $profile->organization_id, 'profile_id' => $profile->id, 'component_uid' => $uid, 'kind' => 'vote', 'data' => ['option' => $option], 'visitor' => $visitor]);
        }

        return $this->ok('Danke für deine Stimme.');
    }

    public function vcard(string $slug, string $uid)
    {
        $profile = $this->resolve($slug);
        $c = $this->component($profile, $uid, ['contact'])['config'];
        abort_unless($c['vcard'], 404);
        $escape = fn (string $v) => str_replace(['\\', ';', ',', "\r", "\n"], ['\\\\', '\;', '\,', '', '\n'], $v);
        $lines = ['BEGIN:VCARD', 'VERSION:3.0', 'FN:'.$escape($profile->title), 'N:'.$escape($profile->title).';;;;'];
        foreach (['EMAIL' => $c['email'], 'TEL' => $c['phone']] as $key => $value) {
            if ($value) {
                $lines[] = "$key:".$escape($value);
            }
        }
        if ($c['address']) {
            $lines[] = 'ADR:;;'.$escape($c['address']).';;;;';
        }
        if ($profile->namespace) {
            $lines[] = 'ORG:'.$escape($profile->organization->name);
            if ($title = $profile->employee?->job_title) {
                $lines[] = 'TITLE:'.$escape($title);
            }
        }
        $lines[] = 'URL:'.url($profile->path());
        $lines[] = 'END:VCARD';

        return response(implode("\r\n", $lines)."\r\n", 200, [
            'Content-Type' => 'text/vcard; charset=utf-8', 'Content-Disposition' => 'attachment; filename="'.$profile->slug.'.vcf"',
        ]);
    }

    /** Custom event beacon: POST /e/{slug} {name, type} */
    public function beacon(Request $request, string $slug)
    {
        $profile = $this->resolve($slug);
        $data = $request->validate(['name' => 'required|string|max:80', 'type' => 'nullable|in:custom,conversion']);
        $this->analytics->record($request, $profile->organization_id, $data['type'] ?? 'custom', ['profile_id' => $profile->id, 'name' => $data['name']]);

        return response()->noContent();
    }

    public function report(Request $request, string $slug, Events $events)
    {
        $profile = $this->query($slug)->whereNotNull('published_version_id')->first();
        $company = $profile ? null : Organization::where('slug', $slug)->whereIn('type', ['company', 'club'])->firstOrFail();
        $path = $profile?->path() ?? $company->slug;
        if ($request->isMethod('get')) {
            return view('public.report', ['title' => $profile?->title ?? $company->name, 'path' => $path]);
        }
        $data = $request->validate([
            'reason' => 'required|in:spam,abuse,fraud,copyright,privacy,other',
            'details' => 'nullable|string|max:2000', 'reporter_email' => 'nullable|email',
        ]);
        if ($profile) {
            Report::create($data + ['profile_id' => $profile->id]);
        } else {
            $company->forceFill(['reported_at' => now(), 'report_note' => mb_substr(trim($data['reason'].': '.($data['details'] ?? '').' '.($data['reporter_email'] ?? '')), 0, 1000)])->save();
        }
        $this->audit('report.created', $profile ? ['profile' => $profile->id] : ['organization' => $company->id]);

        return redirect(url($path))->with('status', __('Danke, die Meldung wird geprüft.'));
    }

    /** Media is private unless a public profile or page needs it. */
    public function media(Request $request, string $uuid)
    {
        $media = Media::withoutGlobalScope('tenant')->where('uuid', $uuid)->firstOrFail();
        $user = $request->user();
        $member = $user && $this->access->allows($user, $media->organization, 'profiles.view');
        $member = $member || ($user && $this->ownsOrNeeds($user->id, $media));
        abort_unless($member || $this->companies->isPublicLogo($media) || ($media->organization->isLive() && $this->isPublished($media)), 404);

        $thumb = $request->boolean('thumb') && $media->thumb_path;
        $disk = \Illuminate\Support\Facades\Storage::disk('local');
        abort_unless($disk->exists($path = $thumb ? $media->thumb_path : $media->path), 404);

        return response()->file($disk->path($path), [
            'Content-Type' => $thumb ? 'image/webp' : $media->mime,
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cache-Control' => $member ? 'private, max-age=600' : 'public, max-age=3600',
            'Content-Disposition' => str_starts_with($media->mime, 'text/') ? 'attachment' : 'inline',
        ]);
    }

    /** Employees may see the company logo and the pictures on their own page, also before approval. */
    private function ownsOrNeeds(int $userId, Media $media): bool
    {
        $employee = Employee::where(['organization_id' => $media->organization_id, 'user_id' => $userId, 'status' => 'active'])->first();

        return $employee && (($media->organization->company['logo'] ?? null) === $media->uuid
            || ($employee->profile && str_contains(json_encode($employee->profile->components->pluck('config')), $media->uuid)));
    }

    private function isPublished(Media $media): bool
    {
        $profiles = Profile::withoutGlobalScope('tenant')->with('publishedVersion')
            ->where('organization_id', $media->organization_id)->whereNotNull('published_version_id')
            ->whereNull('suspended_at')->get();
        foreach ($profiles as $profile) {
            if ($profile->visibility === 'private' || ($profile->visibility === 'password' && ! $this->unlocked($profile))
                || $profile->visible_from?->isFuture() || $profile->visible_until?->isPast()) {
                continue;
            }
            if (str_contains(json_encode([$profile->publishedVersion?->snapshot, $profile->seo]), $media->uuid)) {
                return true;
            }
        }

        return false;
    }
}
