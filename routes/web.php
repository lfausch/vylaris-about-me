<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminController as Admin;
use App\Http\Controllers\AnalyticsController as Stats;
use App\Http\Controllers\AuthController as Auth;
use App\Http\Controllers\DesignController;
use App\Http\Controllers\ThemeController;
use App\Http\Controllers\BillingController as Billing;
use App\Http\Controllers\CompanyController as Company;
use App\Http\Controllers\CompanyLoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeveloperController as Developer;
use App\Http\Controllers\EmployeeController as Employees;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\IntegrationController as Integration;
use App\Http\Controllers\JoinController as Join;
use App\Http\Controllers\LibraryController as Library;
use App\Http\Controllers\MyPageController as MyPage;
use App\Http\Controllers\OrganizationController as Org;
use App\Http\Controllers\ProfileController as Profiles;
use App\Http\Controllers\PublicController as Visitor;
use App\Http\Controllers\ResellerController as Reseller;
use App\Http\Controllers\ShareController as Share;
use App\Http\Controllers\SiteController as Site;
use Illuminate\Support\Facades\Route;
use Laragear\WebAuthn\Http\Requests\AssertedRequest;
use Laragear\WebAuthn\Http\Requests\AssertionRequest;
use Laragear\WebAuthn\Http\Requests\AttestationRequest;
use Laragear\WebAuthn\Http\Requests\AttestedRequest;

Route::get('install', [InstallController::class, 'show']);
Route::post('install', [InstallController::class, 'store'])->middleware('throttle:10,1');

Route::get('/', [Visitor::class, 'home']);
Route::get('sitemap.xml', [Site::class, 'sitemap']);
Route::get('robots.txt', [Site::class, 'robots']);
Route::get('status', [DashboardController::class, 'status']);
// Uploaded branding files, for hosts where `storage:link` is not possible.
Route::get('storage/{path}', [DashboardController::class, 'brandFile'])->where('path', '.*');
// Cron for hosts that can only call a URL.
Route::get('cron/{token}', [DashboardController::class, 'cron'])->middleware('throttle:12,1');
Route::get('legal/{doc}', [DashboardController::class, 'legal'])->whereIn('doc', ['imprint', 'privacy', 'terms', 'dpa']);
Route::get('media/{uuid}', [Visitor::class, 'media'])->whereUuid('uuid')->name('media.show');
Route::get('developers', [Developer::class, 'index'])->name('developers');
Route::post('payments/webhook/{provider}', [Billing::class, 'webhook'])->name('payments.webhook');

Route::middleware('guest')->group(function () {
    Route::get('login', [Auth::class, 'showLogin'])->name('login');
    Route::post('login', [Auth::class, 'login'])->middleware('throttle:login');
    Route::get('two-factor', [Auth::class, 'showTwoFactor'])->name('two-factor');
    Route::post('two-factor', [Auth::class, 'twoFactor'])->middleware('throttle:6,1');
    Route::get('register', [Auth::class, 'showRegister'])->name('register');
    Route::post('register', [Auth::class, 'register'])->middleware('throttle:6,1');
    Route::view('password/forgot', 'auth.forgot')->name('password.request');
    Route::post('password/forgot', [Auth::class, 'sendReset'])->middleware('throttle:4,1')->name('password.email');
    Route::get('password/reset/{token}', fn (string $token) => view('auth.reset', ['token' => $token]))->name('password.reset');
    Route::post('password/reset', [Auth::class, 'reset'])->middleware('throttle:6,1')->name('password.update');
    Route::post('webauthn/login/options', fn (AssertionRequest $r) => $r->toVerify($r->validate(['email' => 'sometimes|email'])))->middleware('throttle:20,1');
    // A passkey with user verification is already two factors.
    Route::post('webauthn/login', function (AssertedRequest $r) {
        $user = $r->login();

        return response()->noContent($user && ! $user->suspended_at ? 204 : 422);
    })->middleware('throttle:10,1');
});

Route::get('auth/{provider}', [Auth::class, 'redirectSocial'])->name('social');
Route::get('auth/{provider}/callback', [Auth::class, 'callback'])->name('social.callback');
Route::get('invite/{token}', [Org::class, 'showInvitation'])->name('invite.show');
Route::post('invite/{token}/register', [Org::class, 'registerInvited'])->middleware(['guest', 'throttle:6,1']);
Route::get('join/{code}', [Join::class, 'show'])->name('join');
Route::post('join/{code}', [Join::class, 'store'])->middleware('throttle:6,1');

