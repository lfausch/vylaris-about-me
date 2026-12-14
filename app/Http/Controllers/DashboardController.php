<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use App\Models\Profile;
use App\Models\Submission;
use App\Services\Access;
use App\Services\Analytics;
use App\Services\Monitoring;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    public function index(Analytics $analytics, Access $access)
    {
        $org = $this->org();
        $menu = app(\App\Services\Navigation::class);
        // Employees without rights have exactly one thing to do here: their page.
        if ($menu->employeeOnly(auth()->user(), $org)) {
            return redirect()->route('my-page');
        }
        // Who runs a company starts in its administration.
        if ($menu->manages(auth()->user(), $org)) {
            return redirect('/company');
        }
        $can = fn (string $p) => $access->allows(auth()->user(), $org, $p);

        return view('dashboard', [
            'report' => $can('analytics.view') ? $analytics->report(now()->subDays(13)->startOfDay(), now()->endOfDay()) : null,
            'profiles' => $can('profiles.view') ? Profile::latest('updated_at')->limit(6)->get() : collect(),
            'canCreate' => $can('profiles.edit'),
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

    public function brandFile(string $path)
    {
        abort_unless(str_starts_with($path, 'brand/') && ! str_contains($path, '..') && Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path);
    }

    public static function cronToken(): string
    {
        return substr(hash_hmac('sha256', 'web-cron', (string) config('app.key')), 0, 40);
    }

    public function cron(string $token)
    {
        abort_unless(hash_equals(self::cronToken(), $token), 404);
        ignore_user_abort(true);
        @set_time_limit(120);
        Artisan::call('platform', ['task' => 'cron']);

        return response('ok', 200, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store']);
    }

    public function legal(string $doc, \App\Services\Legal $legal)
    {
        $text = $legal->text($doc, \App\Support\Tenant::get());

        return view('legal', ['title' => \App\Services\Legal::DOCS[$doc], 'html' => Str::markdown($text, ['html_input' => 'strip', 'allow_unsafe_links' => false])]);
    }
}
