<?php

namespace App\Http\Controllers;

use App\Models\Media;
use App\Models\Profile;
use App\Services\Components;
use App\Services\MediaLibrary;
use App\Services\Themes;
use Illuminate\Http\Request;

/** Look of a page: theme plus a few choices of its own. Saved into the draft. */
class DesignController extends Controller
{
    public function __construct(private Themes $themes, private Components $components) {}

    public function show(Request $request, ?Profile $profile = null)
    {
        $profiles = Profile::orderBy('title')->get();
        $profile ??= $profiles->first();
        if (! $profile) {
            return redirect()->route('dashboard')->with('status', __('Erstelle zuerst eine Seite.'));
        }

        return view('design.show', [
            'profile' => $profile,
            'profiles' => $profiles,
            'design' => $profile->design ?? [],
            'themes' => $this->themes->for($this->org()),
            'images' => Media::latest('id')->limit(300)->get()->filter(fn ($m) => str_starts_with($m->mime, 'image/')),
        ]);
    }

    public function update(Request $request, Profile $profile, MediaLibrary $library)
    {
        $data = $request->validate([
            'theme_id' => $this->themes->rule($this->org(), $profile->theme_id),
            'upload' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:5120',
        ]);
        $look = $request->only([...array_keys(Components::LOOK), 'primary', 'ring', 'background_image']);
        if ($request->file('upload')) {
            $look['background_image'] = $library->store($this->org(), $request->file('upload'))->uuid;
        } elseif (! empty($look['background_image']) && ! Media::where('uuid', $look['background_image'])->exists()) {
            $look['background_image'] = '';
        }
        // Layout settings from the editor stay; choices made here replace the old ones.
        $keep = array_intersect_key($profile->design ?? [], array_flip(['layout', 'width', 'gap', 'height']));
        $profile->update([
            'theme_id' => ($data['theme_id'] ?? null) ? (int) $data['theme_id'] : null,
            'design' => $this->components->design($keep + array_filter($look)),
        ]);

        return $request->expectsJson()
            ? response()->json(['saved' => true, 'background' => $profile->design['background_image'] ?? null])
            : $this->ok('Gespeichert.');
    }
}
