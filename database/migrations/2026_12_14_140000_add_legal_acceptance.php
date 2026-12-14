<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->timestamp('terms_accepted_at')->nullable();
            $t->string('terms_version', 12)->nullable();
        });
        Schema::table('organizations', function (Blueprint $t) {
            $t->timestamp('dpa_accepted_at')->nullable();
            $t->string('dpa_version', 12)->nullable();
            $t->unsignedBigInteger('dpa_accepted_by')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['terms_accepted_at', 'terms_version']));
        Schema::table('organizations', fn (Blueprint $t) => $t->dropColumn(['dpa_accepted_at', 'dpa_version', 'dpa_accepted_by']));
    }
};
