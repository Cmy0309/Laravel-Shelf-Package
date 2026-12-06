<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The provider's own score of the record (0-10) and the votes behind it; refreshed on every import or sync.
        Schema::table('shelf_external_ids', function (Blueprint $table) {
            $table->decimal('rating', 4, 1)->nullable()->after('payload_hash');
            $table->unsignedInteger('rating_count')->nullable()->after('rating');
        });
    }

    public function down(): void
    {
        Schema::table('shelf_external_ids', function (Blueprint $table) {
            $table->dropColumn(['rating', 'rating_count']);
        });
    }
};
