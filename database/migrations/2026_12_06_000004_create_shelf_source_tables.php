<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PluginPlatform\Shelf\Enums\ShelfImageSource;
use PluginPlatform\Shelf\Enums\ShelfReportStatus;
use PluginPlatform\Shelf\Enums\ShelfValueMapStatus;

return new class extends Migration
{
    public function up(): void
    {
        // Images of a title / season / unit / person. Display priority: uploaded > cached > provider.
        Schema::create('shelf_images', function (Blueprint $table) {
            $table->id();
            $table->string('target_type', 20);
            $table->unsignedBigInteger('target_id');
            $table->string('kind', 20);
            $table->string('source', 20)->default(ShelfImageSource::PROVIDER->value);
            $table->string('provider', 30)->nullable();
            $table->string('provider_path', 500)->nullable();
            $table->unsignedBigInteger('media_id')->nullable();
            $table->string('locale', 20)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();

            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->index(['target_type', 'target_id', 'kind']);
        });

        // Where a record came from on each provider; the provider is a registry name such as 'tmdb'.
        Schema::create('shelf_external_ids', function (Blueprint $table) {
            $table->id();
            $table->string('target_type', 20);
            $table->unsignedBigInteger('target_id');
            $table->string('provider', 30);
            $table->string('external_type', 30);
            $table->string('external_id', 100);
            $table->string('url', 500)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->dateTime('last_synced_at')->nullable();
            $table->string('sync_status', 20)->nullable();
            $table->string('sync_error', 1000)->nullable();
            $table->string('payload_hash', 64)->nullable();

            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->unique(['provider', 'external_type', 'external_id', 'target_type'], 'shelf_external_ids_unique');
            $table->index(['target_type', 'target_id']);
        });

        // Provider value (genre id, country code, ...) to a local dictionary value.
        Schema::create('shelf_value_maps', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 30);
            $table->string('kind', 20);
            $table->string('external_value', 100);
            $table->string('external_label')->nullable();
            $table->string('dictionary_value', 100)->nullable();
            $table->string('status', 20)->default(ShelfValueMapStatus::PENDING->value);
            $table->unsignedInteger('hit_count')->default(0);
            $table->dateTime('last_seen_at')->nullable();

            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->unique(['provider', 'kind', 'external_value']);
        });

        Schema::create('shelf_sync_runs', function (Blueprint $table) {
            $table->id();
            $table->string('trigger', 30);
            $table->string('provider', 30)->nullable();
            $table->unsignedBigInteger('title_id')->nullable()->index();
            $table->string('status', 20);
            $table->unsignedInteger('title_count')->default(0);
            $table->unsignedInteger('changed_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->text('message')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('finished_at')->nullable();

            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
        });

        // A user reports that more units of a season are out than the record says.
        Schema::create('shelf_release_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('season_id')->constrained('shelf_seasons')->cascadeOnDelete();
            $table->unsignedInteger('reported_up_to');
            $table->unsignedBigInteger('reported_by')->nullable();
            $table->string('status', 20)->default(ShelfReportStatus::PENDING->value)->index();
            $table->unsignedBigInteger('handled_by')->nullable();
            $table->dateTime('handled_at')->nullable();

            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shelf_release_reports');
        Schema::dropIfExists('shelf_sync_runs');
        Schema::dropIfExists('shelf_value_maps');
        Schema::dropIfExists('shelf_external_ids');
        Schema::dropIfExists('shelf_images');
    }
};
