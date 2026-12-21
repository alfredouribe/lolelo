<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** specs/data-model.md "players" (CR-002): shared cache of followed players, no owner. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('players', function (Blueprint $table) {
            $table->id();
            $table->string('puuid', 78);
            $table->string('game_name', 32);
            $table->string('tag_line', 8);
            $table->string('platform', 5);
            $table->string('region', 10);
            $table->integer('profile_icon_id')->nullable();
            $table->integer('summoner_level')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->string('last_sync_error', 32)->nullable();
            $table->timestamp('last_looked_up_at')->nullable();
            $table->timestamps();

            $table->unique(['puuid', 'platform']);
            $table->index(['game_name', 'tag_line', 'platform']);
        });

        Schema::create('rank_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('player_id')->constrained()->cascadeOnDelete();
            $table->string('queue', 20);
            $table->string('tier', 12)->nullable();
            $table->string('division', 3)->nullable();
            $table->smallInteger('lp');
            $table->integer('wins');
            $table->integer('losses');
            $table->timestamp('captured_at');

            $table->index(['player_id', 'queue', 'captured_at']);
        });

        Schema::create('match_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('player_id')->constrained()->cascadeOnDelete();
            $table->string('match_id', 32);
            $table->string('queue', 20);
            $table->boolean('win');
            $table->boolean('remake');
            $table->integer('champion_id')->nullable();
            $table->timestamp('played_at');
            $table->timestamp('created_at')->nullable();

            $table->unique(['player_id', 'match_id']);
            $table->index(['player_id', 'queue', 'played_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_results');
        Schema::dropIfExists('rank_snapshots');
        Schema::dropIfExists('players');
    }
};
