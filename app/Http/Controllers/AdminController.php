<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Backup;
use App\Models\Invoice;
use App\Models\License;
use App\Models\LogEntry;
use App\Models\Metric;
use App\Models\ModerationAction;
use App\Models\ModerationRule;
use App\Models\NoticeTemplate;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\Plugin;
use App\Models\Profile;
use App\Models\Report;
use App\Models\UpdateRecord;
use App\Models\User;
use App\Services\Companies;
use App\Services\Notifier;
use App\Services\Audit;
use App\Services\Backups;
use App\Services\Billing;
use App\Services\BrandForm;
use App\Services\Licensing;
use App\Services\Moderation;
use App\Services\Monitoring;
use App\Services\PlanForm;
use App\Services\Settings;
use App\Services\Releases;
use App\Services\ServerConfig;
use App\Services\Updater;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

/** Platform wide administration, strictly separate from organisation admin. */
class AdminController extends Controller
{
    public function __construct(private Settings $settings) {}

    public function index(Monitoring $monitoring)
    {
        $now = $monitoring->measure();

        $alerts = $monitoring->alerts($now);

        return view('admin.index', [
            'todos' => $this->todos($now, $alerts),
            'metrics' => $now,
            'cronUrl' => url('cron/'.DashboardController::cronToken()),
            'history' => Metric::latest('created_at')->limit(96)->get()->reverse()->values(),
            'counts' => [
                'Benutzer' => User::count(), 'Organisationen' => Organization::count(), 'Seiten' => Profile::count(),
                'Offene Meldungen' => Report::whereIn('status', ['open', 'escalated'])->count(),
            ],
        ]);
    }

    /** What the operator should act on, most urgent first. */
    private function todos(array $metrics, array $alerts): array
    {
        $tasks = app(\App\Services\Navigation::class)->platformTasks();
        $problems = [
            'database' => 'Die Datenbank ist nicht erreichbar.', 'disk' => 'Der Speicher ist fast voll.', 'memory' => 'Der Arbeitsspeicher ist fast voll.',
            'cron' => 'Die Hintergrundaufgaben laufen nicht (Cron).', 'jobs' => 'Hintergrundaufträge sind fehlgeschlagen.',
            'errors' => 'Viele Aufrufe enden mit einem Fehler.', 'license' => 'Die Lizenz ist nicht gültig.',
        ];
        $todos = [];
        foreach ($alerts as $alert) {
            $todos[] = ['bx-error', __($problems[$alert]), $alert === 'license' ? '/admin/licenses' : ($alert === 'cron' ? '#technik' : '/admin/logs'), __('Ansehen')];
        }
        if ($tasks['companies']) {
            $todos[] = ['bx-buildings', __('Unternehmen oder Vereine warten auf Freischaltung: :n', ['n' => $tasks['companies']]), '/admin/organizations?filter=waiting', __('Prüfen')];
        }
        if ($tasks['reports']) {
            $todos[] = ['bx-flag', __('Offene Meldungen: :n', ['n' => $tasks['reports']]), '/admin/moderation', __('Ansehen')];
        }
        if (! app(\App\Services\Legal::class)->complete()) {
            $todos[] = ['bx-file', __('Die Rechtstexte sind noch nicht hinterlegt.'), '/admin/settings/legal', __('Ausfüllen')];
        }
        if (in_array(config('mail.default'), ['log', 'array', null], true)) {
            $todos[] = ['bx-envelope', __('Der E-Mail-Versand ist nicht eingerichtet. Niemand erhält Bestätigungen.'), '/admin/settings/mail', __('Ansehen')];
        }
        if ($update = app(Releases::class)->available()) {
            $todos[] = ['bx-download', __('Version :version ist verfügbar.', ['version' => $update['version']]), '/admin/updates', __('Zu den Updates')];
        }
        if (! $metrics['last_backup']) {
            $todos[] = ['bx-data', __('Es gibt noch kein Backup.'), '/admin/backups', __('Erstellen')];
        }

        return $todos;
    }

