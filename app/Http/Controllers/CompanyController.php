<?php

namespace App\Http\Controllers;

use App\Models\AnalyticsEvent;
use App\Models\Employee;
use App\Models\Media;
use App\Models\Theme;
use App\Models\User;
use App\Services\Access;
use App\Services\Analytics;
use App\Services\Companies;
use App\Services\Domains;
use App\Services\Legal;
use App\Services\MediaLibrary;
use App\Services\Notifier;
use App\Services\Profiles;
use App\Services\Slugs;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The dashboard of a company or club, with its setup assistant. */
class CompanyController extends Controller
{
    public const SECTIONS = ['basics', 'design', 'links', 'rules', 'domain'];

    /** The assistant walks through the settings and ends with the team. */
    public const STEPS = ['basics', 'design', 'links', 'rules', 'domain', 'team'];

    public function __construct(private Companies $companies, private Access $access) {}

    public function index(Request $request, Analytics $analytics)
    {
        $organization = $this->org();
        if (! $organization->isCompany()) {
            return $this->create($request);
        }
        abort_unless($this->access->allows($request->user(), $organization, 'members.manage'), 403);
        $settings = $organization->companySettings();
        $employees = Employee::where('organization_id', $organization->id);

        $top = collect();
        if ($this->access->allows($request->user(), $organization, 'analytics.view')) {
            $counts = AnalyticsEvent::where('created_at', '>=', now()->subDays(30))->whereIn('type', ['view', 'click'])
                ->selectRaw('profile_id, type, count(*) as total')->groupBy('profile_id', 'type')->get()->groupBy('profile_id');
            $top = (clone $employees)->whereIn('profile_id', $counts->keys()->filter())->get()->map(fn ($e) => [
                'employee' => $e,
                'views' => (int) ($counts[$e->profile_id]->firstWhere('type', 'view')?->total ?? 0),
                'clicks' => (int) ($counts[$e->profile_id]->firstWhere('type', 'click')?->total ?? 0),
            ])->sortByDesc('views')->take(10)->values();
        }

        return view('company.index', [
            'top' => $top,
            'company' => $organization,
            'settings' => $settings,
            'active' => (clone $employees)->where('status', 'active')->count(),
            'invited' => (clone $employees)->where('status', 'invited')->count(),
            'requested' => (clone $employees)->where('status', 'requested')->count(),
            'seats' => [$this->limits()->usage($organization, 'employees'), $this->limits()->limit($organization, 'employees')],
            'report' => $this->access->allows($request->user(), $organization, 'analytics.view') ? $analytics->report(now()->subDays(13)->startOfDay(), now()->endOfDay()) : null,
            'checklist' => [
                ['basics', 'Angaben zur Firma', $settings['description'] !== '' || $settings['website'] !== ''],
                ['design', 'Logo und Design', $settings['logo'] !== ''],
                ['links', 'Firmen-Links', $settings['links'] !== []],
                ['domain', 'Domain bestätigt', $organization->domain_verified_at !== null],
                ['team', 'Erste Person eingeladen', (clone $employees)->where('status', '!=', 'offboarded')->exists()],
            ],
        ]);
    }

    public function create(Request $request)
    {
        return view('company.create', ['companies' => $this->access->organizations($request->user())->filter->isCompany()]);
    }

    /** Creates a company for somebody who already has an account. */
    public function store(Request $request, Slugs $slugs, Notifier $notifier)
    {
        $data = $request->validate([
            'type' => 'required|in:company,club',
            'company_name' => ['required', 'string', 'min:2', 'max:100', 'not_regex:#://|www\.#i'],
            'company_slug' => $slugs->companyRules(),
        ] + (app(Legal::class)->version('dpa') ? ['dpa' => 'accepted'] : []));
        abort_if($request->user()->memberships()->count() >= 10, 422, __('Du hast bereits sehr viele Organisationen.'));
        $organization = $this->companies->create($request->user(), $data['type'], $data['company_name'], $data['company_slug']);
        app(Legal::class)->acceptDpa($organization, $request->user());
        $this->audit('organization.created', ['id' => $organization->id]);
        if (! $organization->approved_at) {
            foreach (User::where('is_super_admin', true)->get() as $admin) {
                $notifier->send($admin, 'company.registered', ['name' => $organization->name]);
            }
        }

        return redirect('/company/setup');
    }

    public function acceptDpa(Request $request)
    {
        app(Legal::class)->acceptDpa($this->company(), $request->user());
        $this->audit('consent.dpa', ['version' => $this->org()->dpa_version], 'security');

        return $this->ok('Gespeichert.');
    }

    private function company()
    {
        abort_unless($this->org()->isCompany(), 404);

        return $this->org();
    }

    private function data(string $section): array
    {
        $organization = $this->company();

        return [
            'company' => $organization,
            'settings' => $organization->companySettings(),
            'section' => $section,
            'themes' => $section === 'design' ? Theme::where(fn ($q) => $q->whereNull('organization_id')->orWhere('organization_id', $organization->id))->get() : collect(),
        ];
    }

    public function section(string $section)
    {
        return view('company.section', $this->data($section) + ['wizard' => false]);
    }

    public function setup(Request $request)
    {
        $step = in_array($request->query('step'), self::STEPS, true) ? $request->query('step') : 'basics';

        return view('company.section', $this->data($step) + [
            'wizard' => true,
            'people' => Employee::where('organization_id', $this->org()->id)->where('status', '!=', 'offboarded')->count(),
            'own' => Employee::where(['organization_id' => $this->org()->id, 'user_id' => $request->user()->id])->exists(),
        ]);
    }

