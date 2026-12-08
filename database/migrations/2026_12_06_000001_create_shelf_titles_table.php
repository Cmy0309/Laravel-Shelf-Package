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
    }

    public function down(): void
    {
        Schema::dropIfExists('shelf_titles');
    }
};
