<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PluginPlatform\Shelf\Enums\ShelfImageSource;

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
    }

    public function down(): void
    {
        Schema::dropIfExists('shelf_images');
    }
};
