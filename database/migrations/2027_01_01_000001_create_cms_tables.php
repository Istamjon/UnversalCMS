<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('languages', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();
            $table->string('hreflang', 20);
            $table->string('name', 60);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 120)->primary();
            $table->longText('value')->nullable();
        });

        Schema::create('media_folders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('media_folders')->nullOnDelete();
            $table->string('name', 120);
            $table->timestamps();
        });

        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('folder_id')->nullable()->constrained('media_folders')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('path', 191)->unique();
            $table->string('mime', 100);
            $table->unsignedBigInteger('size')->default(0);
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->json('variants')->nullable();
            $table->json('alt')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('category_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 12);
            $table->string('name', 160);
            $table->string('slug', 160);
            $table->string('description', 320)->nullable();
            $table->unique(['category_id', 'locale']);
            $table->unique(['locale', 'slug']);
        });

        Schema::create('entries', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('entries')->nullOnDelete();
            $table->foreignId('media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->unsignedInteger('sort')->default(0);
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('category_entry', function (Blueprint $table) {
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('entry_id')->constrained()->cascadeOnDelete();
            $table->primary(['category_id', 'entry_id']);
        });

        Schema::create('entry_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entry_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('locale', 12);
            $table->string('title');
            $table->string('slug', 160);
            $table->text('excerpt')->nullable();
            $table->json('blocks')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->json('seo')->nullable();
            $table->timestamps();
            $table->unique(['entry_id', 'locale']);
            $table->unique(['type', 'locale', 'slug']);
            $table->index(['locale', 'status', 'published_at']);
        });

        Schema::create('revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entry_translation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->json('data');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('location', 60)->unique();
            $table->json('items')->nullable();
            $table->timestamps();
        });

        Schema::create('form_submissions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->string('email', 191)->nullable();
            $table->string('phone', 60)->nullable();
            $table->text('message')->nullable();
            $table->string('locale', 12)->nullable();
            $table->string('page_url', 500)->nullable();
            $table->string('status', 20)->default('new')->index();
            $table->timestamps();
        });

        Schema::create('redirects', function (Blueprint $table) {
            $table->id();
            $table->string('from_path', 500);
            $table->char('from_hash', 40)->unique();
            $table->string('to_url', 1000);
            $table->unsignedSmallInteger('code')->default(301);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_auto')->default(false);
            $table->unsignedBigInteger('hits')->default(0);
            $table->timestamps();
        });

        Schema::create('api_keys', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('prefix', 12);
            $table->char('hash', 64)->unique();
            $table->unsignedInteger('rate_limit')->default(120);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 60);
            $table->string('subject')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'api_keys', 'redirects', 'form_submissions', 'menus', 'revisions', 'entry_translations', 'category_entry', 'entries', 'category_translations', 'categories', 'media', 'media_folders', 'settings', 'languages'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
