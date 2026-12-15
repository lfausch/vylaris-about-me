<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\Plugin;
use App\Models\Profile;
use App\Models\ProfileComponent;
use App\Models\Report;
use App\Models\Submission;
use App\Models\User;

/**
 * What somebody sees in the sidebar. The rule: only what this person can use
 * right now. Rarely used tools sit under "Erweitert". Hiding is comfort only,
 * access is checked by the routes.
 */
class Navigation
{
    public function __construct(private Access $access, private PlanLimits $limits, private Releases $releases) {}

    private function can(User $user, Organization $organization, string $permission): bool
    {
        return $this->access->allows($user, $organization, $permission);
    }

    /** Whether the current workspace is a company or club this person runs. */
    public function manages(User $user, ?Organization $organization): bool
    {
        return $organization && $organization->isCompany() && $this->can($user, $organization, 'members.manage');
    }

    private function hasPage(User $user): bool
    {
        return Employee::where('user_id', $user->id)->where('status', 'active')->exists();
    }

    private function hasProfiles(Organization $organization): bool
    {
        return Profile::withoutGlobalScope('tenant')->where('organization_id', $organization->id)->exists();
    }

    /** Somebody who is only here for the page the company gave them. */
    public function employeeOnly(User $user, Organization $organization): bool
    {
        if (! $this->hasPage($user)) {
            return false;
        }
        if (! $this->access->permissions($user, $organization)) {
            return true;
        }

        // Their private workspace exists but was never used.
        return $organization->is_personal && ! $this->hasProfiles($organization)
            && ! $this->access->organizations($user)->contains(fn ($o) => ! $o->is_personal && $this->access->permissions($user, $o));
    }

    /** Places to work in. The switcher only shows up if there is a real choice. */
    public function workspaces(User $user, Organization $current)
    {
        return $this->access->organizations($user)->filter(fn (Organization $o) => $o->is_personal
            ? $o->id === $current->id || $this->hasProfiles($o)
            : (bool) $this->access->permissions($user, $o))->values();
    }

    public function platformTasks(): array
    {
        return [
            'companies' => Organization::whereIn('type', ['company', 'club'])->whereNull('approved_at')->whereNull('rejected_at')->count(),
            'reports' => Report::whereIn('status', ['open', 'escalated'])->count(),
            'update' => $this->releases->available() ? 1 : 0,
        ];
    }

    private function messages(Organization $organization): bool
    {
        if (Submission::withoutGlobalScope('tenant')->where('organization_id', $organization->id)->exists()) {
            return true;
        }
        $profiles = Profile::withoutGlobalScope('tenant')->where('organization_id', $organization->id)->select('id');

        return ProfileComponent::whereIn('profile_id', $profiles)->get()
            ->contains(fn ($c) => ! empty($c->config['form']) || ! empty($c->config['booking']));
    }

    private function statistics(Organization $organization): bool
    {
        return Profile::withoutGlobalScope('tenant')->where('organization_id', $organization->id)->whereNotNull('published_version_id')->exists();
    }

    public function billing(Organization $organization): bool
    {
        if (Invoice::where('organization_id', $organization->id)->exists()) {
            return true;
        }

        return config('platform.mode') !== 'self-hosted' && Plan::where('reseller_id', $organization->reseller_id)->where('active', true)
            ->where(fn ($q) => $q->where('price_monthly', '>', 0)->orWhere('price_yearly', '>', 0)->orWhere('price_once', '>', 0))->exists();
    }

    /** Tools few people need; only offered where the plan and the role allow them. */
    private function extras(User $user, Organization $organization): array
    {
        $can = fn (string $p) => $this->can($user, $organization, $p);
        $integrations = $can('integrations.manage') && ($this->limits->has($organization, 'integrations') || $this->limits->has($organization, 'api'));

        return [
            $can('media.manage') ? ['library', 'bx-images', 'Medien'] : null,
            $organization->isCompany() && $can('domains.manage') && $this->limits->limit($organization, 'domains') !== 0 ? ['domains', 'bx-globe', 'Domains'] : null,
            $integrations ? ['integrations', 'bx-plug', 'Integrationen'] : null,
            $integrations ? ['automations', 'bx-git-branch', 'Automationen'] : null,
            $user->is_developer ? ['developers', 'bx-code-alt', 'Entwickler'] : null,
        ];
    }

