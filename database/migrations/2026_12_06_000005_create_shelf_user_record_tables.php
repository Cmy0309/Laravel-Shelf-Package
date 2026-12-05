<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PluginPlatform\Shelf\Enums\ShelfRunStatus;
use PluginPlatform\Shelf\Enums\ShelfUserTitleStatus;

return new class extends Migration
{
    public function up(): void
    {
        // A user's relation to a title: status, rating, favourite and the run in progress.
        Schema::create('shelf_user_titles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->foreignId('title_id')->constrained('shelf_titles')->cascadeOnDelete();
            $table->string('status', 20)->default(ShelfUserTitleStatus::INTERESTED->value)->index();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->boolean('is_favorite')->default(false);
            $table->text('note')->nullable();
            $table->unsignedBigInteger('current_run_id')->nullable();

            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->unique(['user_id', 'title_id']);
        });

        // One viewing of a title (or one season of it): run_no 1 is the first time, 2 a rewatch, ...
        Schema::create('shelf_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_title_id')->constrained('shelf_user_titles')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id')->index();
            $table->foreignId('title_id')->constrained('shelf_titles')->cascadeOnDelete();
            $table->foreignId('season_id')->nullable()->constrained('shelf_seasons')->nullOnDelete();
            $table->unsignedInteger('run_no');
            $table->string('status', 20)->default(ShelfRunStatus::IN_PROGRESS->value);
            $table->string('platform', 50)->nullable();
            $table->unsignedInteger('progress_count')->default(0);
            $table->unsignedBigInteger('last_unit_id')->nullable();
            $table->text('note')->nullable();

            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
        });

        // A unit in a run, in any order; position records where the user stopped inside the unit.
        Schema::create('shelf_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('run_id')->constrained('shelf_runs')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id')->index();
            $table->foreignId('unit_id')->constrained('shelf_units')->cascadeOnDelete();
            $table->boolean('is_completed')->default(false);
            $table->unsignedInteger('position_value')->nullable();
            $table->string('position_unit', 20)->nullable();
            $table->unsignedInteger('length_value')->nullable();

            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->unique(['run_id', 'unit_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shelf_logs');
        Schema::dropIfExists('shelf_runs');
        Schema::dropIfExists('shelf_user_titles');
    }
};
