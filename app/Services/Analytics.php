<?php

namespace App\Services;

use App\Models\AnalyticsEvent;
use App\Models\Goal;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Cookie free analytics. The visitor id is a keyed hash of ip and user agent
 * that rotates daily; the raw values are never stored.
 */
class Analytics
{
    public function visitor(Request $request): string
    {
        return hash_hmac('sha256', $request->ip().'|'.$request->userAgent().'|'.now()->toDateString(), config('app.key'));
    }

    public function record(Request $request, int $organizationId, string $type, array $data = []): ?AnalyticsEvent
    {
        $agent = (string) $request->userAgent();
        if ($agent === '' || preg_match('/bot|crawl|spider|slurp|preview|curl|wget/i', $agent) || $request->header('DNT') === '1' || $request->header('Sec-GPC') === '1') {
            return null;
        }
        $referrer = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST) ?: null;
        if ($referrer === $request->getHost()) {
            $referrer = null;
        }
        $utm = fn (string $key) => is_string($v = $request->query("utm_$key")) ? mb_substr($v, 0, 80) : null;
        $country = strtoupper((string) $request->header('CF-IPCountry', $request->header('X-Country-Code', '')));

        return AnalyticsEvent::create($data + [
            'organization_id' => $organizationId,
            'type' => $type,
            'visitor' => $this->visitor($request),
            'referrer' => $referrer ? mb_substr($referrer, 0, 120) : null,
            'source' => $this->source($referrer, $utm('source')),
            'utm_source' => $utm('source'),
            'utm_medium' => $utm('medium'),
            'utm_campaign' => $utm('campaign'),
            'country' => preg_match('/^[A-Z]{2}$/', $country) ? $country : null,
            'device' => preg_match('/iPad|Tablet/i', $agent) ? 'tablet' : (preg_match('/Mobi|Android|iPhone/i', $agent) ? 'mobile' : 'desktop'),
            'browser' => $this->first($agent, ['Edg' => 'Edge', 'OPR' => 'Opera', 'Firefox' => 'Firefox', 'Chrome' => 'Chrome', 'Safari' => 'Safari']),
            'os' => $this->first($agent, ['Android' => 'Android', 'iPhone' => 'iOS', 'iPad' => 'iOS', 'Windows' => 'Windows', 'Mac OS' => 'macOS', 'Linux' => 'Linux']),
            'created_at' => now(),
        ]);
    }

    private function first(string $agent, array $map): string
    {
        foreach ($map as $needle => $label) {
            if (str_contains($agent, $needle)) {
                return $label;
            }
        }

        return 'Other';
    }

    private function source(?string $referrer, ?string $utm): string
    {
        if ($utm) {
            return 'campaign';
        }
        if (! $referrer) {
            return 'direct';
        }
        if (preg_match('/google|bing|duckduckgo|ecosia|yahoo|qwant/', $referrer)) {
            return 'search';
        }

        return preg_match('/instagram|facebook|t\.co$|twitter|linkedin|tiktok|youtube|reddit|mastodon|threads/', $referrer) ? 'social' : 'referral';
    }

    public function report(CarbonInterface $from, CarbonInterface $to, array $filter = []): array
    {
        $query = fn () => AnalyticsEvent::query()
            ->whereBetween('created_at', [$from, $to])
            ->when($filter['profile_id'] ?? null, fn ($q, $v) => $q->where('profile_id', $v))
            ->when($filter['campaign'] ?? null, fn ($q, $v) => $q->where('utm_campaign', $v))
            ->when($filter['device'] ?? null, fn ($q, $v) => $q->where('device', $v));

        $views = $query()->where('type', 'view')->count();
        $clicks = $query()->where('type', 'click')->count();
        $conversions = $query()->where('type', 'conversion')->count();
        $visitors = $query()->distinct()->count('visitor');

        $top = fn (string $column, ?string $type = null) => $query()
            ->when($type, fn ($q) => $q->where('type', $type))->whereNotNull($column)
            ->selectRaw("$column as label, count(*) as total")->groupBy($column)->orderByDesc('total')->limit(10)
            ->pluck('total', 'label')->all();

        $days = [];
        for ($day = $from->toImmutable()->startOfDay(); $day <= $to; $day = $day->addDay()) {
            $days[$day->toDateString()] = ['view' => 0, 'click' => 0];
        }
        $rows = $query()->whereIn('type', ['view', 'click'])
            ->selectRaw('date(created_at) as d, type, count(*) as c')->groupByRaw('date(created_at), type')->get();
        foreach ($rows as $row) {
            if (isset($days[$row->d])) {
                $days[$row->d][$row->type] = (int) $row->c;
            }
        }

        $goals = Goal::all()->map(function (Goal $goal) use ($query, $visitors) {
            $count = $query()->where('type', $goal->type)
                ->when($goal->match, fn ($q) => $q->where(fn ($w) => $w->where('name', $goal->match)->orWhere('component_uid', $goal->match)))
                ->distinct()->count('visitor');

            return ['name' => $goal->name, 'count' => $count, 'rate' => $visitors ? round($count / $visitors * 100, 1) : 0];
        })->all();

        return [
            'views' => $views,
            'visitors' => $visitors,
            'clicks' => $clicks,
            'conversions' => $conversions,
            'ctr' => $views ? round($clicks / $views * 100, 1) : 0,
            'conversion_rate' => $visitors ? round($conversions / $visitors * 100, 1) : 0,
            'days' => $days,
            'referrers' => $top('referrer'),
            'sources' => $top('source'),
            'countries' => $top('country'),
            'devices' => $top('device'),
            'browsers' => $top('browser'),
            'systems' => $top('os'),
            'campaigns' => $top('utm_campaign'),
            'components' => $top('component_uid', 'click'),
            'events' => $top('name', 'custom'),
            'goals' => $goals,
        ];
    }

    public function csv(array $report): string
    {
        $out = fopen('php://temp', 'r+');
        $put = fn (array $row) => fputcsv($out, array_map(
            fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v, $row), ';', '"', '');
        $put(['section', 'key', 'views', 'clicks']);
        foreach (['views', 'visitors', 'clicks', 'conversions', 'ctr', 'conversion_rate'] as $key) {
            $put(['total', $key, $report[$key], '']);
        }
        foreach ($report['days'] as $day => $row) {
            $put(['day', $day, $row['view'], $row['click']]);
        }
        foreach (['referrers', 'sources', 'countries', 'devices', 'browsers', 'systems', 'campaigns', 'events'] as $section) {
            foreach ($report[$section] as $label => $total) {
                $put([$section, Str::limit((string) $label, 200), $total, '']);
            }
        }
        rewind($out);

        return stream_get_contents($out);
    }
}
