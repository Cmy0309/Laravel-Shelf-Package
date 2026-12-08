<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PluginPlatform\Shelf\Enums\ShelfRunStatus;

return new class extends Migration
{
    public function up(): void
    {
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
    }

    public function down(): void
    {
        Schema::dropIfExists('shelf_runs');
    }
};
