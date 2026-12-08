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
    }

    public function down(): void
    {
        Schema::dropIfExists('shelf_people');
    }
};