    /**
     * @return array{area:string, sections:array, more:array}
     *   items are [path, icon, label, badge]
     */
    public function build(User $user, ?Organization $organization, string $path): array
    {
        if ($user->is_super_admin && ($path === 'admin' || str_starts_with($path, 'admin/'))) {
            return $this->platform();
        }
        if (! $organization) {
            return ['area' => 'app', 'sections' => [], 'more' => []];
        }
        if ($this->employeeOnly($user, $organization)) {
            return ['area' => 'app', 'sections' => ['' => array_values(array_filter([['my-page', 'bx-user-pin', 'Meine Seite'], $this->assistant($user)]))], 'more' => []];
        }

        return $this->manages($user, $organization) ? $this->company($user, $organization) : $this->app($user, $organization);
    }

    /** Only for people who have a page of their own that may use it. */
    private function assistant(User $user): ?array
    {
        return app(ProfileAssistant::class)->targets($user)->isNotEmpty() ? ['assistant', 'bx-bot', 'KI-Assistent'] : null;
    }

    /** One page is "my page", not a list; somebody with a company page tells the two apart. */
    private function pagesLabel(User $user, Organization $organization): string
    {
        if (! $organization->is_personal) {
            return 'Seiten';
        }
        $one = $this->ownPages($organization) === 1;
        if ($this->hasPage($user)) {
            return $one ? 'Private Seite' : 'Private Seiten';
        }

        return $one ? 'Meine Seite' : 'Meine Seiten';
    }

    private function ownPages(Organization $organization): int
    {
        return Profile::withoutGlobalScope('tenant')->where('organization_id', $organization->id)->count();
    }

    private function app(User $user, Organization $organization): array
    {
        $can = fn (string $p) => $this->can($user, $organization, $p);
        // Nothing to manage yet: the start page offers the one thing to do.
        if ($organization->is_personal && ! $this->hasPage($user) && ! $this->hasProfiles($organization)) {
            return ['area' => 'app', 'sections' => ['' => [['dashboard', 'bx-home', 'Übersicht']]], 'more' => []];
        }
        $main = [
            ['dashboard', 'bx-home', 'Übersicht'],
            $this->hasPage($user) ? ['my-page', 'bx-user-pin', 'Meine Seite'] : null,
            $can('profiles.view') ? ['profiles', 'bx-id-card', $this->pagesLabel($user, $organization)] : null,
            $can('profiles.edit') && $this->hasProfiles($organization) ? ['design', 'bx-palette', 'Design'] : null,
            $this->assistant($user),
            $can('analytics.view') && $this->statistics($organization) ? ['analytics', 'bx-line-chart', 'Statistik'] : null,
            $can('profiles.edit') && $this->messages($organization) ? ['inbox', 'bx-envelope', 'Nachrichten'] : null,
        ];
        $team = $organization->memberships()->count() > 1 || ! $organization->is_personal;
        $more = [
            ...$this->extras($user, $organization),
            $can('members.manage') && $team ? ['organization', 'bx-group', 'Team'] : null,
            $organization->is_reseller && $can('billing.manage') ? ['reseller', 'bx-store', 'Reseller'] : null,
        ];

        return ['area' => 'app', 'sections' => ['' => array_values(array_filter($main))], 'more' => array_values(array_filter($more))];
    }

