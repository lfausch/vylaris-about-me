<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('reseller_id')->nullable()->index();
            $t->string('name');
            $t->string('slug');
            $t->unsignedInteger('price_monthly')->default(0);
            $t->unsignedInteger('price_yearly')->default(0);
            $t->unsignedInteger('price_once')->default(0);
            $t->string('currency', 3)->default('CHF');
            $t->json('limits');
            $t->boolean('is_default')->default(false);
            $t->boolean('active')->default(true);
            $t->timestamps();
            $t->unique(['reseller_id', 'slug']);
        });

        Schema::create('organizations', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->foreignId('parent_id')->nullable()->constrained('organizations')->restrictOnDelete();
            $t->foreignId('reseller_id')->nullable()->constrained('organizations')->restrictOnDelete();
            $t->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $t->boolean('is_personal')->default(false);
            $t->boolean('is_reseller')->default(false);
            $t->string('email_domain')->nullable()->index();
            $t->string('domain_token', 64)->nullable();
            $t->timestamp('domain_verified_at')->nullable();
            $t->boolean('domain_auto_join')->default(false);
            $t->unsignedSmallInteger('retention_days')->default(365);
            $t->timestamp('suspended_at')->nullable();
            $t->timestamps();
        });

        Schema::table('users', function (Blueprint $t) {
            $t->string('locale', 8)->default('de');
            $t->string('timezone', 64)->default('Europe/Zurich');
            $t->boolean('is_super_admin')->default(false);
            $t->timestamp('suspended_at')->nullable();
            $t->text('totp_secret')->nullable();
            $t->text('recovery_codes')->nullable();
            $t->unsignedBigInteger('totp_last_step')->nullable();
            $t->foreignId('current_organization_id')->nullable()->constrained('organizations')->nullOnDelete();
            $t->json('notification_prefs')->nullable();
            $t->boolean('is_developer')->default(false);
        });

        Schema::create('social_accounts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('provider', 30);
            $t->string('provider_id');
            $t->timestamps();
            $t->unique(['provider', 'provider_id']);
        });

        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organization_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('key', 40)->nullable();
            $t->json('permissions');
            $t->timestamps();
        });

        Schema::create('memberships', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('role_id')->constrained()->restrictOnDelete();
            $t->timestamps();
            $t->unique(['organization_id', 'user_id']);
        });

        Schema::create('invitations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $t->foreignId('role_id')->constrained()->cascadeOnDelete();
            $t->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('email')->index();
            $t->string('token_hash', 64)->unique();
            $t->timestamp('expires_at');
            $t->timestamp('accepted_at')->nullable();
            $t->timestamp('revoked_at')->nullable();
            $t->timestamps();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('organization_id')->default(0); // 0 = global
            $t->string('key', 100);
            $t->text('value')->nullable();
            $t->unique(['organization_id', 'key']);
        });
    }

    public function down(): void
    {
        foreach (['settings', 'invitations', 'memberships', 'roles', 'social_accounts', 'organizations', 'plans'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