    /** Settings that otherwise live in .env. They hold secrets, so the password is asked again. */
    public function saveConfig(Request $request, ServerConfig $config, string $tab)
    {
        $data = $request->validate(ServerConfig::rules($tab) + ['current_password' => 'required|current_password', 'forget' => 'array', 'forget.*' => 'string'],
            attributes: ServerConfig::labels($tab));
        // Nobody may lock themselves out by asking for a confirmation they never gave.
        if (($data['REQUIRE_EMAIL_VERIFICATION'] ?? null) === '1' && ! $request->user()->email_verified_at) {
            return back()->withErrors(['REQUIRE_EMAIL_VERIFICATION' => __('Bestätige zuerst deine eigene E-Mail-Adresse, sonst sperrst du dich aus.')]);
        }
        $issuer = (string) ($data['OIDC_ISSUER'] ?? '');
        if (($data['OIDC_TRUST_EMAIL'] ?? null) === '1' && preg_match('#login\.microsoftonline\.com/(common|organizations|consumers)(/|$)#i', $issuer)) {
            return back()->withErrors(['OIDC_TRUST_EMAIL' => __('Vertrauen ist nur mit der eigenen Mandanten-ID möglich.')]);
        }
        $changed = $config->save($tab, $data, $data['forget'] ?? []);
        if ($changed) {
            // A running worker still holds the old values.
            rescue(fn () => Artisan::call('queue:restart'), null, false);
            $this->audit('admin.config', ['keys' => $changed], 'security');
        }

        return $this->ok('Gespeichert.');
    }

    /** Reads the discovery document, so a typo shows up before anyone tries to sign in. */
    public function testSso(Request $request)
    {
        $issuer = $request->validate(['issuer' => 'required|url:http,https|max:500'])['issuer'];
        $meta = rescue(fn () => Http::timeout(8)->withOptions(['allow_redirects' => false])
            ->get(rtrim($issuer, '/').'/.well-known/openid-configuration')->throw()->json(), null, false);
        $complete = is_array($meta) && ! empty($meta['authorization_endpoint']) && ! empty($meta['token_endpoint']) && ! empty($meta['userinfo_endpoint']);

        return response()->json(['ok' => $complete, 'message' => $complete
            ? __('Verbindung steht. Der Anbieter antwortet mit allen nötigen Adressen.')
            : __('Unter dieser Adresse antwortet kein OpenID-Connect-Anbieter. Bitte Angaben prüfen.')]);
    }

    /** Asks the model for one word and, if a search service is set, runs one query. */
    public function testAi(\App\Services\ProfileAssistant $assistant)
    {
        if (! $assistant->configured()) {
            return back()->withErrors(['ai' => __('Bitte zuerst Basis-Adresse und Modell speichern.')]);
        }
        try {
            $assistant->ask([['role' => 'user', 'content' => 'Reply with the single word OK.']], 20);
        } catch (\Throwable $e) {
            return back()->withErrors(['ai' => __('Das Modell antwortet nicht: :reason', ['reason' => mb_substr($e->getMessage(), 0, 200)])]);
        }
        try {
            if (in_array(config('platform.ai.search'), ['searxng', 'brave'], true) && ! $assistant->search('Vylaris')) {
                return back()->withErrors(['ai' => __('Das Modell antwortet, die Websuche liefert aber keine Treffer.')]);
            }
        } catch (\Throwable $e) {
            return back()->withErrors(['ai' => __('Die Websuche antwortet nicht: :reason', ['reason' => mb_substr($e->getMessage(), 0, 200)])]);
        }

        return $this->ok('Modell und Suche antworten.');
    }

    public function testMail(Request $request)
    {
        $to = $request->user()->email;
        try {
            \Illuminate\Support\Facades\Mail::raw(__('Diese Test-Nachricht zeigt, dass der E-Mail-Versand funktioniert.'), fn ($m) => $m->to($to)->subject(__('Test-E-Mail')));
        } catch (Throwable $e) {
            return back()->withErrors(['mail' => __('Versand fehlgeschlagen: :error', ['error' => Str::limit($e->getMessage(), 300)])]);
        }

        return $this->ok('Test-E-Mail versendet.');
    }

