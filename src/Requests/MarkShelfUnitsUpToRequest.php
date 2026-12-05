<?php

namespace PluginPlatform\Shelf\Requests;

use PluginPlatform\Core\Request\BaseRequest;

class MarkShelfUnitsUpToRequest extends BaseRequest
{
    public function baseRules(): array
    {
        return [
            'run_id' => ['required', 'integer', 'exists:shelf_runs,id'],
            'unit_id' => ['required', 'integer', 'exists:shelf_units,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'run_id.required' => __('shelf::validation.mark_shelf_units_up_to.run_id.required'),
            'run_id.integer' => __('shelf::validation.mark_shelf_units_up_to.run_id.integer'),
            'run_id.exists' => __('shelf::validation.mark_shelf_units_up_to.run_id.exists'),
            'unit_id.required' => __('shelf::validation.mark_shelf_units_up_to.unit_id.required'),
            'unit_id.integer' => __('shelf::validation.mark_shelf_units_up_to.unit_id.integer'),
            'unit_id.exists' => __('shelf::validation.mark_shelf_units_up_to.unit_id.exists'),
        ];
    }
}
