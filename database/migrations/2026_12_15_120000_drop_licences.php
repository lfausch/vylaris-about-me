<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Licences are gone: an own installation has no limits. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('licenses');
        DB::table('settings')->whereIn('key', ['license_key', 'license_history', 'license_checked_at', 'license_remote'])->delete();
    }

    public function down(): void {}
};
