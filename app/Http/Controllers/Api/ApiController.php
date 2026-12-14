<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\Media;
use App\Models\Page;
use App\Models\Profile;
use App\Services\Analytics;
use App\Services\Events;
use App\Services\MediaLibrary;
use App\Services\Profiles;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** REST API v1. Envelope: {data, meta?} or {error}. */
class ApiController extends Controller
{
    private function list(Request $request, Builder $query, array $filters, array $sorts, callable $map)
    {
        foreach ($filters as $field) {
            if (is_string($value = $request->query($field))) {
                $query->where($field, $value);
            }
        }
        $sort = (string) $request->query('sort', '-id');
        $column = ltrim($sort, '-');
        abort_unless(in_array($column, [...$sorts, 'id'], true), 422, 'Unsupported sort field');
        $page = $query->orderBy($column, str_starts_with($sort, '-') ? 'desc' : 'asc')
            ->paginate(min(100, max(1, (int) $request->query('per_page', 25))));

        return response()->json([
            'data' => collect($page->items())->map($map),
            'meta' => ['page' => $page->currentPage(), 'per_page' => $page->perPage(), 'total' => $page->total(), 'last_page' => $page->lastPage()],
        ]);
    }

    private function item(array $data, int $status = 200)
    {
        return response()->json(['data' => $data], $status);
    }

    private function presentProfile(Profile $p): array
    {
        return $p->only('id', 'slug', 'title', 'kind', 'visibility') + ['url' => url($p->path()), 'published_at' => $p->published_at?->toIso8601String(), 'updated_at' => $p->updated_at->toIso8601String()];
    }

    private function presentPage(Page $p): array
    {
        return $p->only('id', 'type', 'locale', 'slug', 'title', 'status', 'excerpt') + ['updated_at' => $p->updated_at->toIso8601String()];
    }

    public function me(Request $request)
    {
        return $this->item(['user' => $request->user()->name, 'organization' => $this->org()->only('id', 'name', 'slug'), 'scopes' => $request->user()->currentAccessToken()->abilities]);
    }

    public function profiles(Request $request)
    {
        return $this->list($request, Profile::query(), ['kind', 'visibility', 'slug'], ['title', 'created_at', 'updated_at'], fn ($p) => $this->presentProfile($p));
    }

    public function profile(Profile $profile)
    {
        return $this->item($this->presentProfile($profile) + ['components' => $profile->components->map(fn ($c) => $c->only('uid', 'type', 'config', 'style', 'active'))]);
    }

    public function createProfile(Request $request, Profiles $profiles)
    {
        $data = $request->validate([
            'title' => 'required|string|max:100', 'slug' => app(\App\Services\Slugs::class)->profileRules(\App\Support\Tenant::get()),
            'kind' => ['nullable', Rule::in(array_keys(config('platform.kinds')))],
        ]);
        $this->limits()->ensureRoom($this->org(), 'profiles');
        $profile = Profile::create($data + ['kind' => 'personal']);
        $profiles->saveDraft($profile, [['type' => 'header', 'config' => ['name' => $data['title']]]], []);

        return $this->item($this->presentProfile($profile->refresh()), 201);
    }

    public function updateProfile(Request $request, Profile $profile, Profiles $profiles)
    {
        $data = $request->validate([
            'title' => 'sometimes|string|max:100', 'visibility' => 'sometimes|in:public,unlisted,private',
            'components' => 'sometimes|array|max:100',
        ]);
        if (isset($data['components'])) {
            foreach ($data['components'] as $component) {
                if ($feature = config('components.'.($component['type'] ?? '').'.feature')) {
                    $this->limits()->ensureFeature($this->org(), $feature);
                }
            }
            $profiles->saveDraft($profile, $data['components'], $profile->design ?? []);
            unset($data['components']);
        }
        $profile->update($data);

        return $this->item($this->presentProfile($profile));
    }

    public function publishProfile(Request $request, Profile $profile, Profiles $profiles)
    {
        $profiles->publish($profile, $request->user()->id);

        return $this->item($this->presentProfile($profile->refresh()));
    }

    public function deleteProfile(Profile $profile)
    {
        $profile->delete();

        return response()->noContent();
    }

    public function analytics(Request $request, Analytics $analytics)
    {
        $data = $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date', 'profile_id' => 'nullable|integer']);
        $to = Carbon::parse($data['to'] ?? now())->endOfDay();
        $days = $this->limits()->limit($this->org(), 'analytics_days') ?? 730;
        $from = Carbon::parse($data['from'] ?? $to->copy()->subDays(29))->startOfDay()->max(now()->subDays(min(730, $days))->startOfDay());

        return $this->item($analytics->report($from, $to->max($from), $data));
    }

    public function track(Request $request, Events $events)
    {
        $data = $request->validate(['profile_id' => ['required', Rule::exists('profiles', 'id')->where('organization_id', $this->org()->id)], 'name' => 'required|string|max:80', 'type' => 'nullable|in:custom,conversion']);
        \App\Models\AnalyticsEvent::create([
            'organization_id' => $this->org()->id, 'profile_id' => $data['profile_id'], 'type' => $data['type'] ?? 'custom', 'name' => $data['name'],
            'visitor' => hash('sha256', (string) Str::uuid()), 'source' => 'api', 'device' => 'server', 'browser' => 'API', 'os' => 'API', 'created_at' => now(),
        ]);

        return $this->item(['accepted' => true], 202);
    }

    public function pages(Request $request)
    {
        return $this->list($request, Page::query(), ['type', 'status', 'locale'], ['title', 'created_at', 'updated_at'], fn ($p) => $this->presentPage($p));
    }

    public function createPage(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:200', 'body' => 'nullable|string|max:200000', 'type' => 'nullable|in:page,post,landing',
            'status' => 'nullable|in:draft,published', 'locale' => ['nullable', Rule::in(array_keys(config('platform.locales')))],
            'slug' => 'nullable|string|max:120',
        ]);
        $data['slug'] = Str::slug($data['slug'] ?? $data['title']);
        $data += ['locale' => 'de', 'type' => 'page', 'status' => 'draft'];
        abort_if(Page::where('slug', $data['slug'])->where('locale', $data['locale'])->exists(), 422, 'Slug already exists');

        return $this->item($this->presentPage(Page::create($data + ['author_id' => $request->user()->id])), 201);
    }

    public function media(Request $request)
    {
        return $this->list($request, Media::query(), ['mime', 'folder'], ['name', 'size', 'created_at'],
            fn ($m) => $m->only('id', 'uuid', 'name', 'mime', 'size', 'folder', 'version') + ['url' => $m->url()]);
    }

    public function upload(Request $request, MediaLibrary $library)
    {
        $request->validate(['file' => 'required|file|max:'.MediaLibrary::MAX_KB]);
        $media = $library->store($this->org(), $request->file('file'));

        return $this->item($media->only('id', 'uuid', 'name', 'mime', 'size') + ['url' => $media->url()], 201);
    }

    /** Licence server endpoint for self hosted installations. */
    public function licenseCheck(Request $request)
    {
        $data = $request->validate(['license' => 'required|uuid', 'installation' => 'required|uuid']);
        $license = License::where('uuid', $data['license'])->first();
        abort_unless($license, 404);
        // First installation to check in claims an unbound licence.
        if (! $license->installation_id) {
            $license->update(['installation_id' => $data['installation']]);
        }
        $status = $license->revoked_at || $license->installation_id !== $data['installation'] ? 'revoked' : 'valid';

        return $this->item(['status' => $status]);
    }
}
