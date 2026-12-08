<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PluginPlatform\Shelf\Enums\ShelfValueMapStatus;

return new class extends Migration
{
    public function up(): void
    {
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
    }

    public function down(): void
    {
        Schema::dropIfExists('shelf_value_maps');
    }
};
