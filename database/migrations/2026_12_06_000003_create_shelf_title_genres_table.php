<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shelf_title_genres', function (Blueprint $table) {
            $table->id();
            $table->foreignId('title_id')->constrained('shelf_titles')->cascadeOnDelete();
            $table->string('genre', 50);

            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->unique(['title_id', 'genre']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shelf_title_genres');
    }
};
