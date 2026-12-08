<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shelf_sync_runs', function (Blueprint $table) {
            $table->id();
            $table->string('trigger', 30);
            $table->string('provider', 30)->nullable();
            $table->unsignedBigInteger('title_id')->nullable()->index();
            $table->string('status', 20);
            $table->unsignedInteger('title_count')->default(0);
            $table->unsignedInteger('changed_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->text('message')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('finished_at')->nullable();

            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shelf_sync_runs');
    }
};
