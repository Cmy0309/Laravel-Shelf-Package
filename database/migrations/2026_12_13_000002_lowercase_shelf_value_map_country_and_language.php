<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * A country or language value map now points at a reference_country / reference_language value (lower case); the
 * former shelf_country values were upper case ('KR'). external_value stays the provider's own value.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('shelf_value_maps')
            ->whereIn('kind', ['country', 'language'])
            ->whereNotNull('dictionary_value')
            ->whereRaw('dictionary_value <> LOWER(dictionary_value)')
            ->update(['dictionary_value' => DB::raw('LOWER(dictionary_value)')]);
    }

    public function down(): void
    {
        // Back to the upper-case shelf_country codes; the language codes were lower case before as well.
        DB::table('shelf_value_maps')
            ->where('kind', 'country')
            ->whereNotNull('dictionary_value')
            ->whereRaw('dictionary_value <> UPPER(dictionary_value)')
            ->update(['dictionary_value' => DB::raw('UPPER(dictionary_value)')]);
    }
};
