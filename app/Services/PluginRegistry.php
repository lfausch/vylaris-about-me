<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\Plugin;
use App\Models\PluginInstallation;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Plugins are declarative. They never execute PHP on the platform: a widget
 * runs in a sandboxed iframe with an opaque origin, events go to a webhook.
 */
class PluginRegistry
{
    public const PERMISSIONS = [
        'widget' => 'Widget auf Profilen anzeigen',
        'widget:script' => 'Im isolierten Widget JavaScript ausführen',
        'events:profile.published' => 'Bei Veröffentlichungen benachrichtigt werden',
        'events:form.submitted' => 'Kontaktanfragen empfangen',
        'events:booking.requested' => 'Buchungsanfragen empfangen',
    ];

    public function manifest(string $json): array
    {
        $m = json_decode($json, true);
        $errors = [];
        if (! is_array($m)) {
            $errors[] = __('Das Manifest ist kein gültiges JSON.');
        } else {
            if (! preg_match('/^[a-z0-9-]{3,60}$/', $m['slug'] ?? '')) $errors[] = 'slug';
            if (! preg_match('/^\d+\.\d+\.\d+$/', $m['version'] ?? '')) $errors[] = 'version';
            if (empty($m['name'])) $errors[] = 'name';
            if (array_diff($m['permissions'] ?? [], array_keys(self::PERMISSIONS))) $errors[] = 'permissions';
            if (! empty($m['webhook']) && ! str_starts_with($m['webhook'], 'https://')) $errors[] = 'webhook (https)';
        }
        if ($errors) {
            throw ValidationException::withMessages(['manifest' => __('Ungültige Angaben: :list', ['list' => implode(', ', $errors)])]);
        }

        return $m + ['permissions' => [], 'settings' => [], 'requires' => '1.0.0', 'description' => ''];
    }

    public function compatible(Plugin $plugin): bool
    {
        return version_compare(config('platform.version'), $plugin->manifest['requires'], '>=');
    }

    public function install(Organization $organization, Plugin $plugin): PluginInstallation
    {
        abort_unless($plugin->status === 'approved' && $this->compatible($plugin), 422);
        $installation = PluginInstallation::firstOrNew(['organization_id' => $organization->id, 'slug' => $plugin->slug]);
        $installation->fill([
            'plugin_id' => $plugin->id, 'granted' => $plugin->manifest['permissions'], 'active' => true,
        ]);
        $installation->secret ??= Str::random(48);
        $installation->save();

        return $installation;
    }

    /** Document shown inside the sandboxed iframe. */
    public function widget(PluginInstallation $installation): ?string
    {
        if (! $installation->active || ! in_array('widget', $installation->granted, true)) {
            return null;
        }
        $html = $installation->plugin->manifest['widget'] ?? '';
        foreach ($installation->config ?? [] as $key => $value) {
            $html = str_replace('{{'.$key.'}}', e($value), $html);
        }

        return $html;
    }
}
