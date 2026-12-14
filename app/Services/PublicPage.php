<?php

namespace App\Services;

use App\Models\AnalyticsEvent;
use App\Models\Media;
use App\Models\PluginInstallation;
use App\Models\Profile;
use App\Models\Submission;
use Illuminate\Http\Request;

/** Renders a profile snapshot for visitors and for the builder preview. */
class PublicPage
{
    public function __construct(private Branding $branding, private PlanLimits $limits, private PluginRegistry $plugins,
        private Settings $settings, private Companies $companies) {}

    public function render(Request $request, Profile $profile, array $snapshot, bool $preview = false)
    {
        $organization = $profile->organization;
        $snapshot = $this->companies->compose($profile, $snapshot);
        $now = now()->setTimezone('Europe/Zurich')->format('Y-m-d\TH:i');
        $inWindow = fn (array $i) => ($i['active'] ?? true)
            && (empty($i['starts_at']) || $i['starts_at'] <= $now)
            && (empty($i['ends_at']) || $i['ends_at'] > $now);

        $components = [];
        foreach ($snapshot['components'] as $component) {
            if (! $component['active']) {
                continue;
            }
            $feature = config("components.{$component['type']}.feature");
            if ($feature && ! $this->limits->has($organization, $feature)) {
                continue;
            }
            if ($component['type'] === 'links') {
                // Keys stay the original index, click tracking relies on it.
                $component['config']['items'] = array_filter($component['config']['items'], $inWindow);
            }
            $component['extra'] = $this->extra($profile, $component);
            $components[] = $component;
        }

        $seo = $profile->seo ?? [];
        $header = collect($components)->firstWhere('type', 'header');
        $noindex = $preview || ! $organization->isLive() || $profile->visibility !== 'public' || ! empty($seo['noindex']) || $profile->visible_until;

        return response()->view('public.profile', [
            'profile' => $profile,
            'design' => $snapshot['design'],
            'theme' => $this->theme($snapshot['theme'] ?: [], $snapshot['design']),
            'components' => $components,
            'preview' => $preview,
            'pending' => ! $preview && ! $organization->isLive(),
            'noindex' => (bool) $noindex,
            'brand' => $this->branding->for($organization),
            'hidePlatform' => $this->limits->has($organization, 'remove_branding'),
            'meta' => [
                'title' => $seo['title'] ?? $snapshot['title'],
                'description' => $seo['description'] ?? ($header['config']['description'] ?? ''),
                'canonical' => $seo['canonical'] ?? $this->canonical($profile),
                'image' => ! empty($seo['image']) ? route('media.show', $seo['image']) : (! empty($header['config']['avatar']) ? route('media.show', $header['config']['avatar']) : null),
            ],
            'tracking' => [
                'ga4' => preg_match('/^G-[A-Z0-9]+$/', (string) ($g = $this->settings->get('tracking.ga4', null, $organization->id))) ? $g : null,
                'gtm' => preg_match('/^GTM-[A-Z0-9]+$/', (string) ($t = $this->settings->get('tracking.gtm', null, $organization->id))) ? $t : null,
                'matomo_url' => $this->settings->get('tracking.matomo_url', null, $organization->id),
                'matomo_site' => (int) $this->settings->get('tracking.matomo_site', 0, $organization->id),
            ],
        ])->header('X-Robots-Tag', $noindex ? 'noindex, nofollow' : 'index, follow');
    }

    /** The theme with the person's own choices on top. */
    public function theme(array $tokens, array $design): array
    {
        $theme = $tokens + config('themes.default');
        foreach (['font', 'button', 'card'] as $key) {
            $theme[$key] = $design[$key] ?? $theme[$key];
        }
        if (! empty($design['primary'])) {
            $theme['primary'] = $design['primary'];
            $theme['on_primary'] = $this->companies->readableOn($design['primary']);
        }
        $theme['radius'] = match ($design['corners'] ?? null) {
            'square' => 2, 'rounded' => 16, 'pill' => 32, default => $theme['radius'],
        };

        return $theme;
    }

    public function canonical(Profile $profile): string
    {
        $domain = $profile->domains()->withoutGlobalScope('tenant')->whereNotNull('verified_at')->first();

        return $domain ? 'https://'.$domain->host : url($profile->path());
    }

    private function extra(Profile $profile, array $component): array
    {
        $scope = fn () => Submission::withoutGlobalScope('tenant')->where('profile_id', $profile->id)->where('component_uid', $component['uid']);

        return match ($component['type']) {
            'stats' => collect($component['config']['items'])->map(function ($item) use ($profile) {
                if ($item['source'] === 'manual') {
                    return $item['value'];
                }
                $query = AnalyticsEvent::withoutGlobalScope('tenant')->where('profile_id', $profile->id);

                return (string) match ($item['source']) {
                    'views' => $query->where('type', 'view')->count(),
                    'clicks' => $query->where('type', 'click')->count(),
                    default => $query->distinct()->count('visitor'),
                };
            })->all(),
            'widget' => $component['config']['mode'] === 'poll'
                ? $scope()->where('kind', 'vote')->get()->countBy(fn ($s) => $s->data['option'])->all() : [],
            'media', 'header', 'commerce' => Media::withoutGlobalScope('tenant')->where('organization_id', $profile->organization_id)
                ->whereIn('uuid', $this->uuids($component['config']))->get()->keyBy('uuid')->all(),
            'plugin' => ($i = PluginInstallation::withoutGlobalScope('tenant')->with('plugin')->where('organization_id', $profile->organization_id)->find($component['config']['installation']))
                ? ['html' => $this->plugins->widget($i), 'script' => in_array('widget:script', $i->granted, true)] : [],
            default => [],
        };
    }

    private function uuids(array $config): array
    {
        $found = [];
        array_walk_recursive($config, function ($value) use (&$found) {
            if (is_string($value) && preg_match('/^[0-9a-f-]{36}$/', $value)) {
                $found[] = $value;
            }
        });

        return $found;
    }
}
