<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PluginPlatform\Shelf\Enums\ShelfReleaseStatus;
use PluginPlatform\Shelf\Enums\ShelfUnitKind;

return new class extends Migration
{
    public function up(): void
    {
        // A season (or the single implicit season of a movie). released_up_to only grows.
        Schema::create('shelf_seasons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('title_id')->constrained('shelf_titles')->cascadeOnDelete();
            $table->unsignedSmallInteger('season_no')->default(1);
            $table->string('name')->nullable();
            $table->string('unit_kind', 30)->default(ShelfUnitKind::EPISODE->value);
            $table->unsignedInteger('unit_count')->nullable();
            $table->string('release_status', 20)->default(ShelfReleaseStatus::UPCOMING->value);
            $table->date('first_release_date')->nullable();
            $table->date('end_date')->nullable();
            $table->unsignedInteger('released_up_to')->default(0);
            $table->dateTime('released_up_to_at')->nullable();
            $table->string('released_up_to_source', 20)->nullable();
            $table->string('release_note', 500)->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->json('field_sources')->nullable();

            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->unique(['title_id', 'season_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shelf_seasons');
    }
};
