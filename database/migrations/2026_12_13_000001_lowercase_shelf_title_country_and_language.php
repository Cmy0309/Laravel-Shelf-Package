<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * shelf_titles.country / language now hold values of the ReferenceData dictionaries reference_country (ISO 3166-1
 * alpha-2) and reference_language (ISO 639-1, plus yue), which are lower case. The former shelf_country values were
 * upper case ('CN'); the shelf_language values were already lower case, lowering them only makes sure.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('shelf_titles')->whereNotNull('country')->whereRaw('country <> LOWER(country)')->update(['country' => DB::raw('LOWER(country)')]);
        DB::table('shelf_titles')->whereNotNull('language')->whereRaw('language <> LOWER(language)')->update(['language' => DB::raw('LOWER(language)')]);
    }

    public function down(): void
    {
        // Back to the upper-case shelf_country codes; the language codes were lower case before as well.
        DB::table('shelf_titles')->whereNotNull('country')->whereRaw('country <> UPPER(country)')->update(['country' => DB::raw('UPPER(country)')]);
    }
};
