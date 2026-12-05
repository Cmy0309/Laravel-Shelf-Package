<?php

namespace PluginPlatform\Shelf\Requests;

use Illuminate\Validation\Rule;
use PluginPlatform\Core\Mechanisms\Dictionary\Rules\ValidDictionaryValue;
use PluginPlatform\Core\Request\BaseRequest;
use PluginPlatform\Shelf\Enums\ShelfCategory;
use PluginPlatform\Shelf\Enums\ShelfMeasureUnit;
use PluginPlatform\Shelf\Enums\ShelfReleaseStatus;

class CreateShelfTitleRequest extends BaseRequest
{
    public function baseRules(): array
    {
        return [
            'category' => ['required', Rule::enum(ShelfCategory::class)],
            'type' => ['required', 'string', 'max:50', new ValidDictionaryValue('shelf_title_type', ['category'])],
            'name' => ['required', 'string', 'max:255'],
            'original_name' => ['nullable', 'string', 'max:255'],
            'release_status' => ['required', Rule::enum(ShelfReleaseStatus::class)],
            'country' => ['nullable', 'string', 'max:10', new ValidDictionaryValue('shelf_country')],
            'language' => ['nullable', 'string', 'max:10', new ValidDictionaryValue('shelf_language')],
            'year' => ['nullable', 'integer', 'min:1870', 'max:2100'],
            'first_release_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'total_seasons' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'total_units' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'length_value' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'length_unit' => ['nullable', Rule::enum(ShelfMeasureUnit::class)],
            'summary' => ['nullable', 'string', 'max:10000'],
            'genres' => ['nullable', 'array'],
            'genres.*' => ['string', 'max:50', new ValidDictionaryValue('shelf_genre')],
            'platforms' => ['nullable', 'array'],
            'platforms.*.platform' => ['required', 'string', 'max:50', new ValidDictionaryValue('shelf_platform')],
            'platforms.*.url' => ['nullable', 'url', 'max:500'],
            'platforms.*.region' => ['nullable', 'string', 'max:10'],
            'names' => ['nullable', 'array'],
            'names.*.name' => ['required', 'string', 'max:255'],
            'names.*.locale' => ['nullable', 'string', 'max:20'],
            'seasons' => ['nullable', 'array', 'max:200'],
            'seasons.*.season_no' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'seasons.*.name' => ['nullable', 'string', 'max:255'],
            'seasons.*.unit_count' => ['nullable', 'integer', 'min:0', 'max:5000'],
            'seasons.*.unit_kind' => ['nullable', 'string', 'max:30'],
            'seasons.*.release_status' => ['nullable', Rule::enum(ShelfReleaseStatus::class)],
            'seasons.*.released_up_to' => ['nullable', 'integer', 'min:0', 'max:5000'],
            'seasons.*.first_release_date' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'category.required' => __('shelf::validation.create_shelf_title.category.required'),
            'category.enum' => __('shelf::validation.create_shelf_title.category.enum'),
            'type.required' => __('shelf::validation.create_shelf_title.type.required'),
            'type.string' => __('shelf::validation.create_shelf_title.type.string'),
            'type.max' => __('shelf::validation.create_shelf_title.type.max', ['max' => 50]),
            'name.required' => __('shelf::validation.create_shelf_title.name.required'),
            'name.string' => __('shelf::validation.create_shelf_title.name.string'),
            'name.max' => __('shelf::validation.create_shelf_title.name.max', ['max' => 255]),
            'original_name.string' => __('shelf::validation.create_shelf_title.original_name.string'),
            'original_name.max' => __('shelf::validation.create_shelf_title.original_name.max', ['max' => 255]),
            'release_status.required' => __('shelf::validation.create_shelf_title.release_status.required'),
            'release_status.enum' => __('shelf::validation.create_shelf_title.release_status.enum'),
            'country.string' => __('shelf::validation.create_shelf_title.country.string'),
            'country.max' => __('shelf::validation.create_shelf_title.country.max', ['max' => 10]),
            'language.string' => __('shelf::validation.create_shelf_title.language.string'),
            'language.max' => __('shelf::validation.create_shelf_title.language.max', ['max' => 10]),
            'year.integer' => __('shelf::validation.create_shelf_title.year.integer'),
            'year.min' => __('shelf::validation.create_shelf_title.year.min', ['min' => 1870]),
            'year.max' => __('shelf::validation.create_shelf_title.year.max', ['max' => 2100]),
            'first_release_date.date' => __('shelf::validation.create_shelf_title.first_release_date.date'),
            'end_date.date' => __('shelf::validation.create_shelf_title.end_date.date'),
            'total_seasons.integer' => __('shelf::validation.create_shelf_title.total_seasons.integer'),
            'total_seasons.min' => __('shelf::validation.create_shelf_title.total_seasons.min', ['min' => 0]),
            'total_seasons.max' => __('shelf::validation.create_shelf_title.total_seasons.max', ['max' => 1000]),
            'total_units.integer' => __('shelf::validation.create_shelf_title.total_units.integer'),
            'total_units.min' => __('shelf::validation.create_shelf_title.total_units.min', ['min' => 0]),
            'total_units.max' => __('shelf::validation.create_shelf_title.total_units.max', ['max' => 100000]),
            'length_value.integer' => __('shelf::validation.create_shelf_title.length_value.integer'),
            'length_value.min' => __('shelf::validation.create_shelf_title.length_value.min', ['min' => 0]),
            'length_value.max' => __('shelf::validation.create_shelf_title.length_value.max', ['max' => 1000000]),
            'length_unit.enum' => __('shelf::validation.create_shelf_title.length_unit.enum'),
            'summary.string' => __('shelf::validation.create_shelf_title.summary.string'),
            'summary.max' => __('shelf::validation.create_shelf_title.summary.max', ['max' => 10000]),
            'genres.array' => __('shelf::validation.create_shelf_title.genres.array'),
            'genres.*.string' => __('shelf::validation.create_shelf_title.genres.string'),
            'genres.*.max' => __('shelf::validation.create_shelf_title.genres.max', ['max' => 50]),
            'platforms.array' => __('shelf::validation.create_shelf_title.platforms.array'),
            'platforms.*.platform.required' => __('shelf::validation.create_shelf_title.platforms_platform.required'),
            'platforms.*.platform.string' => __('shelf::validation.create_shelf_title.platforms_platform.string'),
            'platforms.*.platform.max' => __('shelf::validation.create_shelf_title.platforms_platform.max', ['max' => 50]),
            'platforms.*.url.url' => __('shelf::validation.create_shelf_title.platforms_url.url'),
            'platforms.*.url.max' => __('shelf::validation.create_shelf_title.platforms_url.max', ['max' => 500]),
            'platforms.*.region.string' => __('shelf::validation.create_shelf_title.platforms_region.string'),
            'platforms.*.region.max' => __('shelf::validation.create_shelf_title.platforms_region.max', ['max' => 10]),
            'names.array' => __('shelf::validation.create_shelf_title.names.array'),
            'names.*.name.required' => __('shelf::validation.create_shelf_title.names_name.required'),
            'names.*.name.string' => __('shelf::validation.create_shelf_title.names_name.string'),
            'names.*.name.max' => __('shelf::validation.create_shelf_title.names_name.max', ['max' => 255]),
            'names.*.locale.string' => __('shelf::validation.create_shelf_title.names_locale.string'),
            'names.*.locale.max' => __('shelf::validation.create_shelf_title.names_locale.max', ['max' => 20]),
            'seasons.array' => __('shelf::validation.create_shelf_title.seasons.array'),
            'seasons.max' => __('shelf::validation.create_shelf_title.seasons.max', ['max' => 200]),
            'seasons.*.season_no.integer' => __('shelf::validation.create_shelf_title.seasons_season_no.integer'),
            'seasons.*.season_no.min' => __('shelf::validation.create_shelf_title.seasons_season_no.min', ['min' => 0]),
            'seasons.*.season_no.max' => __('shelf::validation.create_shelf_title.seasons_season_no.max', ['max' => 1000]),
            'seasons.*.name.string' => __('shelf::validation.create_shelf_title.seasons_name.string'),
            'seasons.*.name.max' => __('shelf::validation.create_shelf_title.seasons_name.max', ['max' => 255]),
            'seasons.*.unit_count.integer' => __('shelf::validation.create_shelf_title.seasons_unit_count.integer'),
            'seasons.*.unit_count.min' => __('shelf::validation.create_shelf_title.seasons_unit_count.min', ['min' => 0]),
            'seasons.*.unit_count.max' => __('shelf::validation.create_shelf_title.seasons_unit_count.max', ['max' => 5000]),
            'seasons.*.unit_kind.string' => __('shelf::validation.create_shelf_title.seasons_unit_kind.string'),
            'seasons.*.unit_kind.max' => __('shelf::validation.create_shelf_title.seasons_unit_kind.max', ['max' => 30]),
            'seasons.*.release_status.enum' => __('shelf::validation.create_shelf_title.seasons_release_status.enum'),
            'seasons.*.released_up_to.integer' => __('shelf::validation.create_shelf_title.seasons_released_up_to.integer'),
            'seasons.*.released_up_to.min' => __('shelf::validation.create_shelf_title.seasons_released_up_to.min', ['min' => 0]),
            'seasons.*.released_up_to.max' => __('shelf::validation.create_shelf_title.seasons_released_up_to.max', ['max' => 5000]),
            'seasons.*.first_release_date.date' => __('shelf::validation.create_shelf_title.seasons_first_release_date.date'),
        ];
    }
}
