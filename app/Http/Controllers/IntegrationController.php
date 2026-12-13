<?php

namespace App\Http\Controllers;

use App\Models\Automation;
use App\Models\Plugin;
use App\Models\PluginInstallation;
use App\Models\Webhook;
use App\Models\WebhookDelivery;
use App\Jobs\DeliverWebhook;
use App\Jobs\RunAutomation;
use App\Services\Automations;
use App\Services\PluginRegistry;
use App\Services\SafeHttp;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

/** API keys, webhooks, automations and installed plugins. */
class IntegrationController extends Controller
{
    public const SCOPES = [
        'profiles:read', 'profiles:write', 'analytics:read', 'pages:read', 'pages:write', 'media:read', 'media:write', 'events:write',
    ];

    public function index(Request $request)
    {
        return view('integrations', [
            'tokens' => PersonalAccessToken::where('organization_id', $this->org()->id)->latest('id')->get(),
            'webhooks' => Webhook::with(['deliveries' => fn ($q) => $q->limit(50)])->get(),
            'installations' => PluginInstallation::with('plugin')->get(),
            'plugins' => Plugin::where('status', 'approved')->orderBy('name')->orderByDesc('id')->get()->unique('slug'),
            'registry' => app(PluginRegistry::class),
            'scopes' => self::SCOPES,
        ]);
    }

    private function require(string $feature): void
    {
        $this->limits()->ensureFeature($this->org(), $feature);
    }

    public function createToken(Request $request)
    {
        $this->require('api');
        $data = $request->validate(['name' => 'required|string|max:60', 'scopes' => 'required|array', 'scopes.*' => [Rule::in(self::SCOPES)], 'days' => 'nullable|integer|min:1|max:730']);
        $token = $request->user()->createToken($data['name'], $data['scopes'], empty($data['days']) ? null : now()->addDays((int) $data['days']));
        $token->accessToken->forceFill(['organization_id' => $this->org()->id])->save();
        $this->audit('api_key.created', ['name' => $data['name']], 'security');

        return back()->with('secret', $token->plainTextToken);
    }

    private function token(int $id): PersonalAccessToken
    {
        return PersonalAccessToken::where('organization_id', $this->org()->id)->findOrFail($id);
    }

    public function rotateToken(Request $request, int $id)
    {
        $old = $this->token($id);
        abort_unless($old->tokenable_id === $request->user()->id, 403, __('Nur der Ersteller kann einen Schlüssel rotieren.'));
        $new = $request->user()->createToken($old->name, $old->abilities, $old->expires_at);
        $new->accessToken->forceFill(['organization_id' => $old->organization_id])->save();
        $old->delete();
        $this->audit('api_key.rotated', [], 'security');

        return back()->with('secret', $new->plainTextToken);
    }

    public function revokeToken(int $id)
    {
        $this->token($id)->delete();
        $this->audit('api_key.revoked', [], 'security');

        return $this->ok('Widerrufen.');
    }

    private function safeUrl(string $url, SafeHttp $http): void
    {
        try {
            $http->inspect($url);
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages(['url' => __('Diese Adresse ist nicht erlaubt.')]);
        }
    }

    public function storeWebhook(Request $request, SafeHttp $http)
    {
        $this->require('integrations');
        $data = $request->validate(['url' => 'required|url:https|max:500', 'events' => 'required|array', 'events.*' => [Rule::in(array_keys(config('platform.events')))]]);
        $this->safeUrl($data['url'], $http);
        $secret = 'whsec_'.Str::random(40);
        Webhook::create($data + ['secret' => $secret]);
        $this->audit('webhook.created', ['url' => $data['url']]);

        return back()->with('secret', $secret);
    }

    public function deleteWebhook(Webhook $webhook)
    {
        $webhook->delete();

        return $this->ok('Gelöscht.');
    }