// The sign-in of a company: /{company}/login.
Route::get('{company}/login', [CompanyLoginController::class, 'show'])->where('company', '[a-z0-9][a-z0-9-]*');
Route::get('{company}/start', [CompanyLoginController::class, 'start'])->where('company', '[a-z0-9][a-z0-9-]*')->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::post('logout', [Auth::class, 'logout'])->name('logout');
    Route::view('email/verify', 'auth.verify')->name('verification.notice');
    Route::get('email/verify/{id}/{hash}', [Auth::class, 'verify'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('email/resend', [Auth::class, 'resend'])->middleware('throttle:4,1');
    Route::post('invite/{token}', [Org::class, 'accept']);
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('account', [AccountController::class, 'show'])->name('account');
    Route::put('account', [AccountController::class, 'update']);
    Route::put('account/password', [AccountController::class, 'password'])->middleware('throttle:6,1');
    Route::post('account/sessions', [AccountController::class, 'logoutOthers'])->middleware('throttle:6,1');
    Route::post('account/2fa', [AccountController::class, 'totpStart']);
    Route::post('account/2fa/confirm', [AccountController::class, 'totpConfirm'])->middleware('throttle:6,1');
    Route::delete('account/2fa', [AccountController::class, 'totpDisable'])->middleware('throttle:6,1');
    Route::delete('account/passkeys/{id}', [AccountController::class, 'deletePasskey']);
    Route::post('webauthn/register/options', fn (AttestationRequest $r) => $r->secureRegistration()->userless()->toCreate());
    Route::post('webauthn/register', function (AttestedRequest $r) {
        $r->save();

        return response()->noContent();
    });
    Route::get('account/export', [AccountController::class, 'export']);
    Route::delete('account', [AccountController::class, 'destroy'])->middleware('throttle:6,1');
    Route::get('notifications', [AccountController::class, 'notices'])->name('notices');
    Route::post('notifications/read', [AccountController::class, 'readNotices']);
    Route::get('notifications/unread', [AccountController::class, 'unread']);
    Route::put('notifications/preferences', [AccountController::class, 'preferences']);

    Route::controller(\App\Http\Controllers\AssistantController::class)->prefix('assistant')->group(function () {
        Route::get('/', 'index')->name('assistant');
        Route::post('/', 'start')->middleware('throttle:4,10');
        Route::get('{run}', 'status')->whereNumber('run');
        Route::post('{run}/apply', 'apply')->whereNumber('run')->middleware('throttle:10,1');
        Route::delete('{run}', 'discard')->whereNumber('run');
    });
    Route::get('my-page', [MyPage::class, 'show'])->name('my-page');
    Route::put('my-page', [MyPage::class, 'update'])->middleware('throttle:30,1');
    Route::get('my-page/share', [Share::class, 'mine']);

    Route::prefix('company')->group(function () {
        Route::get('/', [Company::class, 'index'])->name('company');
        Route::post('/', [Company::class, 'store'])->middleware('throttle:5,1');
        Route::get('new', [Company::class, 'create']);
        // Pages of the normal interface, shown inside the company administration.
        Route::get('statistics', [Stats::class, 'index'])->middleware('perm:analytics.view');
        Route::get('billing', [Billing::class, 'index'])->middleware('perm:billing.manage');
        Route::get('access', [Org::class, 'show'])->middleware('perm:members.manage');
        Route::middleware('perm:members.manage')->group(function () {
            Route::controller(Employees::class)->prefix('team')->group(function () {
                Route::get('/', 'index')->name('company.team');
                Route::post('/', 'store')->middleware('throttle:30,1');
                Route::post('import', 'import')->middleware('throttle:6,1');
                Route::post('self', 'self');
                Route::get('export', 'export');
                Route::post('join-link', 'joinLink');
                Route::delete('join-link', 'disableJoinLink');
                Route::get('{employee}', 'edit')->name('company.employee');
                Route::get('{employee}/share', [Share::class, 'employee']);
                Route::put('{employee}', 'update');
                Route::post('{employee}/invite', 'invite')->middleware('throttle:10,1');
                Route::post('{employee}/approve', 'approve');
                Route::delete('{employee}', 'destroy');
            });
        });
        Route::middleware('perm:settings.manage')->group(function () {
            Route::get('setup', [Company::class, 'setup'])->name('company.setup');
            Route::post('setup/finish', [Company::class, 'finish']);
            Route::post('dpa', [Company::class, 'acceptDpa']);
            Route::post('domain/verify', [Company::class, 'verifyDomain'])->middleware('throttle:10,1');
            Route::post('review', [Company::class, 'requestReview'])->middleware('throttle:3,1');
            Route::get('{section}', [Company::class, 'section'])->whereIn('section', ['basics', 'design', 'links', 'rules', 'domain'])->name('company.section');
            Route::put('{section}', [Company::class, 'update'])->whereIn('section', ['basics', 'design', 'links', 'rules', 'domain']);
        });
    });

    Route::post('organizations', [Org::class, 'store'])->middleware('throttle:10,1');
    Route::post('organizations/{id}/switch', [Org::class, 'switch']);

    Route::controller(Profiles::class)->prefix('profiles')->group(function () {
        Route::middleware('perm:profiles.view')->group(function () {
            Route::get('/', 'index')->name('profiles.index');
            Route::get('{profile}/share', [Share::class, 'profile']);
        });
        Route::middleware('perm:profiles.edit')->group(function () {
            Route::post('/', 'store');
            Route::get('{profile}/edit', 'edit')->name('profiles.edit');
            Route::get('{profile}/preview', 'preview');
            Route::put('{profile}/draft', 'draft');

            Route::post('{profile}/upload', 'upload');
            Route::put('{profile}', 'settings');
            Route::post('{profile}/versions/{version}', 'restore');
            Route::post('{profile}/template', 'saveTemplate');
            Route::delete('{profile}', 'destroy');
        });
        Route::middleware('perm:profiles.publish')->group(function () {
            Route::post('{profile}/publish', 'publish');
            Route::delete('{profile}/publish', 'unpublish');
        });
    });

    Route::middleware('perm:profiles.edit')->group(function () {
        Route::get('design/{profile?}', [DesignController::class, 'show'])->name('design');
        Route::put('design/{profile}', [DesignController::class, 'update'])->middleware('throttle:60,1');
    });

    Route::controller(Library::class)->group(function () {
        Route::middleware('perm:media.manage')->group(function () {
            Route::get('library', 'media')->name('media.index');
            Route::post('library', 'upload');
            Route::put('library/{media}', 'updateMedia');
            Route::post('library/{media}/replace', 'replaceMedia');
            Route::delete('library/{id}', 'deleteMedia');
            Route::post('library/{id}/restore', 'restoreMedia');
        });
        Route::middleware('perm:domains.manage')->group(function () {
            Route::get('domains', 'domains')->name('domains');
            Route::post('domains', 'storeDomain');
            Route::put('domains/{domain}', 'updateDomain');
            Route::post('domains/{domain}/verify', 'verifyDomain')->middleware('throttle:10,1');
            Route::delete('domains/{domain}', 'deleteDomain');
        });
    });

    Route::controller(Stats::class)->middleware('perm:analytics.view')->group(function () {
        Route::get('analytics', 'index')->name('analytics');
        Route::get('analytics/live', 'live');
        Route::get('analytics/export/{format}', 'export');
        Route::post('analytics/goals', 'storeGoal');
        Route::delete('analytics/goals/{goal}', 'deleteGoal');
    });
    Route::get('inbox', [Stats::class, 'inbox'])->middleware('perm:profiles.edit')->name('inbox');
    Route::delete('inbox/{submission}', [Stats::class, 'deleteSubmission'])->middleware('perm:profiles.edit');

    Route::controller(Org::class)->prefix('organization')->group(function () {
        Route::get('/', 'show')->name('organization')->middleware('perm:members.manage');
        Route::put('/', 'update')->middleware('perm:settings.manage');
        Route::delete('/', 'destroy')->middleware('perm:billing.manage');
        Route::post('domain/verify', 'verifyDomain')->middleware('perm:settings.manage');
        Route::middleware('perm:members.manage')->group(function () {
            Route::post('invitations', 'invite')->middleware('throttle:20,1');
            Route::delete('invitations/{invitation}', 'revoke');
            Route::put('members/{membership}', 'updateMember');
            Route::delete('members/{membership}', 'removeMember');
        });
        Route::post('roles', 'storeRole')->middleware('perm:roles.manage');
        Route::delete('roles/{role}', 'deleteRole')->middleware('perm:roles.manage');
    });

    Route::controller(Billing::class)->prefix('billing')->middleware('perm:billing.manage')->group(function () {
        Route::get('/', 'index')->name('billing');
        Route::post('subscribe', 'subscribe');
        Route::delete('subscriptions/{subscription}', 'cancel');
        Route::get('invoices/{invoice}', 'invoice');
    });

    Route::controller(Reseller::class)->prefix('reseller')->middleware('perm:billing.manage')->group(function () {
        Route::get('/', 'index')->name('reseller');
        Route::post('customers', 'storeCustomer');
        Route::put('customers/{customer}', 'updateCustomer');
        Route::post('invoices/{invoice}/paid', 'markPaid');
        Route::post('plans', 'storePlan');
        Route::post('branding', 'branding');
    });

    Route::controller(Integration::class)->middleware('perm:integrations.manage')->group(function () {
        Route::get('integrations', 'index')->name('integrations');
        Route::post('integrations/keys', 'createToken');
        Route::post('integrations/keys/{id}/rotate', 'rotateToken');
        Route::delete('integrations/keys/{id}', 'revokeToken');
        Route::post('integrations/webhooks', 'storeWebhook');
        Route::delete('integrations/webhooks/{webhook}', 'deleteWebhook');
        Route::post('integrations/webhooks/{webhook}/deliveries/{delivery}', 'redeliver');
        Route::post('integrations/plugins/{plugin}', 'installPlugin');
        Route::put('integrations/installations/{installation}', 'configurePlugin');
        Route::delete('integrations/installations/{installation}', 'uninstallPlugin');
        Route::get('automations', 'automations')->name('automations');
        Route::post('automations', 'saveAutomation');
        Route::put('automations/{automation}', 'saveAutomation');
        Route::post('automations/{automation}/test', 'testAutomation')->middleware('throttle:10,1');
        Route::delete('automations/{automation}', 'deleteAutomation');
    });

    Route::post('developers/join', [Developer::class, 'join']);
    Route::post('developers/plugins', [Developer::class, 'submit']);

    Route::controller(ThemeController::class)->prefix('admin/themes')->middleware('super')->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::put('{theme}', 'update');
        Route::post('{theme}/duplicate', 'duplicate');
        Route::delete('{theme}', 'destroy');
    });

    Route::controller(Admin::class)->prefix('admin')->middleware('super')->group(function () {
        Route::get('/', 'index')->name('admin');
        Route::get('users', 'users');
        Route::post('operator', 'saveOperator');
        Route::put('users/{user}', 'updateUser');
        Route::get('organizations', 'organizations');
        Route::put('organizations/{organization}', 'updateOrganization');
        Route::post('organizations/{organization}/review', 'reviewCompany');
        Route::get('plans', 'plans');
        Route::post('plans', 'savePlan');
        Route::put('plans/{plan}', 'savePlan');
        Route::get('billing', 'billing');
        Route::put('billing/{invoice}', 'invoiceAction');
        Route::get('licenses', 'licenses');
        Route::post('licenses/activate', 'activateLicense');
        Route::post('licenses/issue', 'issueLicense');
        Route::delete('licenses/{license}', 'revokeLicense');
        Route::get('settings/{tab?}', 'settings')->whereIn('tab', ['legal', 'access', 'mail', 'services', 'server', 'ai']);
        Route::post('config/{tab}', 'saveConfig')->whereIn('tab', ['mail', 'services', 'server', 'ai'])->middleware('throttle:10,1');
        Route::post('testmail', 'testMail')->middleware('throttle:5,1');
        Route::post('sso/test', 'testSso')->middleware('throttle:20,1');
        Route::post('ai/test', 'testAi')->middleware('throttle:6,1');
        Route::post('branding', 'saveBranding');
        Route::post('settings', 'saveSettings');
        Route::post('templates', 'saveTemplate');
        Route::get('logs', 'logs');
        Route::get('backups', 'backups');
        Route::post('backups', 'createBackup');
        Route::post('backups/{backup}', 'backupAction');
        Route::get('moderation', 'moderation');
        Route::post('moderation/reports/{report}', 'moderate');
        Route::post('moderation/actions/{action}/revert', 'revert');
        Route::post('moderation/rules', 'storeRule');
        Route::delete('moderation/rules/{rule}', 'deleteRule');
        Route::post('profiles/{profile}/verify', 'verifyProfile');
        Route::get('updates', 'updates');
        Route::post('updates', 'update');
        Route::get('plugins', 'plugins');
        Route::put('plugins/{plugin}', 'reviewPlugin');
    });
});

// Public profile routes come last: the slug is the catch all.
// "name" or "company/name"; the excluded words are the actions below a page.
Route::where(['slug' => '[a-z0-9][a-z0-9-]*(?:/(?!(?:unlock|report|send|vote|vcard|login|start|verwaltung)(?:/|$))[a-z0-9][a-z0-9-]*)?'])->group(function () {
    Route::get('r/{slug}/{uid}/{index}', [Visitor::class, 'click'])->whereNumber('index')->name('click');
    Route::post('e/{slug}', [Visitor::class, 'beacon'])->middleware('throttle:beacon');
    Route::get('{slug}', [Visitor::class, 'show'])->name('profile.public');
    Route::post('{slug}/unlock', [Visitor::class, 'unlock'])->middleware('throttle:login');
    Route::post('{slug}/send/{uid}', [Visitor::class, 'submit'])->middleware('throttle:forms');
    Route::post('{slug}/vote/{uid}', [Visitor::class, 'vote'])->middleware('throttle:forms');
    Route::get('{slug}/vcard/{uid}', [Visitor::class, 'vcard']);
    Route::match(['get', 'post'], '{slug}/report', [Visitor::class, 'report'])->middleware('throttle:forms');
});
