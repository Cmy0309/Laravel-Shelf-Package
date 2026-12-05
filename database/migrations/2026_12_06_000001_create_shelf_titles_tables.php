<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PluginPlatform\Shelf\Enums\ShelfCategory;
use PluginPlatform\Shelf\Enums\ShelfReleaseStatus;

return new class extends Migration
{
    public function up(): void
    {
        // A work of any category (video now; reading/audio later). type is the shelf_title_type dictionary.
        Schema::create('shelf_titles', function (Blueprint $table) {
            $table->id();
            $table->string('category', 20)->default(ShelfCategory::VIDEO->value)->index();
            $table->string('type', 50)->index();
            $table->string('name');
            $table->string('original_name')->nullable();
            $table->string('release_status', 20)->default(ShelfReleaseStatus::UPCOMING->value)->index();
            $table->string('country', 10)->nullable();
            $table->string('language', 10)->nullable();
            $table->unsignedSmallInteger('year')->nullable()->index();
            $table->date('first_release_date')->nullable();
            $table->date('end_date')->nullable();
            $table->unsignedSmallInteger('total_seasons')->nullable();
            $table->unsignedInteger('total_units')->nullable();
            // Length of one unit (movie runtime, typical episode length, pages of a book).
            $table->unsignedInteger('length_value')->nullable();
            $table->string('length_unit', 20)->nullable();
            $table->text('summary')->nullable();
            $table->decimal('popularity', 12, 3)->nullable();
            $table->string('primary_provider', 30)->nullable();
            // Per field: {"name": {"source": "provider|manual", "provider": "tmdb"}}; manual means locked.
            $table->json('field_sources')->nullable();
            $table->json('extra')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->softDeletes();

            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
        });

        Schema::create('shelf_title_names', function (Blueprint $table) {
            $table->id();
            $table->foreignId('title_id')->constrained('shelf_titles')->cascadeOnDelete();
            $table->string('name');
            $table->string('locale', 20)->nullable();
            $table->boolean('is_primary')->default(false);

            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->index('name');
        });

        Schema::create('shelf_title_genres', function (Blueprint $table) {
            $table->id();
            $table->foreignId('title_id')->constrained('shelf_titles')->cascadeOnDelete();
            $table->string('genre', 50);

            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->unique(['title_id', 'genre']);
        });

        Schema::create('shelf_title_platforms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('title_id')->constrained('shelf_titles')->cascadeOnDelete();
            $table->string('platform', 50);
            $table->string('url', 500)->nullable();
            $table->string('region', 10)->nullable();
            $table->boolean('is_available')->default(true);

            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shelf_title_platforms');
        Schema::dropIfExists('shelf_title_genres');
        Schema::dropIfExists('shelf_title_names');
        Schema::dropIfExists('shelf_titles');
    }
};
