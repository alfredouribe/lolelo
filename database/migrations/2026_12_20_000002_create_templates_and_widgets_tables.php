<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** 004 — data-model "templates" and "widgets" (CR-002: a widget follows a player). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('templates', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 64)->unique();
            $table->string('name', 100);
            $table->string('description')->nullable();
            $table->boolean('is_system')->default(true);
            $table->text('html')->nullable();
            $table->text('css')->nullable();
            $table->json('default_config');
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });

        Schema::create('widgets', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('player_id')->constrained()->restrictOnDelete();
            $table->foreignId('template_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('name', 60);
            $table->char('public_token', 32)->unique();
            $table->string('queue', 20);
            $table->json('config');
            $table->text('custom_html')->nullable();
            $table->text('custom_css')->nullable();
            $table->text('compiled_html')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_viewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('widgets');
        Schema::dropIfExists('templates');
    }
};
