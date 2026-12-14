<?php

namespace App\Http\Controllers;

use App\Models\Domain;
use App\Models\Media;
use App\Models\Profile;
use App\Models\Theme;
use App\Services\Domains;
use App\Services\MediaLibrary;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Media library, themes and domains. */
class LibraryController extends Controller
{
    public function __construct(private MediaLibrary $library) {}

    public function media(Request $request)
    {
        $filter = $request->validate(['q' => 'nullable|string', 'type' => 'nullable|in:image,video,audio,application,text', 'folder' => 'nullable|string', 'trash' => 'nullable|boolean']);
        $media = Media::query()
            ->when($request->boolean('trash'), fn ($q) => $q->onlyTrashed())
            ->when($filter['q'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('name', 'like', "%$v%")->orWhere('alt', 'like', "%$v%")->orWhere('category', 'like', "%$v%")))
            ->when($filter['type'] ?? null, fn ($q, $v) => $q->where('mime', 'like', "$v/%"))
            ->when($filter['folder'] ?? null, fn ($q, $v) => $q->where('folder', $v))
            ->latest('id')->paginate(36)->withQueryString();

        return view('media', [
            'media' => $media,
            'folders' => Media::where('folder', '!=', '')->distinct()->orderBy('folder')->pluck('folder'),
            'used' => $this->limits()->usage($this->org(), 'storage_mb'),
            'quota' => $this->limits()->limit($this->org(), 'storage_mb'),
        ]);
    }

    public function upload(Request $request)
    {
        $data = $request->validate(['files' => 'required|array|max:20', 'files.*' => 'file|max:'.MediaLibrary::MAX_KB, 'folder' => 'nullable|string|max:120']);
        foreach ($data['files'] as $file) {
            $this->library->store($this->org(), $file, ['folder' => trim($data['folder'] ?? '', '/ ')]);
        }
        $this->audit('media.uploaded', ['count' => count($data['files'])]);

        return $this->ok('Hochgeladen.');
    }

    public function updateMedia(Request $request, Media $media)
    {
        $data = $request->validate(['name' => 'required|string|max:200', 'alt' => 'nullable|string|max:255', 'folder' => 'nullable|string|max:120', 'category' => 'nullable|string|max:60']);
        $data['folder'] = trim($data['folder'] ?? '', '/ ');
        $media->update($data);

        return $this->ok('Gespeichert.');
    }

    public function replaceMedia(Request $request, Media $media)
    {
        $request->validate(['file' => 'required|file|max:'.MediaLibrary::MAX_KB]);
        $this->library->store($this->org(), $request->file('file'), replace: $media);

        return $this->ok('Neue Version gespeichert.');
    }

    /** First to the bin (refused while referenced), then permanently. */
    public function deleteMedia(int $id)
    {
        $media = Media::withTrashed()->findOrFail($id);
        if ($media->trashed()) {
            $this->library->purge($media);

            return $this->ok('Endgültig gelöscht.');
        }
        if ($used = $this->library->usage($media)) {
            return back()->withErrors(['media' => __('Wird noch verwendet in: :where', ['where' => implode(', ', $used)])]);
        }
        $media->delete();

        return $this->ok('In den Papierkorb verschoben.');
    }

    public function restoreMedia(int $id)
    {
        Media::onlyTrashed()->findOrFail($id)->restore();

        return $this->ok('Wiederhergestellt.');
    }

    public function themes()
    {
        return view('themes', ['themes' => Theme::where(fn ($q) => $q->whereNull('organization_id')->orWhere('organization_id', $this->org()->id))->orderBy('organization_id')->get()]);
    }

    private function themeData(Request $request): array
    {
        $rules = ['name' => 'required|string|max:80'];
        foreach (config('themes.default') as $key => $default) {
            $rules["tokens.$key"] = match (true) {
                isset(config('themes.choices')[$key]) => ['required', Rule::in(config('themes.choices')[$key])],
                is_int($default) => ['required', 'integer', 'min:0', 'max:64'],
                default => ['required', 'regex:/^#[0-9a-f]{6}$/i'],
            };
        }
        $data = $request->validate($rules);
        foreach (['radius', 'spacing'] as $key) {
            $data['tokens'][$key] = (int) $data['tokens'][$key];
        }

        return $data;
    }

    private function ownTheme(Theme $theme): Theme
    {
        abort_unless($theme->organization_id === $this->org()->id, 403);

        return $theme;
    }

    public function storeTheme(Request $request)
    {
        Theme::create($this->themeData($request) + ['organization_id' => $this->org()->id]);

        return $this->ok('Gespeichert.');
    }

    public function updateTheme(Request $request, Theme $theme)
    {
        $this->ownTheme($theme)->update($this->themeData($request));

        return $this->ok('Gespeichert.');
    }

    public function duplicateTheme(Theme $theme)
    {
        abort_unless(in_array($theme->organization_id, [null, $this->org()->id], true), 403);
        Theme::create(['organization_id' => $this->org()->id, 'name' => $theme->name.' (2)', 'tokens' => $theme->tokens]);

        return $this->ok('Dupliziert.');
    }

    public function deleteTheme(Theme $theme)
    {
        $this->ownTheme($theme)->delete();

        return $this->ok('Gelöscht.');
    }

    /** Own domains belong to companies and clubs. */
    private function forCompanies(): void
    {
        abort_unless($this->org()->isCompany(), 403, __('Eigene Domains gibt es für Unternehmen und Vereine.'));
    }

    public function domains()
    {
        $this->forCompanies();

        return view('domains', ['domains' => Domain::with('profile')->get(), 'profiles' => Profile::orderBy('title')->get()]);
    }

    public function storeDomain(Request $request)
    {
        $this->forCompanies();

        $request->merge(['host' => strtolower(trim((string) $request->input('host')))]);
        $data = $request->validate([
            'host' => ['required', 'max:190', 'regex:/^(?=.{4,190}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/', 'unique:domains,host',
                Rule::notIn([parse_url(config('app.url'), PHP_URL_HOST), $request->getHost()])],
            'profile_id' => ['nullable', Rule::exists('profiles', 'id')->where('organization_id', $this->org()->id)],
        ]);
        $this->limits()->ensureRoom($this->org(), 'domains');
        Domain::create($data + ['token' => 'vam-'.bin2hex(random_bytes(16))]);

        return $this->ok('Domain hinzugefügt. Bitte DNS-Eintrag setzen und prüfen.');
    }

    public function updateDomain(Request $request, Domain $domain)
    {
        $this->forCompanies();

        $domain->update($request->validate(['profile_id' => ['nullable', Rule::exists('profiles', 'id')->where('organization_id', $this->org()->id)]]));

        return $this->ok('Gespeichert.');
    }

    public function verifyDomain(Domain $domain, Domains $domains)
    {
        $this->forCompanies();

        return $domains->verify($domain)
            ? $this->ok('Domain verifiziert.')
            : back()->withErrors(['domain' => __('TXT-Eintrag noch nicht gefunden. DNS-Änderungen können dauern.')]);
    }

    public function deleteDomain(Domain $domain)
    {
        $this->forCompanies();

        $domain->delete();

        return $this->ok('Gelöscht.');
    }
}
