<?php

namespace App\Http\Controllers;

use App\Models\Plugin;
use App\Services\PluginRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DeveloperController extends Controller
{
    public function index(Request $request)
    {
        $docs = fn (string $file) => Str::markdown((string) @file_get_contents(base_path("docs/$file")), ['html_input' => 'strip']);

        return view('developers', [
            'api' => $docs('api.md'),
            'plugins' => $docs('plugins.md'),
            'changelog' => Str::markdown((string) @file_get_contents(base_path('CHANGELOG.md')), ['html_input' => 'strip']),
            'own' => $request->user() ? Plugin::where('developer_id', $request->user()->id)->latest('id')->get() : collect(),
        ]);
    }

    public function join(Request $request)
    {
        $request->validate(['terms' => 'accepted']);
        $request->user()->forceFill(['is_developer' => true])->save();

        return $this->ok('Entwicklerkonto aktiviert.');
    }

    public function submit(Request $request, PluginRegistry $registry)
    {
        abort_unless($request->user()->is_developer, 403);
        $data = $request->validate(['manifest' => 'required|string|max:100000']);
        $manifest = $registry->manifest($data['manifest']);
        $foreign = Plugin::where('slug', $manifest['slug'])->where('developer_id', '!=', $request->user()->id)->exists();
        if ($foreign || Plugin::where('slug', $manifest['slug'])->where('version', $manifest['version'])->exists()) {
            throw ValidationException::withMessages(['manifest' => __('Slug ist vergeben oder die Version existiert bereits.')]);
        }
        Plugin::create(['developer_id' => $request->user()->id, 'slug' => $manifest['slug'], 'name' => mb_substr($manifest['name'], 0, 100), 'version' => $manifest['version'], 'manifest' => $manifest]);

        return $this->ok('Eingereicht. Das Plugin wird geprüft.');
    }
}
