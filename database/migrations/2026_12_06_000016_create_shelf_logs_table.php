<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A unit in a run, in any order; position records where the user stopped inside the unit.
        Schema::create('shelf_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('run_id')->constrained('shelf_runs')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id')->index();
            $table->foreignId('unit_id')->constrained('shelf_units')->cascadeOnDelete();
            $table->boolean('is_completed')->default(false);
            $table->unsignedInteger('position_value')->nullable();
            $table->string('position_unit', 20)->nullable();
            $table->unsignedInteger('length_value')->nullable();

            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->unique(['run_id', 'unit_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shelf_logs');
    }
};
