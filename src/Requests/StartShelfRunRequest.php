<?php

namespace PluginPlatform\Shelf\Requests;

use PluginPlatform\Core\Mechanisms\Dictionary\Rules\ValidDictionaryValue;
use PluginPlatform\Core\Request\BaseRequest;

class StartShelfRunRequest extends BaseRequest
{
    public function baseRules(): array
    {
        return [
            'title_id' => ['required', 'integer', 'exists:shelf_titles,id'],
            'season_id' => ['nullable', 'integer', 'exists:shelf_seasons,id'],
            'platform' => ['nullable', 'string', 'max:50', new ValidDictionaryValue('shelf_platform')],
        ];
    }

    public function messages(): array
    {
        return [
            'title_id.required' => __('shelf::validation.start_shelf_run.title_id.required'),
            'title_id.integer' => __('shelf::validation.start_shelf_run.title_id.integer'),
            'title_id.exists' => __('shelf::validation.start_shelf_run.title_id.exists'),
            'season_id.integer' => __('shelf::validation.start_shelf_run.season_id.integer'),
            'season_id.exists' => __('shelf::validation.start_shelf_run.season_id.exists'),
            'platform.string' => __('shelf::validation.start_shelf_run.platform.string'),
            'platform.max' => __('shelf::validation.start_shelf_run.platform.max', ['max' => 50]),
        ];
    }
}
