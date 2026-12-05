<?php

namespace PluginPlatform\Shelf\Requests;

use Illuminate\Validation\Rule;
use PluginPlatform\Core\Mechanisms\Dictionary\Rules\ValidDictionaryValue;
use PluginPlatform\Core\Request\BaseRequest;
use PluginPlatform\Shelf\Enums\ShelfMeasureUnit;
use PluginPlatform\Shelf\Enums\ShelfReleaseStatus;

class SaveShelfSeasonRequest extends BaseRequest
{
    public function baseRules(): array
    {
        return [
            'title_id' => ['required', 'integer', 'exists:shelf_titles,id'],
            'id' => ['nullable', 'integer', 'exists:shelf_seasons,id'],
            'season_no' => ['required', 'integer', 'min:0', 'max:1000'],
            'name' => ['nullable', 'string', 'max:255'],
            'unit_kind' => ['nullable', 'string', 'max:30'],
            'unit_count' => ['nullable', 'integer', 'min:0', 'max:5000'],
            'release_status' => ['nullable', Rule::enum(ShelfReleaseStatus::class)],
            'first_release_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'released_up_to' => ['nullable', 'integer', 'min:0', 'max:5000'],
            'release_note' => ['nullable', 'string', 'max:500'],
            'units' => ['nullable', 'array', 'max:5000'],
            'units.*.id' => ['nullable', 'integer', 'exists:shelf_units,id'],
            'units.*.unit_no' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'units.*.label' => ['nullable', 'string', 'max:50'],
            'units.*.name' => ['nullable', 'string', 'max:255'],
            'units.*.variant' => ['nullable', 'string', 'max:30', new ValidDictionaryValue('shelf_unit_variant')],
            'units.*.counts_toward_progress' => ['nullable', 'boolean'],
            'units.*.release_at' => ['nullable', 'date'],
            'units.*.length_value' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'units.*.length_unit' => ['nullable', Rule::enum(ShelfMeasureUnit::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'title_id.required' => __('shelf::validation.save_shelf_season.title_id.required'),
            'title_id.integer' => __('shelf::validation.save_shelf_season.title_id.integer'),
            'title_id.exists' => __('shelf::validation.save_shelf_season.title_id.exists'),
            'id.integer' => __('shelf::validation.save_shelf_season.id.integer'),
            'id.exists' => __('shelf::validation.save_shelf_season.id.exists'),
            'season_no.required' => __('shelf::validation.save_shelf_season.season_no.required'),
            'season_no.integer' => __('shelf::validation.save_shelf_season.season_no.integer'),
            'season_no.min' => __('shelf::validation.save_shelf_season.season_no.min', ['min' => 0]),
            'season_no.max' => __('shelf::validation.save_shelf_season.season_no.max', ['max' => 1000]),
            'name.string' => __('shelf::validation.save_shelf_season.name.string'),
            'name.max' => __('shelf::validation.save_shelf_season.name.max', ['max' => 255]),
            'unit_kind.string' => __('shelf::validation.save_shelf_season.unit_kind.string'),
            'unit_kind.max' => __('shelf::validation.save_shelf_season.unit_kind.max', ['max' => 30]),
            'unit_count.integer' => __('shelf::validation.save_shelf_season.unit_count.integer'),
            'unit_count.min' => __('shelf::validation.save_shelf_season.unit_count.min', ['min' => 0]),
            'unit_count.max' => __('shelf::validation.save_shelf_season.unit_count.max', ['max' => 5000]),
            'release_status.enum' => __('shelf::validation.save_shelf_season.release_status.enum'),
            'first_release_date.date' => __('shelf::validation.save_shelf_season.first_release_date.date'),
            'end_date.date' => __('shelf::validation.save_shelf_season.end_date.date'),
            'released_up_to.integer' => __('shelf::validation.save_shelf_season.released_up_to.integer'),
            'released_up_to.min' => __('shelf::validation.save_shelf_season.released_up_to.min', ['min' => 0]),
            'released_up_to.max' => __('shelf::validation.save_shelf_season.released_up_to.max', ['max' => 5000]),
            'release_note.string' => __('shelf::validation.save_shelf_season.release_note.string'),
            'release_note.max' => __('shelf::validation.save_shelf_season.release_note.max', ['max' => 500]),
            'units.array' => __('shelf::validation.save_shelf_season.units.array'),
            'units.max' => __('shelf::validation.save_shelf_season.units.max', ['max' => 5000]),
            'units.*.id.integer' => __('shelf::validation.save_shelf_season.units_id.integer'),
            'units.*.id.exists' => __('shelf::validation.save_shelf_season.units_id.exists'),
            'units.*.unit_no.integer' => __('shelf::validation.save_shelf_season.units_unit_no.integer'),
            'units.*.unit_no.min' => __('shelf::validation.save_shelf_season.units_unit_no.min', ['min' => 0]),
            'units.*.unit_no.max' => __('shelf::validation.save_shelf_season.units_unit_no.max', ['max' => 100000]),
            'units.*.label.string' => __('shelf::validation.save_shelf_season.units_label.string'),
            'units.*.label.max' => __('shelf::validation.save_shelf_season.units_label.max', ['max' => 50]),
            'units.*.name.string' => __('shelf::validation.save_shelf_season.units_name.string'),
            'units.*.name.max' => __('shelf::validation.save_shelf_season.units_name.max', ['max' => 255]),
            'units.*.variant.string' => __('shelf::validation.save_shelf_season.units_variant.string'),
            'units.*.variant.max' => __('shelf::validation.save_shelf_season.units_variant.max', ['max' => 30]),
            'units.*.counts_toward_progress.boolean' => __('shelf::validation.save_shelf_season.units_counts_toward_progress.boolean'),
            'units.*.release_at.date' => __('shelf::validation.save_shelf_season.units_release_at.date'),
            'units.*.length_value.integer' => __('shelf::validation.save_shelf_season.units_length_value.integer'),
            'units.*.length_value.min' => __('shelf::validation.save_shelf_season.units_length_value.min', ['min' => 0]),
            'units.*.length_value.max' => __('shelf::validation.save_shelf_season.units_length_value.max', ['max' => 1000000]),
            'units.*.length_unit.enum' => __('shelf::validation.save_shelf_season.units_length_unit.enum'),
        ];
    }
}