    public function users(Request $request)
    {
        return view('admin.users', ['users' => User::when($request->query('q'), fn ($q, $v) => $q->where('email', 'like', "%$v%")->orWhere('name', 'like', "%$v%"))->latest('id')->paginate(30)->withQueryString()]);
    }

    public function updateUser(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 422, __('Du kannst dein eigenes Konto hier nicht ändern.'));
        $action = $request->validate(['action' => 'required|in:suspend,unsuspend,promote,demote,verify,reset2fa,resetai'])['action'];
        match ($action) {
            'suspend' => $user->forceFill(['suspended_at' => now()]),
            'unsuspend' => $user->forceFill(['suspended_at' => null]),
            'promote' => $user->forceFill(['is_super_admin' => true]),
            'demote' => $user->forceFill(['is_super_admin' => false]),
            'verify' => $user->forceFill(['email_verified_at' => now()]),
            'reset2fa' => $user->forceFill(['totp_secret' => null, 'recovery_codes' => null]),
            'resetai' => $user->forceFill(['ai_name' => null]),
        };
        $user->save();
        if (in_array($action, ['suspend', 'demote', 'reset2fa'], true)) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->tokens()->delete();
        }
        $this->audit("admin.user.$action", ['user' => $user->id], 'security');

        return $this->ok('Gespeichert.');
    }

    public function organizations(Request $request)
    {
        return view('admin.organizations', [
            'waiting' => Organization::whereIn('type', ['company', 'club'])->whereNull('approved_at')->whereNull('rejected_at')->count(),
            'items' => Organization::with('plan', 'parent', 'reseller')->withCount('memberships', 'employees')
                ->when($request->query('filter') === 'waiting', fn ($q) => $q->whereIn('type', ['company', 'club'])->whereNull('approved_at')->whereNull('rejected_at')->orderByRaw('review_requested_at is null'))
                ->when($request->query('filter') === 'reported', fn ($q) => $q->whereNotNull('reported_at'))
                ->when($request->query('q'), fn ($q, $v) => $q->where('name', 'like', "%$v%"))->latest('id')->paginate(30)->withQueryString(),
            'plans' => Plan::whereNull('reseller_id')->get(),
        ]);
    }

    public function updateOrganization(Request $request, Organization $organization)
    {
        $data = $request->validate([
            'plan_id' => ['nullable', Rule::exists('plans', 'id')->where('reseller_id', $organization->reseller_id)],
            'employee_limit' => 'nullable|integer|min:0|max:100000',
        ]);
        $organization->forceFill([
            'employee_limit' => $request->has('employee_limit') ? ($data['employee_limit'] ?? null) : $organization->employee_limit,
            'reported_at' => $request->boolean('report_done') ? null : $organization->reported_at,
            'plan_id' => $data['plan_id'] ?? null,
            'is_reseller' => $request->boolean('is_reseller') && ! $organization->reseller_id && ! $organization->is_personal,
            'suspended_at' => $request->boolean('suspended') ? ($organization->suspended_at ?? now()) : null,
        ])->save();
        $this->audit('admin.organization', ['id' => $organization->id]);

        return $this->ok('Gespeichert.');
    }

    public function reviewCompany(Request $request, Organization $organization, Companies $companies, Notifier $notifier)
    {
        abort_unless($organization->isCompany(), 404);
        if ($request->validate(['decision' => 'required|in:approve,reject'])['decision'] === 'approve') {
            $companies->approve($organization);
            foreach ($organization->memberships()->with('user', 'role')->get()->where('role.key', 'owner') as $membership) {
                $notifier->send($membership->user, 'company.approved', ['name' => $organization->name]);
            }
        } else {
            $companies->reject($organization);
        }
        $this->audit('admin.company_review', ['id' => $organization->id, 'decision' => $request->input('decision')]);

        return $this->ok('Gespeichert.');
    }

    public function plans()
    {
        return view('admin.plans', ['plans' => Plan::whereNull('reseller_id')->orderBy('price_monthly')->get()]);
    }

    public function savePlan(Request $request, PlanForm $form, ?Plan $plan = null)
    {
        abort_if($plan && $plan->reseller_id, 404);
        $form->save($request, $plan, null);
        $this->audit('admin.plan', [], 'billing');

        return $this->ok('Gespeichert.');
    }

    public function billing()
    {
        return view('admin.billing', ['invoices' => Invoice::with('organization')->latest('id')->paginate(40)]);
    }

    public function invoiceAction(Request $request, Invoice $invoice, Billing $billing)
    {
        if ($request->input('action') === 'paid') {
            $billing->markPaid($invoice);
        } elseif ($request->input('action') === 'refund' && $invoice->status === 'paid') {
            $done = rescue(fn () => $billing->provider($invoice->provider)->refund($invoice), false);
            if (! $done) {
                return back()->withErrors(['invoice' => __('Die Rückerstattung wurde vom Anbieter abgelehnt. Bitte im Anbieter-Portal ausführen.')]);
            }
            $invoice->update(['status' => 'refunded', 'refunded_at' => now()]);
        }
        $this->audit('admin.invoice', ['number' => $invoice->number, 'action' => $request->input('action')], 'billing');

        return $this->ok('Gespeichert.');
    }

    public function licenses(Licensing $licensing)
    {
        return view('admin.licenses', [
            'status' => $licensing->status(),
            'installation' => $licensing->installationId(),
            'history' => json_decode($this->settings->get('license_history', '[]'), true),
            'licenses' => License::latest('id')->get(),
            'canIssue' => (bool) config('platform.license_private_key'),
            'plans' => Plan::whereNull('reseller_id')->get(),
        ]);
    }

    public function activateLicense(Request $request, Licensing $licensing)
    {
        $key = $request->validate(['key' => 'required|string|max:4000'])['key'];
        if (! $licensing->activate($key)) {
            return back()->withErrors(['key' => __('Der Lizenzschlüssel ist ungültig oder gehört zu einer anderen Installation.')]);
        }
        rescue(fn () => $licensing->check());
        $this->audit('license.activated');

        return $this->ok('Lizenz aktiviert.');
    }

    public function issueLicense(Request $request)
    {
        abort_unless($private = config('platform.license_private_key'), 404);
        $data = $request->validate(['customer' => 'required|string|max:100', 'plan' => 'required|string|max:60', 'expires_at' => 'nullable|date|after:today', 'installation_id' => 'nullable|uuid', 'renew' => 'nullable|integer']);
        $old = empty($data['renew']) ? null : License::findOrFail($data['renew']);
        unset($data['renew']);
        $uuid = $old?->uuid ?? (string) Str::uuid();
        $key = Licensing::issue(array_filter([
            'id' => $uuid, 'customer' => $data['customer'], 'plan' => $data['plan'],
            'expires' => isset($data['expires_at']) ? substr($data['expires_at'], 0, 10) : null, 'installation' => $data['installation_id'] ?? null,
        ]), $private);
        $history = array_merge($old?->history ?? [], [['at' => now()->toDateString(), 'expires' => $data['expires_at'] ?? null, 'plan' => $data['plan']]]);
        License::updateOrCreate(['uuid' => $uuid], $data + ['key' => $key, 'history' => $history, 'revoked_at' => null]);
        $this->audit('license.issued', ['customer' => $data['customer']], 'billing');

        return $this->ok('Lizenz ausgestellt.');
    }

    public function revokeLicense(License $license)
    {
        $license->update(['revoked_at' => now()]);

        return $this->ok('Widerrufen.');
    }

    public function settings(Request $request)
    {
        $tab = $request->route('tab') ?? 'appearance';
        $config = in_array($tab, ['mail', 'services', 'server', 'ai'], true) ? app(ServerConfig::class)->form($tab) : [];

        return view('admin.settings', [
            'config' => $config,
            'hints' => [
                'Stripe' => ['Webhook-Adresse bei Stripe:', url('payments/webhook/stripe')],
                'PayPal' => ['Webhook-Adresse bei PayPal:', url('payments/webhook/paypal')],
                'Mollie' => ['Webhook-Adresse bei Mollie:', url('payments/webhook/mollie')],
                'Anmeldung mit GitHub' => ['Rückruf-Adresse bei GitHub:', url('auth/github/callback')],
                'Anmeldung mit Google' => ['Rückruf-Adresse bei Google:', url('auth/google/callback')],
                'Single Sign-on (OpenID Connect)' => ['Rückruf-Adresse beim Anbieter:', url('auth/sso/callback')],
            ],
            'tab' => $tab,
            'brand' => app(\App\Services\Branding::class)->for(),
            'operator' => app(\App\Services\Legal::class)->operator(),
            'legalReady' => app(\App\Services\Legal::class)->complete(),
            'registration' => $this->settings->get('registration', '1') === '1',
            'approval' => $this->settings->get('company_approval', 'verify'),
            'blocked' => $this->settings->get('security.blocked_ips'),
            'admins' => $this->settings->get('security.admin_ips'),
            'keep' => $this->settings->get('backup.keep_days', '14'),
            'schedule' => $this->settings->get('backup.schedule', 'daily'),
            'templates' => NoticeTemplate::all(),
            'themes' => \App\Models\Theme::whereNull('organization_id')->get(),
        ]);
    }

    public function saveOperator(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150', 'legal_form' => 'nullable|string|max:150', 'address' => 'required|string|max:300',
            'representative' => 'nullable|string|max:200', 'email' => 'required|email|max:190', 'phone' => 'nullable|string|max:50',
            'register' => 'nullable|string|max:100', 'vat' => 'nullable|string|max:100', 'hosting' => 'nullable|string|max:200',
            'mail_provider' => 'nullable|string|max:200', 'date' => 'nullable|string|max:40',
        ]);
        foreach (\App\Services\Legal::FIELDS as $field) {
            $this->settings->set("operator.$field", isset($data[$field]) ? (string) $data[$field] : null);
        }
        $this->audit('admin.operator', [], 'security');

        return $this->ok('Gespeichert.');
    }

    public function saveBranding(Request $request, BrandForm $form)
    {
        $form->save($request, 0);
        $this->audit('admin.branding');

        return $this->ok('Gespeichert.');
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'blocked_ips' => 'nullable|string|max:5000', 'admin_ips' => 'nullable|string|max:2000',
            'backup_keep_days' => 'required|integer|min:1|max:365', 'backup_schedule' => 'required|in:off,daily,weekly',
        ]);
        foreach (['blocked_ips', 'admin_ips'] as $key) {
            foreach (preg_split('/[\s,]+/', (string) ($data[$key] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $ip) {
                if (! preg_match('#^[0-9a-f.:]+(/\d{1,3})?$#i', $ip)) {
                    return back()->withErrors([$key => __('Ungültige IP-Adresse: :ip', ['ip' => $ip])]);
                }
            }
        }
        $own = (string) $request->ip();
        $list = fn (string $k) => preg_split('/[\s,]+/', (string) ($data[$k] ?? ''), -1, PREG_SPLIT_NO_EMPTY);
        if (\Symfony\Component\HttpFoundation\IpUtils::checkIp($own, $list('blocked_ips')) || ($list('admin_ips') && ! \Symfony\Component\HttpFoundation\IpUtils::checkIp($own, $list('admin_ips')))) {
            return back()->withErrors(['admin_ips' => __('Diese Regeln würden dich selbst aussperren.')]);
        }
        $this->settings->set('registration', $request->boolean('registration') ? '1' : '0');
        if ($request->filled('company_approval')) {
            $this->settings->set('company_approval', $request->input('company_approval') === 'open' ? 'open' : 'verify');
        }
        $this->settings->set('security.blocked_ips', $data['blocked_ips'] ?? null);
        $this->settings->set('security.admin_ips', $data['admin_ips'] ?? null);
        $this->settings->set('backup.keep_days', (string) $data['backup_keep_days']);
        $this->settings->set('backup.schedule', $data['backup_schedule']);
        $this->audit('admin.settings', [], 'security');

        return $this->ok('Gespeichert.');
    }

    public function saveTemplate(Request $request)
    {
        $data = $request->validate([
            'event' => ['required', Rule::in(array_keys(config('platform.events')))], 'locale' => ['required', Rule::in(array_keys(config('platform.locales')))],
            'title' => 'required|string|max:200', 'body' => 'required|string|max:1000',
        ]);
        NoticeTemplate::updateOrCreate(['event' => $data['event'], 'locale' => $data['locale']], $data);

        return $this->ok('Gespeichert.');
    }

    public function logs(Request $request)
    {
        $query = LogEntry::with('user')
            ->when($request->query('channel'), fn ($q, $v) => $q->where('channel', $v))
            ->when($request->query('q'), fn ($q, $v) => $q->where(fn ($w) => $w->where('action', 'like', "%$v%")->orWhere('context', 'like', "%$v%")))
            ->latest('id');
        if ($request->query('export') === 'csv') {
            return response()->streamDownload(function () use ($query) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['time', 'channel', 'action', 'user', 'ip', 'context'], ';', '"', '');
                foreach ($query->limit(50000)->get() as $row) {
                    $context = (string) json_encode($row->context);
                    fputcsv($out, [$row->created_at, $row->channel, $row->action, $row->user_id, $row->ip, $context], ';', '"', '');
                }
            }, 'logs.csv', ['Content-Type' => 'text/csv']);
        }

        return view('admin.logs', ['logs' => $query->paginate(50)->withQueryString(), 'channels' => Audit::CHANNELS]);
    }

    public function backups()
    {
        return view('admin.backups', ['backups' => Backup::latest('id')->get()]);
    }

    public function createBackup(Backups $backups)
    {
        $backup = $backups->create();
        $this->audit('backup.created', ['status' => $backup->status], 'system');

        return $backup->status === 'complete' ? $this->ok('Backup erstellt.') : back()->withErrors(['backup' => $backup->error]);
    }

    public function backupAction(Request $request, Backup $backup, Backups $backups)
    {
        $action = $request->validate(['action' => 'required|in:verify,restore,delete,download'])['action'];
        if ($action === 'download') {
            abort_unless(is_file($backups->path($backup)), 404);
            $this->audit('backup.downloaded', ['file' => $backup->file], 'security');

            return response()->download($backups->path($backup));
        }
        if ($action === 'verify') {
            return $backups->verify($backup) ? $this->ok('Prüfsumme stimmt.') : back()->withErrors(['backup' => __('Das Backup ist beschädigt oder fehlt.')]);
        }
        if ($action === 'delete') {
            @unlink($backups->path($backup));
            $backup->delete();

            return $this->ok('Gelöscht.');
        }
        abort_unless($request->input('confirm') === 'RESTORE', 422, __('Bitte RESTORE eintippen.'));
        try {
            \Illuminate\Support\Facades\Artisan::call('down', ['--retry' => 30]);
            $backups->restore($backup);
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['backup' => __('Wiederherstellung fehlgeschlagen, die Daten wurden nicht verändert: :e', ['e' => $e->getMessage()])]);
        } finally {
            \Illuminate\Support\Facades\Artisan::call('up');
        }
        $this->audit('backup.restored', ['file' => $backup->file], 'system');

        return $this->ok('Wiederhergestellt.');
    }

    public function moderation()
    {
        return view('admin.moderation', [
            'reports' => Report::with('profile')->orderByRaw("case status when 'escalated' then 0 when 'open' then 1 else 2 end")->orderByDesc('level')->latest('id')->paginate(30),
            'actions' => ModerationAction::with('profile', 'moderator', 'target')->latest('id')->limit(40)->get(),
            'rules' => ModerationRule::all(),
        ]);
    }

    public function moderate(Request $request, Report $report, Moderation $moderation)
    {
        $data = $request->validate(['action' => ['required', Rule::in(Moderation::ACTIONS)], 'note' => 'nullable|string|max:2000', 'days' => 'nullable|integer|min:1|max:365']);
        $moderation->act($data['action'], $request->user(), $report->profile, $report, $data['note'] ?? null, $data['days'] ?? null);

        return $this->ok('Gespeichert.');
    }

    public function revert(ModerationAction $action, Moderation $moderation)
    {
        abort_if($action->reverted_at, 422);
        $moderation->revert($action);

        return $this->ok('Massnahme aufgehoben.');
    }

    public function storeRule(Request $request)
    {
        ModerationRule::create($request->validate(['term' => 'required|string|min:3|max:190', 'action' => 'required|in:flag,block']));

        return $this->ok('Gespeichert.');
    }

    public function deleteRule(ModerationRule $rule)
    {
        $rule->delete();

        return $this->ok('Gelöscht.');
    }

    public function verifyProfile(int $profile)
    {
        $profile = Profile::findOrFail($profile);
        $profile->update(['verified_at' => $profile->verified_at ? null : now()]);
        $this->audit('profile.verification', ['profile' => $profile->id]);

        return $this->ok('Gespeichert.');
    }

    public function updates(Releases $releases)
    {
        // Look again when the last check is more than an hour old.
        $checked = $this->settings->get('update.checked_at');
        if (! $checked || Carbon::parse($checked)->lt(now()->subHour())) {
            $releases->check();
        }

        return view('admin.updates', [
            'history' => UpdateRecord::latest('id')->get(),
            'channel' => $releases->channel(),
            'automatic' => $releases->automatic(),
            'available' => $releases->available(),
            'checked' => $this->settings->get('update.checked_at'),
            'error' => $this->settings->get('update.error'),
            'configured' => (bool) config('platform.update_public_key'),
            'repository' => config('platform.update_repository'),
            'changelog' => Str::markdown((string) @file_get_contents(base_path('CHANGELOG.md')), ['html_input' => 'strip']),
        ]);
    }

    public function update(Request $request, Updater $updater, Releases $releases)
    {
        $data = $request->validate([
            'action' => 'required|in:settings,check,install,upload',
            'channel' => 'required_if:action,settings|in:stable,beta',
            'package' => 'required_if:action,upload|file|mimes:zip|max:204800',
        ]);
        if ($data['action'] === 'settings') {
            $this->settings->set('update.channel', $data['channel']);
            $this->settings->set('update.auto', $request->boolean('auto') ? '1' : '0');
            $this->settings->set('update.checked_at', null);
            // What the other channel had found no longer applies.
            $this->settings->set('update.available', null);

            return $this->ok('Gespeichert.');
        }
        if ($data['action'] === 'check') {
            $releases->check();

            return back();
        }
        try {
            $record = $data['action'] === 'install'
                ? $releases->install()
                : $updater->install($request->file('package')->getRealPath(), $releases->channel());
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['package' => $e->getMessage()]);
        }
        $this->audit('update.'.$record->status, ['to' => $record->to_version], 'system');

        return $record->status === 'installed' ? $this->ok('Update installiert.') : back()->withErrors(['package' => __('Update fehlgeschlagen und zurückgerollt.')]);
    }

    public function plugins()
    {
        return view('admin.plugins', ['plugins' => Plugin::latest('id')->get()]);
    }

    public function reviewPlugin(Request $request, Plugin $plugin)
    {
        $plugin->update($request->validate(['status' => 'required|in:approved,rejected,review']));
        $this->audit('plugin.review', ['slug' => $plugin->slug, 'status' => $plugin->status], 'security');

        return $this->ok('Gespeichert.');
    }
}
