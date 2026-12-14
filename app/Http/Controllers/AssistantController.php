<?php

namespace App\Http\Controllers;

use App\Jobs\RunProfileSearch;
use App\Models\AiRun;
use App\Services\Components;
use App\Services\ProfileAssistant;
use App\Services\Profiles;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AssistantController extends Controller
{
    public function __construct(private ProfileAssistant $assistant) {}

    private function targets(Request $request)
    {
        $targets = $this->assistant->targets($request->user());
        abort_if($targets->isEmpty(), 404);

        return $targets;
    }

    private function run(Request $request, int $id): AiRun
    {
        $run = AiRun::where('user_id', $request->user()->id)->findOrFail($id);
        abort_unless($this->targets($request)->contains('id', $run->profile_id), 404);

        return $run;
    }

    public function index(Request $request)
    {
        $targets = $this->targets($request);
        $user = $request->user();
        $profile = $targets->firstWhere('id', (int) $request->query('profile')) ?? $targets->first();
        $run = AiRun::where('user_id', $user->id)->whereIn('profile_id', $targets->pluck('id'))->whereIn('status', ['queued', 'running', 'done', 'failed'])
            ->whereNotNull('input')->where('created_at', '>=', now()->subDays(7))->latest('id')->first();

        return view('assistant.index', [
            'targets' => $targets, 'profile' => $profile, 'run' => $run,
            'name' => $user->ai_name ?? $user->name,
            'bound' => $user->ai_name !== null,
            'remaining' => $this->assistant->remaining($user, $profile),
            'host' => parse_url((string) config('platform.ai.base_url'), PHP_URL_HOST),
        ]);
    }

    public function start(Request $request, Components $components)
    {
        $user = $request->user();
        $profile = $this->targets($request)->firstWhere('id', (int) $request->input('profile_id'));
        abort_unless($profile, 404);
        $data = $request->validate([
            'hint' => 'nullable|string|max:120', 'links' => 'nullable|string|max:2000',
            'consent' => $user->ai_consented_at ? 'nullable' : 'accepted',
        ]);

        $name = trim(preg_replace('/\s+/u', ' ', $user->name));
        $fail = fn (string $field, string $message) => throw ValidationException::withMessages([$field => __($message)]);
        if (! preg_match('/^\p{L}[\p{L}\'’.-]*( \p{L}[\p{L}\'’.-]*)+$/u', $name)) {
            $fail('name', 'Trage unter «Mein Konto» deinen Vor- und Nachnamen ein.');
        }
        if ($user->ai_name !== null && mb_strtolower($user->ai_name) !== mb_strtolower($name)) {
            $fail('name', 'Der Assistent ist an den Namen deiner ersten Suche gebunden. Wende dich an den Betreiber, wenn sich dein Name geändert hat.');
        }
        if ($this->assistant->remaining($user, $profile) === 0) {
            $fail('limit', 'Dein Kontingent für diesen Monat ist aufgebraucht.');
        }
        if (AiRun::where('user_id', $user->id)->latest('id')->first()?->pending()) {
            $fail('limit', 'Eine Suche läuft bereits.');
        }
        $links = collect(preg_split('/\s+/', (string) ($data['links'] ?? ''), -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($l) => $components->url($l, false))->filter()->unique()->take(5)->values()->all();
        if (! $links && in_array(config('platform.ai.search'), ['none', null, ''], true)) {
            $fail('links', 'Gib mindestens einen eigenen Link an.');
        }

        $user->forceFill(['ai_name' => $user->ai_name ?? $name, 'ai_consented_at' => $user->ai_consented_at ?? now()])->save();
        $run = AiRun::create(['user_id' => $user->id, 'profile_id' => $profile->id,
            'input' => ['name' => $name, 'hint' => trim((string) ($data['hint'] ?? '')), 'links' => $links]]);
        $this->audit('assistant.search', ['run' => $run->id, 'name' => $name]);
        RunProfileSearch::dispatch($run->id);

        return redirect('/assistant?profile='.$profile->id);
    }

    public function status(Request $request, int $run)
    {
        $run = $this->run($request, $run);

        return response()->json(['pending' => $run->pending()]);
    }

    public function apply(Request $request, Profiles $profiles, int $run)
    {
        $run = $this->run($request, $run);
        abort_unless($run->status === 'done' && $run->result, 404);
        $data = $request->validate(['take' => 'required|array', 'take.*' => 'integer|min:0', 'text' => 'nullable|array', 'text.*' => 'nullable|string|max:900']);
        // Addresses come from the stored findings; only the wording may be edited.
        $rows = collect($run->result['suggestions'])->only($data['take'])
            ->map(fn ($row, $i) => ['text' => trim(strip_tags((string) ($data['text'][$i] ?? $row['text'])))] + $row)->values();
        abort_if($rows->isEmpty(), 422);
        $profiles->ensureAllowed($rows->all());
        $profile = $run->profile;
        Tenant::run($profile->organization, fn () => $this->assistant->apply($profile, $rows, $request->user()->id));
        $run->update(['status' => 'applied', 'result' => null]);
        $this->audit('assistant.apply', ['run' => $run->id, 'items' => $rows->count()]);

        if ($profile->employee) {
            return redirect('/my-page')->with('status', __('Übernommen. Deine Seite ist aktuell.'));
        }
        // The editor works inside the workspace the page belongs to.
        $request->user()->forceFill(['current_organization_id' => $profile->organization_id])->save();

        return redirect('/profiles/'.$profile->id.'/edit')->with('status', __('Übernommen. Prüfe den Entwurf und veröffentliche ihn.'));
    }

    public function discard(Request $request, int $run)
    {
        $this->run($request, $run)->update(['status' => 'discarded', 'result' => null]);

        return redirect('/assistant');
    }
}
