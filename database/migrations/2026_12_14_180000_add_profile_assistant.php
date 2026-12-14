<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('ai_name')->nullable();
            $table->timestamp('ai_consented_at')->nullable();
        });
        Schema::create('ai_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('queued');
            $table->longText('input')->nullable();
            $table->longText('result')->nullable();
            $table->string('error')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_runs');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['ai_name', 'ai_consented_at']));
    }
};
