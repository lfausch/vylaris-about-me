<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('themes', function (Blueprint $table) {
            $table->boolean('premium')->default(false);
        });

        // Installations that already run do not seed again, so the new themes arrive here.
        foreach (config('themes.presets') as $name => $tokens) {
            if (! DB::table('themes')->whereNull('organization_id')->where('name', $name)->exists()) {
                DB::table('themes')->insert(['name' => $name, 'tokens' => json_encode($tokens + config('themes.default')),
                    'premium' => in_array($name, config('themes.premium'), true), 'created_at' => now(), 'updated_at' => now()]);
            }
        }

        // Paid plans include the premium themes from the start.
        foreach (DB::table('plans')->where(fn ($q) => $q->where('price_monthly', '>', 0)->orWhere('price_yearly', '>', 0)->orWhere('price_once', '>', 0))->get() as $plan) {
            $limits = json_decode($plan->limits ?? '[]', true) ?: [];
            DB::table('plans')->where('id', $plan->id)->update(['limits' => json_encode($limits + ['premium_themes' => true])]);
        }
    }

    public function down(): void
    {
        Schema::table('themes', function (Blueprint $table) {
            $table->dropColumn('premium');
        });
    }
};
