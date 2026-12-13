<?php

namespace App\Http\Controllers;

use App\Models\Media;
use App\Models\PluginInstallation;
use App\Models\Profile;
use App\Models\ProfileVersion;
use App\Models\Template;
use App\Models\Theme;
use App\Services\Profiles;
use App\Services\PublicPage;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function __construct(private Profiles $profiles) {}

    public function index()
    {
        return view('profiles.index', [
            'profiles' => Profile::latest('updated_at')->paginate(24),
            'templates' => Template::where(fn ($q) => $q->whereNull('organization_id')->orWhere('organization_id', $this->org()->id))->get(),
        ]);
    }

    public static function slugRules(?int $ignore = null): array
    {
        return ['required', 'string', 'min:3', 'max:60', 'regex:/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])$/',
            Rule::notIn(config('platform.reserved_slugs')), Rule::unique('profiles', 'slug')->ignore($ignore)];
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:100',
            'slug' => self::slugRules(),
            'kind' => ['required', Rule::in(array_keys(config('platform.kinds')))],
            'template' => 'nullable|integer',
        ]);
        $this->limits()->ensureRoom($this->org(), 'profiles');
        $template = empty($data['template']) ? null : Template::where(fn ($q) => $q->whereNull('organization_id')->orWhere('organization_id', $this->org()->id))->findOrFail($data['template']);
        unset($data['template']);
        $profile = Profile::create($data);
        if ($template) {
            $this->profiles->restore($profile, $template->snapshot);
        } else {
            $this->profiles->saveDraft($profile, [['type' => 'header', 'config' => ['name' => $data['title']]]], []);
        }
        $this->audit('profile.created', ['profile' => $profile->id]);

        return redirect()->route('profiles.edit', $profile);
    }

    public function edit(Profile $profile)
    {
        $allowed = array_filter(config('components'), fn ($c) => empty($c['feature']) || $this->limits()->has($this->org(), $c['feature']));

        return view('profiles.builder', [
            'profile' => $profile,
            'state' => [
                'components' => $profile->components()->get()->map(fn ($c) => $c->only('uid', 'type', 'config', 'style', 'active'))->all(),
                'design' => $profile->design,
            ],
            'schema' => array_map(fn ($c) => ['label' => __($c['label']), 'fields' => $this->translated($c['fields'])] + $c, $allowed),
            'media' => Media::latest('id')->limit(300)->get()->map(fn ($m) => ['uuid' => $m->uuid, 'name' => $m->name, 'mime' => $m->mime]),
            'themes' => Theme::where(fn ($q) => $q->whereNull('organization_id')->orWhere('organization_id', $this->org()->id))->get(),
            'versions' => $profile->versions()->with('user')->limit(20)->get(),
            'plugins' => PluginInstallation::with('plugin')->where('active', true)->get(),
        ]);
    }

    private function translated(array $fields): array
    {
        return array_map(function (array $field) {
            $field[1] = __($field[1]);
            if ($field[0] === 'list') {
                $field[2] = $this->translated($field[2]);
            }

            return $field;
        }, $fields);
    }

    public function draft(Request $request, Profile $profile)
    {
        $data = $request->validate(['components' => 'present|array|max:100', 'design' => 'present|array']);
        foreach ($data['components'] as $component) {
            $feature = config('components.'.($component['type'] ?? '').'.feature');
            if ($feature) {
                $this->limits()->ensureFeature($this->org(), $feature);
            }
        }
        $this->profiles->saveDraft($profile, $data['components'], $data['design']);

        return response()->json(['saved' => true]);
    }

    public function settings(Request $request, Profile $profile)
    {
        $data = $request->validate([
            'title' => 'required|string|max:100',
            'slug' => self::slugRules($profile->id),
            'kind' => ['required', Rule::in(array_keys(config('platform.kinds')))],
            'theme_id' => ['nullable', Rule::exists('themes', 'id')->where(fn ($q) => $q->whereNull('organization_id')->orWhere('organization_id', $this->org()->id))],
            'visibility' => 'required|in:public,unlisted,private,password',
            'password' => 'nullable|string|min:6|max:100',
            'visible_from' => 'nullable|date',
            'visible_until' => 'nullable|date|after:visible_from',
            'seo.title' => 'nullable|string|max:120',
            'seo.description' => 'nullable|string|max:300',
            'seo.canonical' => 'nullable|url:http,https',
            'seo.noindex' => 'nullable|boolean',
            'seo.image' => 'nullable|uuid',
        ]);
        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['password'] = \Illuminate\Support\Facades\Hash::make($data['password']);
        }
        if ($data['visibility'] === 'password' && empty($data['password']) && ! $profile->password) {
            return back()->withErrors(['password' => __('Bitte ein Passwort setzen.')]);
        }
        $profile->update($data + ['seo' => []]);
        $this->audit('profile.settings', ['profile' => $profile->id, 'visibility' => $profile->visibility]);

        return $this->ok('Gespeichert.');
    }

    public function publish(Request $request, Profile $profile)
    {
        $this->profiles->publish($profile, $request->user()->id);
        $this->audit('profile.published', ['profile' => $profile->id]);

        return $this->ok('Veröffentlicht.');
    }

    public function unpublish(Profile $profile)
    {
        $profile->update(['published_version_id' => null, 'published_at' => null]);

        return $this->ok('Veröffentlichung zurückgezogen.');
    }

    public function preview(Request $request, Profile $profile, PublicPage $page)
    {
        return $page->render($request, $profile, $this->profiles->snapshot($profile), preview: true);
    }

    public function restore(Profile $profile, ProfileVersion $version)
    {
        abort_unless($version->profile_id === $profile->id, 404);
        $this->profiles->restore($profile, $version->snapshot);

        return $this->ok('Version in den Entwurf übernommen.');
    }

    public function saveTemplate(Request $request, Profile $profile)
    {
        $data = $request->validate(['name' => 'required|string|max:80']);
        Template::create($data + ['organization_id' => $this->org()->id, 'snapshot' => $this->profiles->snapshot($profile)]);

        return $this->ok('Vorlage gespeichert.');
    }

    public function destroy(Profile $profile)
    {
        $profile->delete();
        $this->audit('profile.deleted', ['profile' => $profile->id]);

        return redirect()->route('profiles.index')->with('status', __('Profil gelöscht.'));
    }
}