    public function update(Request $request, string $section, Slugs $slugs, Domains $domains, MediaLibrary $library, Profiles $profiles)
    {
        $organization = $this->company();
        match ($section) {
            'basics' => $this->saveBasics($request, $slugs, $profiles),
            'design' => $this->saveDesign($request, $library),
            'links' => $this->saveLinks($request, $profiles),
            'rules' => $this->saveRules($request),
            'domain' => $this->saveDomain($request, $domains),
        };
        $this->audit("company.$section");
        if ($request->boolean('wizard')) {
            // A new domain first shows the DNS record that has to be set.
            $stay = $section === 'domain' && $organization->domain_token && ! $organization->domain_verified_at && $organization->wasChanged('email_domain');
            $next = $stay ? 'domain' : self::STEPS[array_search($section, self::STEPS, true) + 1];

            return redirect('/company/setup?step='.$next)->with('status', __('Gespeichert.'));
        }

        return $this->ok('Gespeichert.');
    }

    private function saveBasics(Request $request, Slugs $slugs, Profiles $profiles): void
    {
        $organization = $this->org();
        $rules = [
            'name' => ['required', 'string', 'min:2', 'max:100', 'not_regex:#://|www\.#i'],
            'description' => 'nullable|string|max:1000',
            'website' => 'nullable|string|max:300',
            'email' => 'nullable|email|max:190',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:300',
            // Only changes the wording; organisations that existed before 1.3.0 start as companies.
            'type' => 'sometimes|in:company,club',
        ];
        // Once public, the address is printed on cards and QR codes.
        if (! $organization->approved_at && $request->has('slug')) {
            $rules['slug'] = $slugs->companyRules($organization);
        }
        $data = $request->validate($rules);
        $profiles->ensureAllowed($data);
        if (isset($data['slug']) && $data['slug'] !== $organization->slug) {
            $slugs->claim($data['slug'], $organization->id);
            $organization->slug = $data['slug'];
        }
        $organization->name = $data['name'];
        $organization->type = $data['type'] ?? $organization->type;
        $organization->updateCompany([
            'description' => $data['description'] ?? '', 'email' => $data['email'] ?? '', 'phone' => $data['phone'] ?? '',
            'address' => $data['address'] ?? '', 'website' => app(\App\Services\Components::class)->url(trim($data['website'] ?? ''), false),
        ]);
    }

    private function saveDesign(Request $request, MediaLibrary $library): void
    {
        $organization = $this->org();
        $data = $request->validate([
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:5120',
            'theme_id' => ['nullable', Rule::exists('themes', 'id')->where(fn ($q) => $q->whereNull('organization_id')->orWhere('organization_id', $organization->id))],
            'color' => ['nullable', 'regex:/^#[0-9a-f]{6}$/i'],
        ]);
        $values = ['theme_id' => isset($data['theme_id']) ? (int) $data['theme_id'] : null, 'color' => $request->boolean('use_color') ? ($data['color'] ?? '') : ''];
        if ($request->file('logo')) {
            $values['logo'] = $library->store($organization, $request->file('logo'))->uuid;
        } elseif ($request->boolean('remove_logo')) {
            $values['logo'] = '';
        }
        $organization->updateCompany($values);
    }

    private function saveLinks(Request $request, Profiles $profiles): void
    {
        $data = $request->validate([
            'links' => 'nullable|array|max:30',
            'links.*.title' => 'nullable|string|max:100',
            'links.*.url' => 'nullable|string|max:500',
            'links.*.description' => 'nullable|string|max:200',
            'links.*.icon' => 'nullable|string|max:40',
            'links.*.id' => 'nullable|string|max:8',
            'links.*.required' => 'nullable',
        ]);
        $links = $this->companies->links($data['links'] ?? []);
        $profiles->ensureAllowed($links);
        $this->org()->updateCompany(['links' => $links]);
    }

    private function saveRules(Request $request): void
    {
        $data = $request->validate(['mode' => ['required', Rule::in(config('platform.company_modes'))]]);
        $this->org()->updateCompany(['mode' => $data['mode'], 'directory' => $request->boolean('directory')]);
    }

    private function saveDomain(Request $request, Domains $domains): void
    {
        $data = $request->validate(['email_domain' => ['nullable', 'regex:/^([a-z0-9-]+\.)+[a-z]{2,}$/i', Rule::notIn(Domains::FREE_MAIL)]]);
        $domains->setOrganizationDomain($this->org(), $data['email_domain'] ?? null);
        $this->org()->domain_auto_join = $request->boolean('domain_auto_join');
        $this->org()->save();
    }

    public function verifyDomain(Domains $domains)
    {
        return $domains->verifyOrganization($this->company())
            ? $this->ok('Unternehmensdomain verifiziert.')
            : back()->withErrors(['email_domain' => __('TXT-Eintrag noch nicht gefunden. DNS-Änderungen können dauern.')]);
    }

    /** For companies without a domain of their own: a person looks at it. */
    public function requestReview(Notifier $notifier)
    {
        $organization = $this->company();
        if (! $organization->approved_at && ! $organization->review_requested_at) {
            $organization->forceFill(['review_requested_at' => now(), 'rejected_at' => null])->save();
            foreach (User::where('is_super_admin', true)->get() as $admin) {
                $notifier->send($admin, 'company.registered', ['name' => $organization->name]);
            }
        }

        return $this->ok('Anfrage gesendet. Die Plattform-Verwaltung prüft deinen Eintrag.');
    }

    public function finish()
    {
        $this->company()->updateCompany(['setup_done' => true]);

        return redirect('/company')->with('status', __('Die Einrichtung ist abgeschlossen.'));
    }
}
