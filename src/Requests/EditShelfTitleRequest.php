<?php

namespace PluginPlatform\Shelf\Requests;

use Illuminate\Validation\Rule;
use PluginPlatform\Core\Mechanisms\Dictionary\Rules\ValidDictionaryValue;
use PluginPlatform\Core\Request\BaseRequest;
use PluginPlatform\Shelf\Enums\ShelfCategory;
use PluginPlatform\Shelf\Enums\ShelfMeasureUnit;
use PluginPlatform\Shelf\Enums\ShelfReleaseStatus;
use PluginPlatform\Shelf\Models\ShelfTitle;

class EditShelfTitleRequest extends BaseRequest
{
    private ?ShelfTitle $currentShelfTitle = null;

    private bool $currentShelfTitleResolved = false;

    public function baseRules(): array
    {
        return [
            'id' => ['required', 'integer', 'exists:shelf_titles,id'],
            'category' => ['required', Rule::enum(ShelfCategory::class)],
            'type' => ['required', 'string', 'max:50', new ValidDictionaryValue('shelf_title_type', ['category'], true, fn () => $this->currentShelfTitle()?->type)],
            'name' => ['required', 'string', 'max:255'],
            'original_name' => ['nullable', 'string', 'max:255'],
            'release_status' => ['required', Rule::enum(ShelfReleaseStatus::class)],
            'country' => ['nullable', 'string', 'max:10', new ValidDictionaryValue('reference_country', [], true, fn () => $this->currentShelfTitle()?->country)],
            'language' => ['nullable', 'string', 'max:10', new ValidDictionaryValue('reference_language', [], true, fn () => $this->currentShelfTitle()?->language)],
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
            'unlock_fields' => ['nullable', 'array'],
            'unlock_fields.*' => ['string', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'id.required' => __('shelf::validation.edit_shelf_title.id.required'),
            'id.integer' => __('shelf::validation.edit_shelf_title.id.integer'),
            'id.exists' => __('shelf::validation.edit_shelf_title.id.exists'),
            'category.required' => __('shelf::validation.edit_shelf_title.category.required'),
            'category.enum' => __('shelf::validation.edit_shelf_title.category.enum'),
            'type.required' => __('shelf::validation.edit_shelf_title.type.required'),
            'type.string' => __('shelf::validation.edit_shelf_title.type.string'),
            'type.max' => __('shelf::validation.edit_shelf_title.type.max', ['max' => 50]),
            'name.required' => __('shelf::validation.edit_shelf_title.name.required'),
            'name.string' => __('shelf::validation.edit_shelf_title.name.string'),
            'name.max' => __('shelf::validation.edit_shelf_title.name.max', ['max' => 255]),
            'original_name.string' => __('shelf::validation.edit_shelf_title.original_name.string'),
            'original_name.max' => __('shelf::validation.edit_shelf_title.original_name.max', ['max' => 255]),
            'release_status.required' => __('shelf::validation.edit_shelf_title.release_status.required'),
            'release_status.enum' => __('shelf::validation.edit_shelf_title.release_status.enum'),
            'country.string' => __('shelf::validation.edit_shelf_title.country.string'),
            'country.max' => __('shelf::validation.edit_shelf_title.country.max', ['max' => 10]),
            'language.string' => __('shelf::validation.edit_shelf_title.language.string'),
            'language.max' => __('shelf::validation.edit_shelf_title.language.max', ['max' => 10]),
            'year.integer' => __('shelf::validation.edit_shelf_title.year.integer'),
            'year.min' => __('shelf::validation.edit_shelf_title.year.min', ['min' => 1870]),
            'year.max' => __('shelf::validation.edit_shelf_title.year.max', ['max' => 2100]),
            'first_release_date.date' => __('shelf::validation.edit_shelf_title.first_release_date.date'),
            'end_date.date' => __('shelf::validation.edit_shelf_title.end_date.date'),
            'total_seasons.integer' => __('shelf::validation.edit_shelf_title.total_seasons.integer'),
            'total_seasons.min' => __('shelf::validation.edit_shelf_title.total_seasons.min', ['min' => 0]),
            'total_seasons.max' => __('shelf::validation.edit_shelf_title.total_seasons.max', ['max' => 1000]),
            'total_units.integer' => __('shelf::validation.edit_shelf_title.total_units.integer'),
            'total_units.min' => __('shelf::validation.edit_shelf_title.total_units.min', ['min' => 0]),
            'total_units.max' => __('shelf::validation.edit_shelf_title.total_units.max', ['max' => 100000]),
            'length_value.integer' => __('shelf::validation.edit_shelf_title.length_value.integer'),
            'length_value.min' => __('shelf::validation.edit_shelf_title.length_value.min', ['min' => 0]),
            'length_value.max' => __('shelf::validation.edit_shelf_title.length_value.max', ['max' => 1000000]),
            'length_unit.enum' => __('shelf::validation.edit_shelf_title.length_unit.enum'),
            'summary.string' => __('shelf::validation.edit_shelf_title.summary.string'),
            'summary.max' => __('shelf::validation.edit_shelf_title.summary.max', ['max' => 10000]),
            'genres.array' => __('shelf::validation.edit_shelf_title.genres.array'),
            'genres.*.string' => __('shelf::validation.edit_shelf_title.genres.string'),
            'genres.*.max' => __('shelf::validation.edit_shelf_title.genres.max', ['max' => 50]),
            'platforms.array' => __('shelf::validation.edit_shelf_title.platforms.array'),
            'platforms.*.platform.required' => __('shelf::validation.edit_shelf_title.platforms_platform.required'),
            'platforms.*.platform.string' => __('shelf::validation.edit_shelf_title.platforms_platform.string'),
            'platforms.*.platform.max' => __('shelf::validation.edit_shelf_title.platforms_platform.max', ['max' => 50]),
            'platforms.*.url.url' => __('shelf::validation.edit_shelf_title.platforms_url.url'),
            'platforms.*.url.max' => __('shelf::validation.edit_shelf_title.platforms_url.max', ['max' => 500]),
            'platforms.*.region.string' => __('shelf::validation.edit_shelf_title.platforms_region.string'),
            'platforms.*.region.max' => __('shelf::validation.edit_shelf_title.platforms_region.max', ['max' => 10]),
            'names.array' => __('shelf::validation.edit_shelf_title.names.array'),
            'names.*.name.required' => __('shelf::validation.edit_shelf_title.names_name.required'),
            'names.*.name.string' => __('shelf::validation.edit_shelf_title.names_name.string'),
            'names.*.name.max' => __('shelf::validation.edit_shelf_title.names_name.max', ['max' => 255]),
            'names.*.locale.string' => __('shelf::validation.edit_shelf_title.names_locale.string'),
            'names.*.locale.max' => __('shelf::validation.edit_shelf_title.names_locale.max', ['max' => 20]),
            'unlock_fields.array' => __('shelf::validation.edit_shelf_title.unlock_fields.array'),
            'unlock_fields.*.string' => __('shelf::validation.edit_shelf_title.unlock_fields.string'),
            'unlock_fields.*.max' => __('shelf::validation.edit_shelf_title.unlock_fields.max', ['max' => 50]),
        ];
    }

    /** The title being edited (one query); its current type, country and language stay valid even when that item is now inactive. */
    private function currentShelfTitle(): ?ShelfTitle
    {
        if (!$this->currentShelfTitleResolved) {
            $this->currentShelfTitle = ShelfTitle::query()->find($this->input('id'));
            $this->currentShelfTitleResolved = true;
        }

        return $this->currentShelfTitle;
    }
}
