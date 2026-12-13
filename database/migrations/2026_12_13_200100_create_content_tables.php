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
        Schema::create('themes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organization_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->json('tokens');
            $t->timestamps();
        });

        Schema::create('templates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organization_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->json('snapshot');
            $t->timestamps();
        });

        Schema::create('profiles', function (Blueprint $t) {
            $t->id();
            $this->tenant($t);
            $t->string('slug', 60)->unique();
            $t->string('title');
            $t->string('kind', 30)->default('personal');
            $t->foreignId('theme_id')->nullable()->constrained()->nullOnDelete();
            $t->string('visibility', 20)->default('public');
            $t->string('password')->nullable();
            $t->timestamp('visible_from')->nullable();
            $t->timestamp('visible_until')->nullable();
            $t->json('design')->nullable();
            $t->json('seo')->nullable();
            $t->unsignedBigInteger('published_version_id')->nullable();
            $t->timestamp('published_at')->nullable();
            $t->timestamp('verified_at')->nullable();
            $t->timestamp('suspended_at')->nullable();
            $t->timestamps();
        });

        Schema::create('profile_components', function (Blueprint $t) {
            $t->id();
            $t->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $t->string('uid', 16);
            $t->string('type', 30);
            $t->unsignedInteger('position');
            $t->json('config');
            $t->json('style')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
            $t->unique(['profile_id', 'uid']);
        });

        Schema::create('profile_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedInteger('number');
            $t->json('snapshot');
            $t->timestamps();
            $t->unique(['profile_id', 'number']);
        });

        Schema::create('domains', function (Blueprint $t) {
            $t->id();
            $this->tenant($t);
            $t->foreignId('profile_id')->nullable()->constrained()->nullOnDelete();
            $t->string('host')->unique();
            $t->string('token', 64);
            $t->timestamp('verified_at')->nullable();
            $t->string('ssl_status', 20)->default('unknown');
            $t->timestamp('ssl_expires_at')->nullable();
            $t->timestamp('checked_at')->nullable();
            $t->timestamps();
        });

        Schema::create('media', function (Blueprint $t) {
            $t->id();
            $this->tenant($t);
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('folder', 120)->default('')->index();
            $t->string('category', 60)->nullable();
            $t->string('name');
            $t->string('alt')->nullable();
            $t->string('path');
            $t->string('thumb_path')->nullable();
            $t->string('mime', 100);
            $t->unsignedBigInteger('size');
            $t->unsignedInteger('width')->nullable();
            $t->unsignedInteger('height')->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->string('uuid', 36)->unique();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('media_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('media_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('version');
            $t->string('path');
            $t->unsignedBigInteger('size');
            $t->timestamps();
        });

        Schema::create('pages', function (Blueprint $t) {
            $t->id();
            $this->tenant($t);
            $t->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('type', 20)->default('page');
            $t->string('locale', 8)->default('de');
            $t->string('slug', 120);
            $t->string('title');
            $t->text('excerpt')->nullable();
            $t->longText('body')->nullable();
            $t->foreignId('media_id')->nullable()->constrained('media')->nullOnDelete();
            $t->string('status', 20)->default('draft');
            $t->timestamp('publish_at')->nullable();
            $t->json('seo')->nullable();
            $t->foreignId('theme_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->unique(['organization_id', 'locale', 'slug']);
        });

        Schema::create('page_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('page_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title');
            $t->longText('body')->nullable();
            $t->timestamps();
        });

        Schema::create('terms', function (Blueprint $t) {
            $t->id();
            $this->tenant($t);
            $t->string('type', 10); // category | tag
            $t->string('name', 80);
            $t->string('slug', 90);
            $t->unique(['organization_id', 'type', 'slug']);
        });

        Schema::create('page_term', function (Blueprint $t) {
            $t->foreignId('page_id')->constrained()->cascadeOnDelete();
            $t->foreignId('term_id')->constrained()->cascadeOnDelete();
            $t->primary(['page_id', 'term_id']);
        });

        Schema::create('navigation_items', function (Blueprint $t) {
            $t->id();
            $this->tenant($t);
            $t->string('label', 80);
            $t->string('url', 500);
            $t->unsignedSmallInteger('position')->default(0);
        });

        Schema::create('redirects', function (Blueprint $t) {
            $t->id();
            $this->tenant($t);
            $t->string('from_path', 190);
            $t->string('to_url', 500);
            $t->unsignedSmallInteger('status')->default(301);
            $t->unique(['organization_id', 'from_path']);
        });
    }

    public function down(): void
    {
        foreach (['redirects', 'navigation_items', 'page_term', 'terms', 'page_versions', 'pages', 'media_versions', 'media', 'domains', 'profile_versions', 'profile_components', 'profiles', 'templates', 'themes'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
