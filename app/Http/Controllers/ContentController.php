<?php

namespace App\Http\Controllers;

use App\Models\Media;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\PageVersion;
use App\Models\Redirect;
use App\Models\Term;
use App\Models\Theme;
use App\Services\Components;
use App\Services\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** CMS: pages, posts, landing pages, navigation and redirects. */
class ContentController extends Controller
{
    public function index(Request $request)
    {
        return view('content.index', [
            'pages' => Page::with('author', 'terms')
                ->when($request->query('type'), fn ($q, $v) => $q->where('type', $v))
                ->when($request->query('q'), fn ($q, $v) => $q->where('title', 'like', "%$v%"))
                ->latest('updated_at')->paginate(30)->withQueryString(),
            'navigation' => NavigationItem::orderBy('position')->get(),
            'redirects' => Redirect::orderBy('from_path')->get(),
        ]);
    }

    public function form(Seo $seo, ?Page $page = null)
    {
        $page ??= new Page(['type' => 'page', 'status' => 'draft', 'locale' => app()->getLocale()]);

        return view('content.form', [
            'page' => $page,
            'media' => Media::where('mime', 'like', 'image/%')->latest('id')->limit(200)->get(),
            'themes' => Theme::where(fn ($q) => $q->whereNull('organization_id')->orWhere('organization_id', $this->org()->id))->get(),
            'categories' => $page->exists ? $page->terms->where('type', 'category')->pluck('name')->implode(', ') : '',
            'tags' => $page->exists ? $page->terms->where('type', 'tag')->pluck('name')->implode(', ') : '',
            'hints' => $page->exists ? $seo->analyse($page->title, $page->seo ?? [], (string) $page->body) : [],
        ]);
    }

    public function save(Request $request, Components $components, ?Page $page = null)
    {
        $request->merge(['slug' => Str::slug((string) ($request->input('slug') ?: $request->input('title')))]);
        $data = $request->validate([
            'type' => 'required|in:page,post,landing',
            'locale' => ['required', Rule::in(array_keys(config('platform.locales')))],
            'title' => 'required|string|max:200',
            'slug' => ['required', 'max:120', Rule::unique('pages')->where('organization_id', $this->org()->id)->where('locale', $request->input('locale'))->ignore($page?->id)],
            'excerpt' => 'nullable|string|max:500',
            'body' => 'nullable|string|max:200000',
            'status' => 'required|in:draft,published,archived',
            'publish_at' => 'nullable|date',
            'media_id' => ['nullable', Rule::exists('media', 'id')->where('organization_id', $this->org()->id)],
            'theme_id' => ['nullable', Rule::exists('themes', 'id')->where(fn ($q) => $q->whereNull('organization_id')->orWhere('organization_id', $this->org()->id))],
            'seo.title' => 'nullable|string|max:120', 'seo.description' => 'nullable|string|max:300',
            'seo.canonical' => 'nullable|url:http,https', 'seo.noindex' => 'nullable|boolean',
        ]);
        $terms = $request->validate(['categories' => 'nullable|string|max:500', 'tags' => 'nullable|string|max:500']);
        $data += ['seo' => []];

        $page = DB::transaction(function () use ($page, $data, $terms, $request) {
            if ($page) {
                $page->versions()->create(['user_id' => $request->user()->id, 'title' => $page->title, 'body' => $page->body]);
                $page->update($data);
            } else {
                $page = Page::create($data + ['author_id' => $request->user()->id]);
            }
            $ids = [];
            foreach (['category' => 'categories', 'tag' => 'tags'] as $type => $field) {
                foreach (array_filter(array_map('trim', explode(',', $terms[$field] ?? ''))) as $name) {
                    $ids[] = Term::firstOrCreate(['type' => $type, 'slug' => Str::slug($name), 'organization_id' => $this->org()->id], ['name' => mb_substr($name, 0, 80)])->id;
                }
            }
            $page->terms()->sync($ids);

            return $page;
        });
        $this->audit('content.saved', ['page' => $page->id, 'status' => $page->status]);

        return redirect()->route('content.edit', $page)->with('status', __('Gespeichert.'));
    }

    public function preview(Page $page)
    {
        return app(SiteController::class)->render($page->organization, $page, preview: true);
    }

    public function restore(Page $page, PageVersion $version)
    {
        abort_unless($version->page_id === $page->id, 404);
        $page->versions()->create(['user_id' => auth()->id(), 'title' => $page->title, 'body' => $page->body]);
        $page->update(['title' => $version->title, 'body' => $version->body]);

        return $this->ok('Version wiederhergestellt.');
    }

    public function destroy(Page $page)
    {
        $page->delete();

        return redirect()->route('content.index')->with('status', __('Gelöscht.'));
    }

    public function storeNavigation(Request $request, Components $components)
    {
        $data = $request->validate(['label' => 'required|string|max:80', 'url' => 'required|string|max:500', 'position' => 'nullable|integer|min:0|max:999']);
        $data['url'] = $components->url($data['url'], true) ?: '/';
        NavigationItem::create(['position' => $data['position'] ?? 0] + $data);

        return $this->ok('Gespeichert.');
    }

    public function deleteNavigation(NavigationItem $item)
    {
        $item->delete();

        return $this->ok('Gelöscht.');
    }

    public function storeRedirect(Request $request)
    {
        $data = $request->validate(['from_path' => 'required|string|max:190|regex:/^[a-z0-9\-\/]+$/i', 'to_url' => 'required|url:http,https|max:500', 'status' => 'required|in:301,302']);
        $data['from_path'] = trim($data['from_path'], '/');
        Redirect::updateOrCreate(['organization_id' => $this->org()->id, 'from_path' => $data['from_path']], $data);

        return $this->ok('Gespeichert.');
    }

    public function deleteRedirect(Redirect $redirect)
    {
        $redirect->delete();

        return $this->ok('Gelöscht.');
    }
}
