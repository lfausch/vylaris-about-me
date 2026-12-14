<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Invitation;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\Profile;
use App\Models\User;
use App\Services\Companies;
use App\Services\Domains;
use App\Services\Onboarding;
use App\Support\Tenant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CompanyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // The assertions read the German interface.
        $this->withHeader('Accept-Language', 'de-CH');
    }

    private function register(string $email = 'boss@muster.ch', string $slug = 'muster', string $type = 'company'): array
    {
        $this->guest()->post('/register', [
            'type' => $type, 'company_name' => 'Muster AG', 'company_slug' => $slug, 'name' => 'Berta Boss', 'email' => $email,
            'password' => 'secret-password-1', 'password_confirmation' => 'secret-password-1', 'consent' => '1',
        ])->assertRedirect('/company/setup')->assertSessionHasNoErrors();
        $user = User::where('email', $email)->firstOrFail();
        $user->forceFill(['email_verified_at' => now()])->save();

        return [$user, Organization::where('slug', $slug)->firstOrFail()];
    }

    private function live(Organization $company): void
    {
        app(Companies::class)->approve($company);
    }

    private function add(User $boss, array $data = []): Employee
    {
        $data += ['name' => 'Anna Müller', 'email' => 'anna@muster.ch', 'job_title' => 'Verkauf', 'send' => '1'];
        $this->actingAs($boss)->post('/company/team', $data)->assertRedirect('/company/team')->assertSessionHasNoErrors();

        return Employee::where('email', $data['email'])->firstOrFail();
    }

    private function token(): string
    {
        return session('invite_links')[0][2];
    }

    public function test_registering_a_company_reserves_the_address_and_waits_for_approval(): void
    {
        [$boss, $company] = $this->register();
        $this->assertSame('company', $company->type);
        $this->assertNull($company->approved_at);
        $this->assertSame($company->id, $boss->fresh()->current_organization_id);
        $this->assertSame(1, $boss->memberships()->whereHas('organization', fn ($q) => $q->where('type', 'personal'))->count());

        $this->guest()->get('/muster')->assertNotFound();
        $this->actingAs($boss)->get('/muster')->assertOk()->assertSee('Noch nicht öffentlich');
        $this->live($company);
        $this->guest()->get('/muster')->assertOk()->assertSee('Muster AG');

        // Neither a second company nor a private page may take the address.
        $other = $this->user('x@example.com');
        $this->actingAs($other)->post('/company', ['type' => 'company', 'company_name' => 'Kopie', 'company_slug' => 'muster'])->assertSessionHasErrors('company_slug');
        $this->actingAs($other)->post('/profiles', ['title' => 'X', 'slug' => 'muster', 'kind' => 'personal'])->assertSessionHasErrors('slug');
        $this->profile($other, 'frei');
        $this->actingAs($other)->post('/company', ['type' => 'club', 'company_name' => 'Kopie', 'company_slug' => 'frei'])->assertSessionHasErrors('company_slug');
        $this->actingAs($other)->post('/company', ['type' => 'club', 'company_name' => 'Kopie', 'company_slug' => 'join'])->assertSessionHasErrors('company_slug');
    }

    public function test_employee_pages_live_below_the_company_and_inherit_its_links(): void
    {
        [$boss, $company] = $this->register();
        $this->live($company);
        $this->actingAs($boss)->put('/company/links', ['links' => [
            ['title' => 'Firmenshop', 'url' => 'shop.muster.ch', 'required' => '1'],
            ['title' => 'Partnerportal', 'url' => 'https://partner.muster.ch'],
            ['title' => 'Unsicher', 'url' => 'javascript:alert(1)', 'required' => '1'],
        ]])->assertSessionHasNoErrors();
        $links = $company->fresh()->companySettings()['links'];
        $this->assertCount(2, $links);

        $employee = $this->add($boss, ['publish' => '1']);
        $this->assertSame('anna-mueller', $employee->slug);
        $this->guest()->get('/muster/anna-mueller')->assertOk()
            ->assertSee('Anna Müller')->assertSee('Verkauf')->assertSee('Firmenshop')->assertDontSee('Partnerportal');
        $this->get('/anna-mueller')->assertNotFound();

        // Actions below the page work with the two part address.
        $this->get('/r/muster/anna-mueller/companylinks/0')->assertRedirect('https://shop.muster.ch');
        $this->get('/muster/anna-mueller/vcard/'.Onboarding::CONTACT)->assertOk()->assertSee('ORG:Muster AG')->assertSee('TITLE:Verkauf');
        $this->get('/muster/anna-mueller/report')->assertOk();

        // A change reaches every page without publishing again.
        $links[0]['title'] = 'Neuer Shop';
        $links[1]['required'] = '1';
        $this->actingAs($boss)->put('/company/links', ['links' => $links])->assertSessionHasNoErrors();
        $this->guest()->get('/muster/anna-mueller')->assertSee('Neuer Shop')->assertSee('Partnerportal');

        // The same name gets a number, another company keeps its own space.
        $this->assertSame('anna-mueller-2', $this->add($boss, ['email' => 'anna2@muster.ch'])->slug);
        [$second, $other] = $this->register('boss@beispiel.ch', 'beispiel');
        $this->live($other);
        $this->assertSame('anna-mueller', $this->add($second, ['email' => 'anna@beispiel.ch', 'publish' => '1'])->slug);
        $this->guest()->get('/beispiel/anna-mueller')->assertOk()->assertDontSee('Neuer Shop');
    }

    public function test_inviting_creates_the_account_and_restricts_it_to_the_own_page(): void
    {
        [$boss, $company] = $this->register();
        $this->live($company);
        $employee = $this->add($boss);
        $link = $this->token();
        $this->guest()->get('/muster/anna-mueller')->assertNotFound();
        $token = basename($link);
        $this->get("/invite/$token")->assertOk()->assertSee('Konto erstellen und annehmen');
        $this->post("/invite/$token/register", ['name' => 'Anna Müller', 'password' => 'secret-password-2', 'password_confirmation' => 'secret-password-2', 'consent' => '1'])
            ->assertRedirect('/my-page');

        $anna = User::where('email', 'anna@muster.ch')->firstOrFail();
        // The link was shown to the administrator, so it proves nothing about the address.
        $this->assertNull($anna->email_verified_at);
        $this->assertSame('active', $employee->fresh()->status);
        $anna->forceFill(['email_verified_at' => now()])->save();
        $this->get('/muster/anna-mueller')->assertOk();

        $this->actingAs($anna)->get('/my-page')->assertOk();
        $this->actingAs($anna)->get('/dashboard')->assertRedirect('/my-page');
        foreach (['/profiles', '/company/team', '/company/setup', '/company/links', '/organization', '/billing', '/analytics', '/inbox', '/library'] as $page) {
            $this->actingAs($anna)->get($page)->assertForbidden();
        }
        $this->actingAs($anna)->put('/company/links', ['links' => []])->assertForbidden();
        $this->actingAs($anna)->delete("/company/team/{$employee->id}")->assertForbidden();
    }

    public function test_a_delivered_invitation_confirms_the_address(): void
    {
        [$boss] = $this->register();
        Mail::fake();
        Mail::shouldReceive('raw')->once();
        config(['mail.default' => 'smtp']);
        $this->add($boss);
        $this->assertNull(session('invite_links'));
        $this->assertTrue((bool) Invitation::where('email', 'anna@muster.ch')->value('proves_email'));
    }

    public function test_the_company_decides_what_employees_may_change(): void
    {
        [$boss, $company] = $this->register();
        $this->live($company);
        $this->actingAs($boss)->put('/company/links', ['links' => [['title' => 'Firmenshop', 'url' => 'https://shop.muster.ch', 'required' => '1']]]);
        $employee = $this->add($boss);
        $anna = $this->user('anna@muster.ch');
        app(Onboarding::class)->activate($employee, $anna);
        $change = ['phone' => '071 000 00 00', 'location' => 'Herisau', 'about' => 'Ich berate gern.', 'listed' => '1',
            'links' => [['title' => 'Mein Blog', 'url' => 'https://anna.example']]];
        $save = fn () => $this->actingAs($anna)->put('/my-page', $change)->assertSessionHasNoErrors();

        $save();
        $this->guest()->get('/muster/anna-mueller')->assertSee('Mein Blog')->assertSee('Firmenshop')->assertSee('071 000 00 00')
            ->assertSeeInOrder(['Ich berate gern.', 'Firmenshop']);

        $this->actingAs($boss)->put('/company/rules', ['mode' => 'strict'])->assertSessionHasNoErrors();
        $this->guest()->get('/muster/anna-mueller')->assertDontSee('Mein Blog')->assertDontSee('Ich berate gern.')->assertSee('Firmenshop')->assertSee('071 000 00 00');
        // The server ignores what the rule does not allow.
        $change['links'][0]['title'] = 'Geschmuggelt';
        $save();
        $this->actingAs($boss)->put('/company/rules', ['mode' => 'locked']);
        $this->guest()->get('/muster/anna-mueller')->assertSee('Mein Blog')->assertDontSee('Geschmuggelt');

        // A suggestion is copied once and belongs to the person afterwards.
        $this->actingAs($boss)->put('/company/rules', ['mode' => 'suggest']);
        $new = $this->add($boss, ['name' => 'Carl Cran', 'email' => 'carl@muster.ch', 'publish' => '1']);
        $this->guest()->get('/muster/'.$new->slug)->assertSee('Firmenshop');
        $carl = $this->user('carl@muster.ch');
        app(Onboarding::class)->activate($new, $carl);
        $this->actingAs($carl)->put('/my-page', ['links' => []])->assertSessionHasNoErrors();
        $this->guest()->get('/muster/'.$new->slug)->assertDontSee('Firmenshop');
    }

    public function test_importing_a_list_respects_the_seat_limit(): void
    {
        [$boss, $company] = $this->register();
        $list = "Name;E-Mail;Funktion\n".implode("\n", array_map(fn ($i) => "Person $i;p$i@muster.ch;Team", range(1, 6)))."\nOhne Adresse;kaputt\n";
        $this->actingAs($boss)->post('/company/team/import', ['list' => $list])->assertRedirect('/company/team')->assertSessionHasErrors();
        // The free plan has five seats.
        $this->assertSame(5, Employee::where('organization_id', $company->id)->count());

        $company->forceFill(['employee_limit' => 7])->save();
        // Excel files are often not UTF-8.
        $file = UploadedFile::fake()->createWithContent('team.csv', mb_convert_encoding("Jürg Zöbeli;jz@muster.ch", 'Windows-1252', 'UTF-8'));
        $this->actingAs($boss)->post('/company/team/import', ['file' => $file])->assertSessionHasNoErrors();
        $this->assertSame('juerg-zoebeli', Employee::where('email', 'jz@muster.ch')->value('slug'));
    }

    public function test_leaving_takes_the_page_offline_and_old_links_lead_to_the_company(): void
    {
        [$boss, $company] = $this->register();
        $this->live($company);
        $employee = $this->add($boss);
        $anna = $this->user('anna@muster.ch');
        app(Onboarding::class)->activate($employee, $anna);
        $this->guest()->get('/muster/anna-mueller')->assertOk();

        $this->actingAs($boss)->delete("/company/team/{$employee->id}")->assertSessionHasNoErrors();
        $this->assertFalse(Membership::where(['organization_id' => $company->id, 'user_id' => $anna->id])->exists());
        $this->assertFalse(Profile::withoutGlobalScope('tenant')->where('namespace', $company->id)->exists());
        $this->guest()->get('/muster/anna-mueller')->assertRedirect('/muster');
        $this->actingAs($anna)->get('/my-page')->assertNotFound();

        // Somebody new with the same name gets a fresh address.
        $this->assertSame('anna-mueller-2', $this->add($boss, ['email' => 'neu@muster.ch'])->slug);
    }

    public function test_removing_the_membership_also_removes_the_page(): void
    {
        [$boss, $company] = $this->register();
        $employee = $this->add($boss);
        $anna = $this->user('anna@muster.ch');
        app(Onboarding::class)->activate($employee, $anna);
        $membership = Membership::where(['organization_id' => $company->id, 'user_id' => $anna->id])->firstOrFail();
        $this->actingAs($boss)->delete("/organization/members/{$membership->id}")->assertSessionHasNoErrors();
        $this->assertSame('offboarded', $employee->fresh()->status);
    }

    public function test_join_link_needs_approval_unless_the_verified_domain_matches(): void
    {
        [$boss, $company] = $this->register();
        $this->actingAs($boss)->post('/company/team/join-link');
        $code = $company->fresh()->join_code;
        $form = fn (string $email) => ['name' => 'Neu Person', 'email' => $email, 'password' => 'secret-password-3', 'password_confirmation' => 'secret-password-3', 'consent' => '1'];

        $this->guest()->post("/join/$code", $form('fremd@example.com'))->assertRedirect('/dashboard');
        $request = Employee::where('email', 'fremd@example.com')->firstOrFail();
        $this->assertSame('requested', $request->status);
        $this->assertNull($request->profile_id);
        $this->actingAs($boss)->post("/company/team/{$request->id}/approve")->assertSessionHasNoErrors();
        $this->assertSame('active', $request->fresh()->status);

        $company->forceFill(['email_domain' => 'muster.ch', 'domain_verified_at' => now()])->save();
        $colleague = $this->user('kollege@muster.ch');
        $this->actingAs($colleague)->post("/join/$code")->assertRedirect('/my-page');
        $this->assertSame('active', Employee::where('email', 'kollege@muster.ch')->value('status'));

        $this->actingAs($boss)->delete('/company/team/join-link');
        $this->guest()->get("/join/$code")->assertNotFound();
    }

    public function test_confirming_the_domain_puts_the_company_online_unless_it_was_rejected(): void
    {
        [$boss, $company] = $this->register();
        $this->app->bind(Domains::class, fn ($app) => new class($app->make(\App\Services\Events::class), $app->make(\App\Services\SafeHttp::class)) extends Domains
        {
            protected function txt(string $host): array
            {
                return Organization::whereNotNull('domain_token')->pluck('domain_token')->all();
            }
        });
        $this->actingAs($boss)->put('/company/domain', ['email_domain' => 'gmail.com'])->assertSessionHasErrors('email_domain');
        $this->actingAs($boss)->put('/company/domain', ['email_domain' => 'muster.ch', 'domain_auto_join' => '1'])->assertSessionHasNoErrors();
        app(Companies::class)->reject($company->fresh());
        $this->actingAs($boss)->post('/company/domain/verify');
        $this->assertNull($company->fresh()->approved_at);

        $company->fresh()->forceFill(['rejected_at' => null, 'domain_verified_at' => null])->save();
        $this->actingAs($boss)->post('/company/domain/verify')->assertSessionHasNoErrors();
        $this->assertNotNull($company->fresh()->approved_at);
    }

    public function test_platform_administration_reviews_companies(): void
    {
        [$boss, $company] = $this->register();
        $admin = $this->user('admin@example.com');
        $admin->forceFill(['is_super_admin' => true])->save();
        $this->actingAs($boss)->post("/admin/organizations/{$company->id}/review", ['decision' => 'approve'])->assertForbidden();
        $this->actingAs($boss)->post('/company/review');
        $this->actingAs($admin)->get('/admin/organizations?filter=waiting')->assertOk()->assertSee('Muster AG');
        $this->actingAs($admin)->post("/admin/organizations/{$company->id}/review", ['decision' => 'approve'])->assertSessionHasNoErrors();
        $this->assertNotNull($company->fresh()->approved_at);

        $this->guest()->post('/muster/report', ['reason' => 'fraud', 'details' => 'Gibt sich als Bank aus'])->assertRedirect(url('muster'));
        $this->actingAs($admin)->get('/admin/organizations?filter=reported')->assertSee('Gibt sich als Bank aus');
        // The address is fixed once it is public.
        $this->actingAs($boss)->put('/company/basics', ['name' => 'Muster AG', 'slug' => 'anders'])->assertSessionHasNoErrors();
        $this->assertSame('muster', $company->fresh()->slug);
    }

    public function test_the_directory_lists_only_people_who_want_to_appear(): void
    {
        [$boss, $company] = $this->register();
        $this->live($company);
        $this->add($boss, ['publish' => '1']);
        $hidden = $this->add($boss, ['name' => 'Heimlich Still', 'email' => 'h@muster.ch', 'publish' => '1']);
        $this->guest()->get('/muster')->assertDontSee('Anna Müller');
        $this->actingAs($boss)->put('/company/rules', ['mode' => 'locked', 'directory' => '1']);
        $hidden->update(['listed' => false]);
        $this->guest()->get('/muster')->assertSee('Anna Müller')->assertDontSee('Heimlich Still');
    }

    public function test_every_company_screen_renders(): void
    {
        [$boss, $company] = $this->register('boss@muster.ch', 'muster', 'club');
        $this->actingAs($boss)->put('/company/design', ['use_color' => '1', 'color' => '#ff8800', 'logo' => UploadedFile::fake()->image('logo.png', 200, 200)])->assertSessionHasNoErrors();
        $this->actingAs($boss)->put('/company/links', ['wizard' => '1', 'links' => [['title' => 'Shop', 'url' => 'https://muster.ch']]])->assertRedirect('/company/setup?step=rules');
        $employee = $this->add($boss);
        foreach (['/company', '/company/team', "/company/team/{$employee->id}", '/company/basics', '/company/design', '/company/links', '/company/rules', '/company/domain',
            '/company/setup?step=basics', '/company/setup?step=design', '/company/setup?step=links', '/company/setup?step=rules', '/company/setup?step=domain', '/company/setup?step=team',
            '/profiles', '/muster', '/muster/report', "/profiles/{$employee->profile_id}/edit", "/profiles/{$employee->profile_id}/preview"] as $page) {
            $this->actingAs($boss)->followingRedirects()->get($page)->assertOk();
        }
        $this->actingAs($boss)->get('/dashboard')->assertRedirect('/company');
        $this->actingAs($boss)->post('/company/team/self')->assertRedirect('/my-page');
        $this->actingAs($boss)->get('/my-page')->assertOk();
        $this->assertTrue(Membership::where(['organization_id' => $company->id, 'user_id' => $boss->id])->whereHas('role', fn ($q) => $q->where('key', 'owner'))->exists());

        // A visitor sees the logo only once the club is public.
        $logo = $company->fresh()->companySettings()['logo'];
        $this->guest()->get("/media/$logo")->assertNotFound();
        $this->live($company->fresh());
        $this->get("/media/$logo")->assertOk();
        $personal = $this->user('p@example.com');
        $this->actingAs($personal)->get('/company')->assertOk()->assertSee('Neu anlegen');
        $this->actingAs($personal)->get('/company/team')->assertNotFound();
    }

    public function test_a_photo_is_replaced_and_removed_with_the_person(): void
    {
        [$boss, $company] = $this->register();
        $employee = $this->add($boss);
        $anna = $this->user('anna@muster.ch');
        app(Onboarding::class)->activate($employee, $anna);
        $count = fn () => \App\Models\Media::withoutGlobalScope('tenant')->withTrashed()->where('organization_id', $company->id)->count();
        $upload = fn () => $this->actingAs($anna)->put('/my-page', ['photo' => UploadedFile::fake()->image('a.jpg', 300, 300), 'listed' => '1'])->assertSessionHasNoErrors();
        $upload();
        $first = \App\Models\Media::withoutGlobalScope('tenant')->where('organization_id', $company->id)->firstOrFail()->uuid;
        // Visible to the person although the company is not approved yet, to nobody else.
        $this->actingAs($anna)->get("/media/$first")->assertOk();
        $this->guest()->get("/media/$first")->assertNotFound();
        $upload();
        $this->assertSame(1, $count());
        $this->actingAs($boss)->delete("/company/team/{$employee->id}");
        $this->assertSame(0, $count());
    }

    public function test_open_mode_waits_for_the_confirmed_address(): void
    {
        config(['platform.require_verification' => true]);
        app(\App\Services\Settings::class)->set('company_approval', 'open');
        $this->guest()->post('/register', [
            'type' => 'company', 'company_name' => 'Offen GmbH', 'company_slug' => 'offen', 'name' => 'O', 'email' => 'o@offen.ch',
            'password' => 'secret-password-1', 'password_confirmation' => 'secret-password-1', 'consent' => '1',
        ]);
        $this->guest()->get('/offen')->assertNotFound();
        $user = User::where('email', 'o@offen.ch')->firstOrFail();
        $url = \Illuminate\Support\Facades\URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->actingAs($user)->get($url)->assertRedirect('/company/setup');
        $this->guest()->get('/offen')->assertOk();
    }
}
