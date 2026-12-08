<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PluginPlatform\Shelf\Enums\ShelfReportStatus;

return new class extends Migration
{
    public function up(): void
    {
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
    }
};
