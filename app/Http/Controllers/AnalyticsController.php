<?php

namespace App\Http\Controllers;

use App\Models\AnalyticsEvent;
use App\Models\Goal;
use App\Models\Profile;
use App\Models\Submission;
use App\Services\Analytics;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    public function __construct(private Analytics $analytics) {}

    private function parameters(Request $request): array
    {
        $data = $request->validate([
            'from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from', 'profile_id' => 'nullable|integer',
            'compare_id' => 'nullable|integer', 'campaign' => 'nullable|string|max:80', 'device' => 'nullable|in:desktop,mobile,tablet',
        ]);
        $to = isset($data['to']) ? Carbon::parse($data['to'])->endOfDay() : now()->endOfDay();
        $from = isset($data['from']) ? Carbon::parse($data['from'])->startOfDay() : $to->copy()->subDays(29)->startOfDay();
        // The plan decides how far back history is visible.
        $days = $this->limits()->limit($this->org(), 'analytics_days');
        $earliest = now()->subDays(min($days ?? 730, 730))->startOfDay();
        $from = $from->max($earliest);

        return [$from, $to->max($from), $data];
    }

    public function index(Request $request)
    {
        [$from, $to, $filter] = $this->parameters($request);
        $length = (int) $from->diffInDays($to) + 1;
        $previous = $this->analytics->report($from->copy()->subDays($length), $to->copy()->subDays($length), $filter);

        return view('analytics', [
            'from' => $from, 'to' => $to, 'filter' => $filter,
            'report' => $this->analytics->report($from, $to, $filter),
            'previous' => $previous,
            'comparison' => empty($filter['compare_id']) ? null : $this->analytics->report($from, $to, ['profile_id' => $filter['compare_id']] + $filter),
            'profiles' => Profile::orderBy('title')->get(),
            'goals' => Goal::all(),
        ]);
    }

    public function live()
    {
        $since = now()->subMinutes(5);

        return response()->json([
            'visitors' => AnalyticsEvent::where('created_at', '>=', $since)->distinct()->count('visitor'),
            'events' => AnalyticsEvent::where('created_at', '>=', $since)->latest('id')->limit(8)->get(['type', 'country', 'device', 'created_at'])
                ->map(fn ($e) => ['type' => $e->type, 'info' => trim($e->country.' '.$e->device), 'ago' => $e->created_at->diffForHumans()]),
        ]);
    }

    public function export(Request $request, string $format)
    {
        [$from, $to, $filter] = $this->parameters($request);
        $report = $this->analytics->report($from, $to, $filter);
        $name = 'analytics-'.$from->toDateString().'_'.$to->toDateString();
        if ($format === 'csv') {
            return response($this->analytics->csv($report), 200, ['Content-Type' => 'text/csv; charset=utf-8', 'Content-Disposition' => "attachment; filename=$name.csv"]);
        }
        abort_unless($format === 'pdf', 404);
        $pdf = new Dompdf;
        $pdf->loadHtml(view('pdf.report', compact('report', 'from', 'to'))->render());
        $pdf->render();

        return response($pdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => "attachment; filename=$name.pdf"]);
    }

    public function storeGoal(Request $request)
    {
        Goal::create($request->validate(['name' => 'required|string|max:80', 'type' => 'required|in:click,custom,conversion', 'match' => 'nullable|string|max:80']));

        return $this->ok('Gespeichert.');
    }

    public function deleteGoal(Goal $goal)
    {
        $goal->delete();

        return $this->ok('Gelöscht.');
    }

    public function inbox()
    {
        return view('inbox', ['submissions' => Submission::with('profile')->whereIn('kind', ['contact', 'booking'])->latest('id')->paginate(30)]);
    }

    public function deleteSubmission(Submission $submission)
    {
        $submission->delete();
        $this->audit('privacy.submission_deleted', ['id' => $submission->id]);

        return $this->ok('Gelöscht.');
    }
}
