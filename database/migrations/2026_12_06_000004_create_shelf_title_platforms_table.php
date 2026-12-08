<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shelf_title_platforms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('title_id')->constrained('shelf_titles')->cascadeOnDelete();
            $table->string('platform', 50);
            $table->string('url', 500)->nullable();
            $table->string('region', 10)->nullable();
            $table->boolean('is_available')->default(true);

            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shelf_title_platforms');
    }
};
