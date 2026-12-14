<?php

namespace App\Http\Controllers;

use App\Models\AnalyticsEvent;
use App\Models\Employee;
use App\Models\Theme;
use App\Services\Companies;
use App\Services\Components;
use App\Services\MediaLibrary;
use App\Services\Onboarding;
use App\Services\Profiles;
use App\Support\Tenant;
use Illuminate\Http\Request;

/**
 * The simple editor of an employee for their own page. What can be changed
 * depends on the rule the company has chosen; the server enforces it.
 */
class MyPageController extends Controller
{
    public function __construct(private Onboarding $onboarding, private Companies $companies) {}

    private function employee(Request $request): Employee
    {
        $mine = Employee::with('organization', 'profile')->where('user_id', $request->user()->id)->where('status', 'active')->get();
        $employee = $mine->firstWhere('organization_id', $this->org()->id) ?? $mine->first();
        abort_unless($employee, 404);
        abort_if($employee->organization->suspended_at, 403, __('Diese Organisation ist gesperrt.'));

        return $employee;
    }

    public function show(Request $request)
    {
        $employee = $this->employee($request);
        $profile = Tenant::run($employee->organization, fn () => $this->onboarding->provision($employee));
        $blocks = $profile->components()->get()->keyBy('uid');
        $stats = AnalyticsEvent::withoutGlobalScope('tenant')->where('profile_id', $profile->id)->where('created_at', '>=', now()->subDays(30));

        return view('my-page', [
            'employee' => $employee,
            'company' => $employee->organization,
            'settings' => $employee->organization->companySettings(),
            'profile' => $profile,
            'header' => $blocks->get(Onboarding::HEADER)?->config ?? [],
            'contact' => $blocks->get(Onboarding::CONTACT)?->config ?? [],
            'about' => $blocks->get(Onboarding::ABOUT)?->config['body'] ?? '',
            'ownLinks' => $blocks->get(Onboarding::LINKS)?->config['items'] ?? [],
            'themes' => Theme::whereNull('organization_id')->orWhere('organization_id', $employee->organization_id)->get(),
            'views' => (clone $stats)->where('type', 'view')->count(),
            'clicks' => (clone $stats)->where('type', 'click')->count(),
        ]);
    }

    public function update(Request $request, MediaLibrary $library, Components $components, Profiles $profiles)
    {
        $employee = $this->employee($request);
        $company = $employee->organization;
        $settings = $company->companySettings();
        $mode = $settings['mode'];

        $rules = ['photo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:5120', 'phone' => 'nullable|string|max:50', 'email' => 'nullable|email|max:190'];
        if ($mode !== 'strict') {
            $rules += [
                'display_name' => 'nullable|string|max:100', 'location' => 'nullable|string|max:100', 'about' => 'nullable|string|max:2000',
                'links' => 'nullable|array|max:20', 'links.*.title' => 'nullable|string|max:100', 'links.*.url' => 'nullable|string|max:500',
                'links.*.icon' => 'nullable|string|max:40',
            ];
        }
        if ($mode === 'suggest') {
            $rules += ['job_title' => 'nullable|string|max:100', 'theme_id' => 'nullable|integer'];
        }
        $data = $request->validate($rules);
        $profiles->ensureAllowed(collect($data)->except('photo')->all());

        $header = [];
        $previous = $employee->profile ? $this->onboarding->photos($employee->profile) : [];
        if ($request->file('photo')) {
            $header['avatar'] = $library->store($company, $request->file('photo'))->uuid;
        } elseif ($request->boolean('remove_photo')) {
            $header['avatar'] = '';
        }
        $text = fn (string $key) => trim((string) ($data[$key] ?? ''));
        $blocks = [];
        $contact = ['phone' => mb_substr($text('phone'), 0, 50), 'email' => $text('email')];

        if ($mode !== 'strict') {
            $header += ['display_name' => $text('display_name'), 'location' => $text('location')];
            $items = collect($data['links'] ?? [])->map(fn ($row) => [
                'title' => mb_substr(trim((string) ($row['title'] ?? '')), 0, 100),
                'url' => $components->url(trim((string) ($row['url'] ?? '')), false),
                'description' => mb_substr((string) ($row['description'] ?? ''), 0, 200),
                'icon' => preg_match('/^bx[sl]?-[a-z0-9-]+$/', (string) ($row['icon'] ?? '')) ? $row['icon'] : '',
                'new_tab' => true, 'active' => true, 'starts_at' => '', 'ends_at' => '',
            ])->filter(fn ($item) => $item['url'] !== '')->values()->all();
            $blocks[Onboarding::LINKS] = ['links', ['items' => $items]];
            $blocks[Onboarding::ABOUT] = ['text', ['body' => $text('about'), 'heading' => '', 'align' => 'left']];
        }
        if ($mode === 'suggest') {
            $employee->job_title = $text('job_title') ?: null;
            $header['description'] = $text('job_title');
            $theme = ($data['theme_id'] ?? null) ? Theme::where(fn ($q) => $q->whereNull('organization_id')->orWhere('organization_id', $company->id))->find($data['theme_id']) : null;
            $employee->profile?->update(['theme_id' => $theme?->id]);
        }
        $blocks = [Onboarding::HEADER => ['header', $header], Onboarding::CONTACT => ['contact', $contact]] + $blocks;

        $employee->listed = $request->boolean('listed');
        $employee->phone = $contact['phone'] ?: null;
        // Mandatory links come with the company anyway; only optional ones are a choice.
        if ($mode === 'locked') {
            $employee->link_ids = array_values(array_intersect((array) $request->input('link_ids', []), array_column($settings['links'], 'id')));
        }
        $employee->save();
        $this->onboarding->updatePage($employee, $blocks, $request->user()->id);
        if (array_key_exists('avatar', $header)) {
            $this->onboarding->discard($company, $previous, $request->user()->id);
        }
        $this->audit('employee.page', ['id' => $employee->id]);

        return $this->ok('Gespeichert. Deine Seite ist aktuell.');
    }
}
