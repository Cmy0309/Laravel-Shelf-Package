<?php

namespace PluginPlatform\Shelf\Requests;

use Illuminate\Validation\Rule;
use PluginPlatform\Core\Mechanisms\Dictionary\Rules\ValidDictionaryValue;
use PluginPlatform\Core\Request\BaseRequest;
use PluginPlatform\Shelf\Enums\ShelfRunStatus;

class UpdateShelfRunRequest extends BaseRequest
{
    public function baseRules(): array
    {
        return [
            'run_id' => ['required', 'integer', 'exists:shelf_runs,id'],
            'status' => ['nullable', Rule::enum(ShelfRunStatus::class)],
            'platform' => ['nullable', 'string', 'max:50', new ValidDictionaryValue('shelf_platform')],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'run_id.required' => __('shelf::validation.update_shelf_run.run_id.required'),
            'run_id.integer' => __('shelf::validation.update_shelf_run.run_id.integer'),
            'run_id.exists' => __('shelf::validation.update_shelf_run.run_id.exists'),
            'status.enum' => __('shelf::validation.update_shelf_run.status.enum'),
            'platform.string' => __('shelf::validation.update_shelf_run.platform.string'),
            'platform.max' => __('shelf::validation.update_shelf_run.platform.max', ['max' => 50]),
            'note.string' => __('shelf::validation.update_shelf_run.note.string'),
            'note.max' => __('shelf::validation.update_shelf_run.note.max', ['max' => 2000]),
        ];
    }
}
