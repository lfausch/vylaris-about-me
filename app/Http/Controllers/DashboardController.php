<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use App\Models\Submission;
use App\Services\Access;
use App\Services\Analytics;
use App\Services\Branding;
use App\Services\Monitoring;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    public function index(Analytics $analytics, Access $access)
    {
        $org = $this->org();
        $can = fn (string $p) => $access->allows(auth()->user(), $org, $p);

        return view('dashboard', [
            'report' => $can('analytics.view') ? $analytics->report(now()->subDays(13)->startOfDay(), now()->endOfDay()) : null,
            'profiles' => $can('profiles.view') ? Profile::latest('updated_at')->limit(6)->get() : collect(),
            'submissions' => $can('profiles.edit') ? Submission::with('profile')->whereIn('kind', ['contact', 'booking'])->latest('id')->limit(5)->get() : collect(),
        ]);
    }

    public function status(Monitoring $monitoring)
    {
        $m = $monitoring->measure();
        $services = ['Web' => true, 'Datenbank' => $m['database'], 'Hintergrundprozesse' => $m['cron_ok']];

        return request()->expectsJson()
            ? response()->json(['status' => in_array(false, $services, true) ? 'degraded' : 'ok', 'services' => $services])
            : view('status', ['services' => $services]);
    }

    public function legal(string $doc, Branding $branding)
    {
        $text = $branding->for(\App\Support\Tenant::get())[$doc];

        return view('legal', ['title' => ['imprint' => 'Impressum', 'privacy' => 'Datenschutz', 'terms' => 'Nutzungsbedingungen'][$doc], 'html' => Str::markdown($text, ['html_input' => 'strip', 'allow_unsafe_links' => false])]);
    }
}
