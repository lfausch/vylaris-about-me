<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Account types, company addresses (/company/name), approval and employees. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $t) {
            $t->string('type', 20)->default('personal')->index();
            $t->timestamp('approved_at')->nullable();
            $t->timestamp('rejected_at')->nullable();
            $t->timestamp('review_requested_at')->nullable();
            $t->json('company')->nullable();
            $t->unsignedInteger('employee_limit')->nullable();
            $t->string('join_code', 64)->nullable()->unique();
            $t->timestamp('reported_at')->nullable();
            $t->string('report_note', 1000)->nullable();
        });
        // Organisations that exist already stay online.
        DB::table('organizations')->where('is_personal', false)->update(['type' => 'company', 'approved_at' => now()]);

        // A slug is unique inside its namespace: 0 is /name, otherwise /company/name.
        Schema::table('profiles', function (Blueprint $t) {
            $t->unsignedBigInteger('namespace')->default(0);
        });
        Schema::table('profiles', function (Blueprint $t) {
            $t->dropUnique(['slug']);
            $t->unique(['namespace', 'slug']);
            $t->index('slug');
        });
        foreach (['company', 'join', 'my-page'] as $reserved) {
            DB::table('profiles')->where('slug', $reserved)->update(['slug' => $reserved.'-'.bin2hex(random_bytes(2))]);
        }
        // A company must not claim a name that already belongs to somebody else's page.
        foreach (DB::table('organizations')->where('type', 'company')->get(['id', 'slug']) as $org) {
            if (DB::table('profiles')->where('slug', $org->slug)->where('organization_id', '!=', $org->id)->exists()) {
                DB::table('organizations')->where('id', $org->id)->update(['slug' => $org->slug.'-'.$org->id]);
            }
        }

        Schema::create('employees', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('profile_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name', 100);
            $t->string('email', 190);
            $t->string('slug', 60);
            $t->string('job_title', 100)->nullable();
            $t->string('department', 100)->nullable();
            $t->string('phone', 50)->nullable();
            $t->json('link_ids')->nullable();
            $t->string('status', 20)->default('invited');
            $t->boolean('listed')->default(true);
            $t->timestamp('invited_at')->nullable();
            $t->timestamps();
            $t->unique(['organization_id', 'email']);
            $t->index(['organization_id', 'slug']);
        });

        Schema::table('invitations', function (Blueprint $t) {
            // True when the link reached the address by e-mail, which proves it.
            $t->boolean('proves_email')->default(false);
        });

        foreach (['free' => 5, 'pro' => 50, 'business' => null] as $slug => $employees) {
            foreach (DB::table('plans')->whereNull('reseller_id')->where('slug', $slug)->get(['id', 'limits']) as $plan) {
                $limits = json_decode($plan->limits, true) ?: [];
                if (! array_key_exists('employees', $limits)) {
                    DB::table('plans')->where('id', $plan->id)->update(['limits' => json_encode($limits + ['employees' => $employees])]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
        Schema::table('invitations', fn (Blueprint $t) => $t->dropColumn('proves_email'));
        Schema::table('profiles', function (Blueprint $t) {
            $t->dropUnique(['namespace', 'slug']);
            $t->dropIndex(['slug']);
            $t->unique('slug');
        });
        Schema::table('profiles', fn (Blueprint $t) => $t->dropColumn('namespace'));
        Schema::table('organizations', function (Blueprint $t) {
            $t->dropUnique(['join_code']);
            $t->dropIndex(['type']);
            $t->dropColumn(['type', 'approved_at', 'rejected_at', 'review_requested_at', 'company', 'employee_limit', 'join_code', 'reported_at', 'report_note']);
        });
    }
};
