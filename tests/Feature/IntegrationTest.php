<?php

namespace Tests\Feature;

use App\Models\Automation;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Webhook;
use App\Models\WebhookDelivery;
use App\Services\Automations;
use App\Services\Billing;
use App\Services\Events;
use App\Services\Licensing;
use App\Support\Tenant;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IntegrationTest extends TestCase
{
    public function test_webhooks_are_signed_and_retried(): void
    {
        $user = $this->user('a@example.com', 'pro');
        Tenant::run($this->org($user), fn () => Webhook::create(['url' => 'https://example.com/hook', 'events' => ['form.submitted'], 'secret' => 'topsecret']));
        Http::fake(['*' => Http::sequence()->push('', 500)->push('', 200)]);

        app(Events::class)->emit($this->org($user), 'form.submitted', ['name' => 'N']);
        $delivery = WebhookDelivery::first();
        $this->assertSame(1, $delivery->attempts);
        $this->assertNotNull($delivery->next_attempt_at);

        $this->travel(5)->minutes();
        $this->artisan('platform tick');
        $this->assertNotNull($delivery->fresh()->delivered_at);
        Http::assertSent(fn ($r) => $r->header('X-Webhook-Signature')[0] === 'sha256='.hash_hmac('sha256', $r->header('X-Webhook-Timestamp')[0].'.'.$r->body(), 'topsecret'));
    }

    public function test_automation_branches_waits_and_resumes(): void
    {
        $user = $this->user('a@example.com', 'pro');
        Http::fake();
        $run = Tenant::run($this->org($user), function () {
            $automation = Automation::create(['name' => 'A', 'trigger' => 'form.submitted', 'steps' => [
                ['type' => 'condition', 'field' => 'name', 'op' => 'equals', 'value' => 'Eva', 'then' => [
                    ['type' => 'delay', 'minutes' => 10], ['type' => 'chat', 'url' => 'https://example.com/slack', 'text' => 'Hallo {name}'],
                ], 'else' => []],
            ]]);
            $run = app(Automations::class)->start($automation, ['name' => 'Eva']);
            app(Automations::class)->resume($run);

            return $run->refresh();
        });
        $this->assertSame('waiting', $run->status);
        Http::assertNothingSent();

        $this->travel(11)->minutes();
        $this->artisan('platform tick');
        $this->assertSame('done', $run->fresh()->status);
        Http::assertSent(fn ($r) => $r['text'] === 'Hallo Eva');
    }

    public function test_stripe_webhook_requires_a_signature_and_is_idempotent(): void
    {
        config(['services.stripe' => ['secret' => 'sk_test', 'webhook_secret' => 'whsec_test']]);
        $user = $this->user();
        $pro = Plan::where('slug', 'pro')->first();
        Http::fake(['api.stripe.com/*' => Http::response(['url' => 'https://checkout.stripe.test/x'])]);
        $url = Tenant::run($this->org($user), fn () => app(Billing::class)->subscribe($this->org($user), $pro, 'month', 'stripe', url('/billing')));
        $this->assertSame('https://checkout.stripe.test/x', $url);
        $invoice = Invoice::first();

        $body = json_encode(['id' => 'evt_1', 'type' => 'checkout.session.completed', 'data' => ['object' => ['payment_status' => 'paid', 'subscription' => 'sub_1', 'metadata' => ['invoice' => $invoice->id]]]]);
        $send = fn (string $signature) => $this->call('POST', '/payments/webhook/stripe', server: ['HTTP_STRIPE_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'], content: $body);
        $send('t='.time().',v1=deadbeef')->assertStatus(400);
        $this->assertSame('open', $invoice->fresh()->status);

        $signature = 't='.($t = time()).',v1='.hash_hmac('sha256', "$t.$body", 'whsec_test');
        $send($signature)->assertOk();
        $send($signature)->assertOk();
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame($pro->id, $this->org($user)->plan_id);
        $this->assertSame(1, Invoice::count());
    }

    public function test_license_keys_are_signed_and_grace_applies(): void
    {
        $pair = sodium_crypto_sign_keypair();
        config(['platform.license_public_key' => base64_encode(sodium_crypto_sign_publickey($pair)), 'platform.mode' => 'self-hosted', 'platform.license_server' => null]);
        $licensing = app(Licensing::class);
        $key = Licensing::issue(['id' => 'x', 'customer' => 'c', 'plan' => 'business', 'expires' => now()->addDay()->toDateString()], base64_encode(sodium_crypto_sign_secretkey($pair)));

        $this->assertFalse($licensing->activate(substr($key, 0, -4).'AAAA'));
        $this->assertTrue($licensing->activate($key));
        $this->assertSame('active', $licensing->status()['state']);
        $this->travel(3)->days();
        $this->assertSame('expired', $licensing->status()['state']);
    }

    public function test_self_hosted_without_licence_has_no_limits_and_no_checkout(): void
    {
        $user = $this->user('own@example.com');
        $org = $this->org($user);
        $limits = app(\App\Services\PlanLimits::class);

        // The public platform applies the default tariff.
        $this->assertSame(3, $limits->limit($org, 'profiles'));
        $this->assertFalse($limits->has($org, 'api'));

        config(['platform.mode' => 'self-hosted']);
        $this->assertNull($limits->plan($org));
        $this->assertNull($limits->limit($org, 'profiles'));
        $this->assertTrue($limits->has($org, 'api'));
        $this->actingAs($user)->get('/billing')->assertOk()->assertSee('∞');
        $this->actingAs($user)->post('/billing/subscribe', ['plan_id' => 1, 'interval' => 'month'])->assertNotFound();
    }

    public function test_reseller_cannot_touch_foreign_customers(): void
    {
        $a = $this->user('a@example.com', 'business');
        $org = app(\App\Services\Accounts::class)->createOrganization($a, 'Reseller', ['is_reseller' => true]);
        $a->forceFill(['current_organization_id' => $org->id])->save();
        $stranger = $this->user('s@example.com');

        $this->actingAs($a)->put('/reseller/customers/'.$this->org($stranger)->id, ['suspended' => 1])->assertNotFound();
        $this->assertNull($this->org($stranger)->suspended_at);
    }
}
