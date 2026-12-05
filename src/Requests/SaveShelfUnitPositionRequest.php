<?php

namespace PluginPlatform\Shelf\Requests;

use Illuminate\Validation\Rule;
use PluginPlatform\Core\Request\BaseRequest;
use PluginPlatform\Shelf\Enums\ShelfMeasureUnit;

class SaveShelfUnitPositionRequest extends BaseRequest
{
    public function baseRules(): array
    {
        return [
            'run_id' => ['required', 'integer', 'exists:shelf_runs,id'],
            'unit_id' => ['required', 'integer', 'exists:shelf_units,id'],
            'position_value' => ['required', 'integer', 'min:0', 'max:10000000'],
            'position_unit' => ['nullable', Rule::enum(ShelfMeasureUnit::class)],
            'length_value' => ['nullable', 'integer', 'min:1', 'max:10000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'run_id.required' => __('shelf::validation.save_shelf_unit_position.run_id.required'),
            'run_id.integer' => __('shelf::validation.save_shelf_unit_position.run_id.integer'),
            'run_id.exists' => __('shelf::validation.save_shelf_unit_position.run_id.exists'),
            'unit_id.required' => __('shelf::validation.save_shelf_unit_position.unit_id.required'),
            'unit_id.integer' => __('shelf::validation.save_shelf_unit_position.unit_id.integer'),
            'unit_id.exists' => __('shelf::validation.save_shelf_unit_position.unit_id.exists'),
            'position_value.required' => __('shelf::validation.save_shelf_unit_position.position_value.required'),
            'position_value.integer' => __('shelf::validation.save_shelf_unit_position.position_value.integer'),
            'position_value.min' => __('shelf::validation.save_shelf_unit_position.position_value.min', ['min' => 0]),
            'position_value.max' => __('shelf::validation.save_shelf_unit_position.position_value.max', ['max' => 10000000]),
            'position_unit.enum' => __('shelf::validation.save_shelf_unit_position.position_unit.enum'),
            'length_value.integer' => __('shelf::validation.save_shelf_unit_position.length_value.integer'),
            'length_value.min' => __('shelf::validation.save_shelf_unit_position.length_value.min', ['min' => 1]),
            'length_value.max' => __('shelf::validation.save_shelf_unit_position.length_value.max', ['max' => 10000000]),
        ];
    }
}
