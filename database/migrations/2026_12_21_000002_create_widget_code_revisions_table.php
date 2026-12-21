<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** CR-004 — data-model "widget_code_revisions" (007): the last 20 saved versions of a widget's code. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('widget_code_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('widget_id')->constrained()->cascadeOnDelete();
            $table->text('custom_html');
            $table->text('custom_css');
            $table->unsignedInteger('size_bytes');
            $table->timestamp('created_at')->nullable();
            $table->index(['widget_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('widget_code_revisions');
    }
};
