<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shelf_people', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('original_name')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('known_for_role', 30)->nullable();
            $table->json('field_sources')->nullable();
            $table->softDeletes();

            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->index('name');
        });

        Schema::create('shelf_credits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('title_id')->constrained('shelf_titles')->cascadeOnDelete();
            $table->foreignId('season_id')->nullable()->constrained('shelf_seasons')->cascadeOnDelete();
            $table->foreignId('person_id')->constrained('shelf_people')->cascadeOnDelete();
            $table->string('role', 30);
            $table->string('character_name')->nullable();
            $table->unsignedInteger('sort')->default(0);

            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shelf_credits');
        Schema::dropIfExists('shelf_people');
    }
};
