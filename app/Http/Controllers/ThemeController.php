<?php

namespace App\Http\Controllers;

use App\Models\Theme;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The themes everybody chooses from. Only the platform administration edits them. */
class ThemeController extends Controller
{
    public function index()
    {
        return view('admin.themes', ['themes' => Theme::whereNull('organization_id')->orderBy('premium')->orderBy('id')->get()]);
    }

    private function data(Request $request): array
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

        return $data + ['premium' => $request->boolean('premium')];
    }

    private function platform(Theme $theme): Theme
    {
        abort_unless($theme->organization_id === null, 404);

        return $theme;
    }

    public function store(Request $request)
    {
        $theme = Theme::create($this->data($request));
        $this->audit('theme.created', ['theme' => $theme->id]);

        return $this->ok('Gespeichert.');
    }

    public function update(Request $request, Theme $theme)
    {
        $this->platform($theme)->update($this->data($request));
        $this->audit('theme.updated', ['theme' => $theme->id]);

        return $this->ok('Gespeichert.');
    }

    public function duplicate(Theme $theme)
    {
        $this->platform($theme)->replicate()->fill(['name' => $theme->name.' (2)'])->save();

        return $this->ok('Dupliziert.');
    }

    public function destroy(Theme $theme)
    {
        $this->platform($theme)->delete();
        $this->audit('theme.deleted', ['theme' => $theme->id]);

        return $this->ok('Gelöscht.');
    }
}
