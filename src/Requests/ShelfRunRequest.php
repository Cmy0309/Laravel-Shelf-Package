<?php

namespace PluginPlatform\Shelf\Requests;

use PluginPlatform\Core\Request\BaseRequest;

class ShelfRunRequest extends BaseRequest
{
    public function baseRules(): array
    {
        return [
            'run_id' => ['required', 'integer', 'exists:shelf_runs,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'run_id.required' => __('shelf::validation.shelf_run.run_id.required'),
            'run_id.integer' => __('shelf::validation.shelf_run.run_id.integer'),
            'run_id.exists' => __('shelf::validation.shelf_run.run_id.exists'),
        ];
    }
}
