<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function tenant(Blueprint $t): void
    {
        $t->foreignId('organization_id')->constrained()->cascadeOnDelete();
    }

    public function up(): void
    {
        Schema::create('analytics_events', function (Blueprint $t) {
            $t->id();
            $this->tenant($t);
            $t->foreignId('profile_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('page_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('type', 20);
            $t->string('name', 80)->nullable();
            $t->string('component_uid', 16)->nullable();
            $t->char('visitor', 64);
            $t->string('referrer', 120)->nullable();
            $t->string('source', 30)->default('direct');
            $t->string('utm_source', 80)->nullable();
            $t->string('utm_medium', 80)->nullable();
            $t->string('utm_campaign', 80)->nullable();
            $t->char('country', 2)->nullable();
            $t->string('device', 12);
            $t->string('browser', 20);
            $t->string('os', 20);
            $t->timestamp('created_at')->index();
            $t->index(['organization_id', 'created_at']);
            $t->index(['profile_id', 'type', 'created_at']);
        });

        Schema::create('goals', function (Blueprint $t) {
            $t->id();
            $this->tenant($t);
            $t->string('name');
            $t->string('type', 20); // click | event | conversion
            $t->string('match', 80)->nullable();
            $t->timestamps();
        });

        Schema::create('submissions', function (Blueprint $t) {
            $t->id();
            $this->tenant($t);
            $t->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $t->string('component_uid', 16);
            $t->string('kind', 20); // contact | booking | vote
            $t->json('data');
            $t->char('visitor', 64)->nullable();
            $t->timestamps();
            $t->index(['profile_id', 'component_uid', 'kind']);
        });

        Schema::create('subscriptions', function (Blueprint $t) {
            $t->id();
            $this->tenant($t);
            $t->foreignId('plan_id')->constrained()->restrictOnDelete();
            $t->string('provider', 20);
            $t->string('provider_ref')->nullable()->index();
            $t->string('interval', 10); // month | year | once | custom
            $t->string('status', 20)->default('pending');
            $t->timestamp('current_period_end')->nullable();
            $t->timestamps();
        });

        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $this->tenant($t);
            $t->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $t->string('number', 30)->unique();
            $t->unsignedInteger('amount');
            $t->string('currency', 3);
            $t->string('status', 20)->default('open');
            $t->string('description');
            $t->string('provider', 20)->default('manual');
            $t->string('provider_ref')->nullable()->index();
            $t->timestamp('paid_at')->nullable();
            $t->timestamp('refunded_at')->nullable();
            $t->timestamps();
        });

        Schema::create('webhook_receipts', function (Blueprint $t) {
            $t->id();
            $t->string('provider', 20);
            $t->string('event_id', 190);
            $t->timestamps();
            $t->unique(['provider', 'event_id']);
        });

        Schema::create('licenses', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->string('customer');
            $t->string('plan', 60);
            $t->string('installation_id', 64)->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->timestamp('revoked_at')->nullable();
            $t->text('key');
            $t->json('history')->nullable();
            $t->timestamps();
        });

        Schema::create('webhooks', function (Blueprint $t) {
            $t->id();
            $this->tenant($t);
            $t->string('url', 500);
            $t->json('events');
            $t->text('secret');
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('webhook_deliveries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('webhook_id')->constrained()->cascadeOnDelete();
            $t->uuid('event_id');
            $t->string('event', 60);
            $t->json('payload');
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->unsignedSmallInteger('response_status')->nullable();
            $t->string('error', 500)->nullable();
            $t->timestamp('delivered_at')->nullable();
            $t->timestamp('next_attempt_at')->nullable()->index();
            $t->timestamps();
        });

        Schema::create('automations', function (Blueprint $t) {
            $t->id();
            $this->tenant($t);
            $t->string('name');
            $t->string('trigger', 60);
            $t->json('steps');
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('automation_runs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('automation_id')->constrained()->cascadeOnDelete();
            $t->string('status', 20)->default('pending');
            $t->json('payload');
            $t->json('queue');
            $t->json('log');
            $t->timestamp('resume_at')->nullable()->index();
            $t->timestamps();
        });

        Schema::create('plugins', function (Blueprint $t) {
            $t->id();
            $t->foreignId('developer_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('slug', 60);
            $t->string('name');
            $t->string('version', 20);
            $t->json('manifest');
            $t->string('status', 20)->default('review');
            $t->timestamps();
            $t->unique(['slug', 'version']);
        });

        Schema::create('plugin_installations', function (Blueprint $t) {
            $t->id();
            $this->tenant($t);
            $t->foreignId('plugin_id')->constrained()->cascadeOnDelete();
            $t->string('slug', 60);
            $t->json('granted');
            $t->json('config')->nullable();
            $t->text('secret');
            $t->boolean('active')->default(true);
            $t->timestamps();
            $t->unique(['organization_id', 'slug']);
        });

        Schema::table('personal_access_tokens', function (Blueprint $t) {
            $t->foreignId('organization_id')->nullable()->constrained()->cascadeOnDelete();
        });

        Schema::create('notices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('event', 60);
            $t->string('title');
            $t->string('body', 1000)->nullable();
            $t->string('url', 500)->nullable();
            $t->string('mail_status', 20)->default('skipped');
            $t->unsignedTinyInteger('mail_attempts')->default(0);
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });

        Schema::create('notice_templates', function (Blueprint $t) {
            $t->id();
            $t->string('event', 60);
            $t->string('locale', 8);
            $t->string('title');
            $t->string('body', 1000);
            $t->unique(['event', 'locale']);
        });

        Schema::create('logs', function (Blueprint $t) {
            $t->id();
            $t->string('channel', 12)->index();
            $t->string('action', 80);
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedBigInteger('organization_id')->nullable()->index();
            $t->json('context')->nullable();
            $t->string('ip', 45)->nullable(); // anonymised
            $t->timestamp('created_at')->index();
        });

        Schema::create('reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $t->string('reason', 40);
            $t->string('details', 2000)->nullable();
            $t->string('reporter_email')->nullable();
            $t->string('status', 20)->default('open');
            $t->unsignedTinyInteger('level')->default(1);
            $t->timestamps();
        });

        Schema::create('moderation_actions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('report_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('profile_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // moderator
            $t->foreignId('target_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('action', 20);
            $t->string('note', 2000)->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->timestamp('reverted_at')->nullable();
            $t->timestamps();
        });

        Schema::create('moderation_rules', function (Blueprint $t) {
            $t->id();
            $t->string('term', 190);
            $t->string('action', 10)->default('flag'); // flag | block
            $t->timestamps();
        });

        Schema::create('backups', function (Blueprint $t) {
            $t->id();
            $t->string('file');
            $t->unsignedBigInteger('size')->default(0);
            $t->char('checksum', 64)->nullable();
            $t->string('status', 20)->default('running');
            $t->string('error', 500)->nullable();
            $t->timestamps();
        });

        Schema::create('metrics', function (Blueprint $t) {
            $t->id();
            $t->json('values');
            $t->timestamp('created_at')->index();
        });

        Schema::create('updates', function (Blueprint $t) {
            $t->id();
            $t->string('from_version', 20);
            $t->string('to_version', 20);
            $t->string('status', 20);
            $t->text('log')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['updates', 'metrics', 'backups', 'moderation_rules', 'moderation_actions', 'reports', 'logs', 'notice_templates', 'notices', 'plugin_installations', 'plugins', 'automation_runs', 'automations', 'webhook_deliveries', 'webhooks', 'licenses', 'webhook_receipts', 'invoices', 'subscriptions', 'submissions', 'goals', 'analytics_events'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
