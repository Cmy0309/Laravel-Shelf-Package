<?php

namespace PluginPlatform\Shelf\Requests;

use PluginPlatform\Core\Request\BaseRequest;

class ToggleShelfUnitRequest extends BaseRequest
{
    public function baseRules(): array
    {
        return [
            'run_id' => ['required', 'integer', 'exists:shelf_runs,id'],
            'unit_id' => ['required', 'integer', 'exists:shelf_units,id'],
            'is_completed' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'run_id.required' => __('shelf::validation.toggle_shelf_unit.run_id.required'),
            'run_id.integer' => __('shelf::validation.toggle_shelf_unit.run_id.integer'),
            'run_id.exists' => __('shelf::validation.toggle_shelf_unit.run_id.exists'),
            'unit_id.required' => __('shelf::validation.toggle_shelf_unit.unit_id.required'),
            'unit_id.integer' => __('shelf::validation.toggle_shelf_unit.unit_id.integer'),
            'unit_id.exists' => __('shelf::validation.toggle_shelf_unit.unit_id.exists'),
            'is_completed.required' => __('shelf::validation.toggle_shelf_unit.is_completed.required'),
            'is_completed.boolean' => __('shelf::validation.toggle_shelf_unit.is_completed.boolean'),
        ];
    }
}
