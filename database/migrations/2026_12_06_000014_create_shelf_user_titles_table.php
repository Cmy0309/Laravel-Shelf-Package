<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PluginPlatform\Shelf\Enums\ShelfUserTitleStatus;

return new class extends Migration
{
    public function up(): void
    {
        // A user's relation to a title: status, rating, favourite and the run in progress.
        Schema::create('shelf_user_titles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->foreignId('title_id')->constrained('shelf_titles')->cascadeOnDelete();
            $table->string('status', 20)->default(ShelfUserTitleStatus::INTERESTED->value)->index();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->boolean('is_favorite')->default(false);
            $table->text('note')->nullable();
            $table->unsignedBigInteger('current_run_id')->nullable();

            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->unique(['user_id', 'title_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shelf_user_titles');
    }
};
