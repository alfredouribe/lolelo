<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** CR-004 — data-model "widgets": compiled custom code (009) and its revision. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('widgets', function (Blueprint $table): void {
            $table->text('compiled_css')->nullable()->after('compiled_html');
            $table->json('compiled_ast')->nullable()->after('compiled_css');
            $table->unsignedInteger('code_revision')->default(0)->after('compiled_ast');
        });
    }

    public function down(): void
    {
        Schema::table('widgets', function (Blueprint $table): void {
            $table->dropColumn(['compiled_css', 'compiled_ast', 'code_revision']);
        });
    }
};
