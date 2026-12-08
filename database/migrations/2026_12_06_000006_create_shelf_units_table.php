<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PluginPlatform\Shelf\Enums\ShelfUnitVariant;

return new class extends Migration
{
    public function up(): void
    {
        // An episode / issue / chapter. sort orders the grid; counts_toward_progress excludes specials from progress.
        Schema::create('shelf_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('title_id')->constrained('shelf_titles')->cascadeOnDelete();
            $table->foreignId('season_id')->constrained('shelf_seasons')->cascadeOnDelete();
            $table->unsignedInteger('unit_no')->nullable();
            $table->string('label', 50)->nullable();
            $table->unsignedInteger('sort');
            $table->string('name')->nullable();
            $table->string('variant', 30)->default(ShelfUnitVariant::REGULAR->value);
            $table->boolean('counts_toward_progress')->default(true);
            $table->dateTime('release_at')->nullable()->index();
            $table->string('release_source', 20)->nullable();
            $table->unsignedInteger('length_value')->nullable();
            $table->string('length_unit', 20)->nullable();
            $table->json('field_sources')->nullable();

            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->unique(['season_id', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shelf_units');
    }
};