    public function redeliver(Webhook $webhook, WebhookDelivery $delivery)
    {
        abort_unless($delivery->webhook_id === $webhook->id, 404);
        $delivery->update(['delivered_at' => null, 'attempts' => 0, 'error' => null, 'next_attempt_at' => now()]);
        DeliverWebhook::dispatch($delivery->id);

        return $this->ok('Erneute Zustellung angestossen.');
    }

    public function automations()
    {
        return view('automations', ['automations' => Automation::with(['runs' => fn ($q) => $q->limit(100)])->get()]);
    }

    private function steps(array $steps, int $depth = 0): array
    {
        $clean = [];
        foreach (array_slice($steps, 0, 25) as $step) {
            $type = $step['type'] ?? '';
            $rules = match ($type) {
                'condition' => ['field' => 'required|string|max:60', 'op' => ['required', Rule::in(Automations::OPERATORS)], 'value' => 'nullable|string|max:200'],
                'delay' => ['minutes' => 'required|integer|min:1|max:43200'],
                'email' => ['to' => 'required|email', 'subject' => 'required|string|max:200', 'body' => 'required|string|max:5000'],
                'webhook' => ['url' => 'required|url:https|max:500'],
                'chat' => ['url' => 'required|url:https|max:500', 'text' => 'required|string|max:1000'],
                'notify' => ['title' => 'required|string|max:200'],
                default => throw ValidationException::withMessages(['steps' => __('Unbekannter Schritt.')]),
            };
            $entry = ['type' => $type] + validator($step, $rules)->validate();
            if ($type === 'condition') {
                abort_if($depth >= 2, 422, __('Maximal zwei Verzweigungsebenen.'));
                $entry['then'] = $this->steps($step['then'] ?? [], $depth + 1);
                $entry['else'] = $this->steps($step['else'] ?? [], $depth + 1);
            } else {
                $entry['on_error'] = ($step['on_error'] ?? '') === 'continue' ? 'continue' : 'stop';
            }
            $clean[] = $entry;
        }

        return $clean;
    }

    public function saveAutomation(Request $request, ?Automation $automation = null)
    {
        $this->require('integrations');
        $data = $request->validate(['name' => 'required|string|max:100', 'trigger' => ['required', Rule::in(array_keys(config('platform.events')))], 'steps' => 'required|json']);
        $data['steps'] = $this->steps(json_decode($data['steps'], true));
        if (! $data['steps']) {
            return back()->withErrors(['steps' => __('Füge mindestens einen Schritt hinzu.')]);
        }
        $data['active'] = $request->boolean('active');
        $automation ? $automation->update($data) : Automation::create($data);
        $this->audit('automation.saved', ['name' => $data['name']]);

        return $this->ok('Gespeichert.');
    }

    public function testAutomation(Automation $automation, Automations $automations)
    {
        $run = $automations->start($automation, ['name' => 'Test', 'email' => auth()->user()->email, 'message' => 'Test', 'profile' => 'Test']);
        RunAutomation::dispatchSync($run->id);

        return $this->ok('Testlauf ausgeführt, siehe Protokoll.');
    }

    public function deleteAutomation(Automation $automation)
    {
        $automation->delete();

        return $this->ok('Gelöscht.');
    }

    public function installPlugin(Plugin $plugin, PluginRegistry $registry)
    {
        $this->require('integrations');
        $registry->install($this->org(), $plugin);
        $this->audit('plugin.installed', ['slug' => $plugin->slug, 'version' => $plugin->version]);

        return $this->ok('Plugin installiert.');
    }

    public function configurePlugin(Request $request, PluginInstallation $installation)
    {
        $config = [];
        foreach ($installation->plugin->manifest['settings'] ?? [] as $setting) {
            $key = $setting['key'] ?? '';
            $config[$key] = mb_substr((string) $request->input("config.$key"), 0, 500);
        }
        $installation->update(['config' => $config, 'active' => $request->boolean('active')]);

        return $this->ok('Gespeichert.');
    }

    public function uninstallPlugin(PluginInstallation $installation)
    {
        $installation->delete();
        $this->audit('plugin.uninstalled', ['slug' => $installation->slug]);

        return $this->ok('Deinstalliert.');
    }
}
