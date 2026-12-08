<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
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
    }

    public function down(): void
    {
        Schema::dropIfExists('shelf_external_ids');
    }
};
