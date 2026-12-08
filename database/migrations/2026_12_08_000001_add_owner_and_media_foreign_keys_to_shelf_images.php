<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PluginPlatform\Shelf\Enums\ShelfTargetType;

/*
 * shelf_images is the plugin's file table: an uploaded or cached image is a Core Media (UploadFileServiceContract) and
 * its row links the media to the owning title or person, so images are listed and authorized per owner without
 * scanning medias. target_type / target_id stay the lookup key; title_id / person_id are the owner foreign keys.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shelf_images', function (Blueprint $table) {
            $table->unsignedBigInteger('title_id')->nullable()->index();
            $table->foreign('title_id')->references('id')->on('shelf_titles')->cascadeOnDelete();

            $table->unsignedBigInteger('person_id')->nullable()->index();
            $table->foreign('person_id')->references('id')->on('shelf_people')->cascadeOnDelete();

            // A media removed from the file storage leaves the row on its provider URL.
            $table->foreign('media_id')->references('id')->on('medias')->nullOnDelete();
        });

        DB::table('shelf_images')->where('target_type', ShelfTargetType::TITLE->value)->update(['title_id' => DB::raw('target_id')]);
        DB::table('shelf_images')->where('target_type', ShelfTargetType::PERSON->value)->update(['person_id' => DB::raw('target_id')]);
    }

    public function down(): void
    {
        Schema::table('shelf_images', function (Blueprint $table) {
            $table->dropForeign(['media_id']);
            $table->dropForeign(['person_id']);
            $table->dropForeign(['title_id']);
            $table->dropColumn(['title_id', 'person_id']);
        });
    }
};