    private function company(User $user, Organization $organization): array
    {
        $can = fn (string $p) => $this->can($user, $organization, $p);
        $settings = $organization->companySettings();
        $requested = Employee::where('organization_id', $organization->id)->where('status', 'requested')->count();
        $edit = $can('settings.manage');
        // Until the first person is in, the setup assistant covers the appearance.
        $settingUp = ! $settings['setup_done'] && ! Employee::where('organization_id', $organization->id)->exists();
        $domain = $edit ? ['company/domain', 'bx-check-shield', 'Domain und Freischaltung'] : null;
        $sections = [
            '' => [
                ['company', 'bx-home', 'Übersicht'],
                $edit && ! $settings['setup_done'] ? ['company/setup', 'bx-navigation', 'Einrichtung abschliessen'] : null,
                $this->hasPage($user) ? ['my-page', 'bx-user-pin', 'Meine Seite'] : null,
                $this->assistant($user),
                ['company/team', 'bx-group', $organization->isClub() ? 'Mitglieder' : 'Mitarbeitende', $requested],
                // As long as nobody can see the pages, this is the next thing to do.
                $organization->approved_at ? null : $domain,
                $can('analytics.view') && $this->statistics($organization) ? ['company/statistics', 'bx-line-chart', 'Statistik'] : null,
                $can('profiles.edit') && $this->messages($organization) ? ['inbox', 'bx-envelope', 'Nachrichten'] : null,
            ],
            'Auftritt' => $edit && ! $settingUp ? [['company/basics', 'bx-info-circle', 'Angaben'], ['company/design', 'bx-palette', 'Design'], ['company/links', 'bx-link', 'Firmen-Links'], ['company/rules', 'bx-slider', 'Vorgaben']] : [],
        ];
        $more = [
            ['company/access', 'bx-lock-open-alt', 'Rollen und Zugriffe'],
            $organization->approved_at ? $domain : null,
            $can('profiles.view') ? ['profiles', 'bx-id-card', 'Alle Seiten'] : null,
            ...$this->extras($user, $organization),
            $organization->is_reseller && $can('billing.manage') ? ['reseller', 'bx-store', 'Reseller'] : null,
        ];

        return ['area' => 'company', 'sections' => array_map(fn ($items) => array_values(array_filter($items)), $sections), 'more' => array_values(array_filter($more))];
    }

    private function platform(): array
    {
        $tasks = $this->platformTasks();
        $selfHosted = config('platform.mode') === 'self-hosted';

        return ['area' => 'platform', 'more' => [], 'sections' => array_map(fn ($items) => array_values(array_filter($items)), [
            '' => [['admin', 'bx-home', 'Übersicht']],
            'Kunden' => [
                ['admin/organizations', 'bx-buildings', 'Organisationen', $tasks['companies']],
                ['admin/users', 'bx-user', 'Benutzer'],
                ['admin/moderation', 'bx-flag', 'Moderation', $tasks['reports']],
            ],
            'Verkauf' => [
                $selfHosted ? null : ['admin/plans', 'bx-package', 'Tarife'],
                Invoice::exists() ? ['admin/billing', 'bx-credit-card', 'Zahlungen'] : null,
                config('platform.license_private_key') || ($selfHosted && config('platform.license_public_key')) ? ['admin/licenses', 'bx-key', 'Lizenzen'] : null,
            ],
            'Einstellungen' => [
                ['admin/themes', 'bx-brush', 'Themes'], ['admin/settings', 'bx-palette', 'Aussehen'],
                ['admin/settings/legal', 'bx-file', 'Rechtstexte'],
                ['admin/settings/access', 'bx-shield', 'Zugang und Backups'],
                ['admin/settings/mail', 'bx-envelope', 'E-Mail'],
                ['admin/settings/services', 'bx-plug', 'Anmeldung und Zahlung'],
                ['admin/settings/ai', 'bx-bot', 'KI-Assistent'],
                ['admin/settings/server', 'bx-server', 'Server'],
            ],
            'System' => [
                ['admin/updates', 'bx-refresh', 'Updates', $tasks['update']],
                ['admin/backups', 'bx-data', 'Backups'],
                ['admin/logs', 'bx-list-ul', 'Protokolle'],
                Plugin::exists() ? ['admin/plugins', 'bx-extension', 'Plugins'] : null,
            ],
        ])];
    }
}
