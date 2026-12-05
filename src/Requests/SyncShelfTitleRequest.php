<?php

namespace PluginPlatform\Shelf\Requests;

use PluginPlatform\Core\Request\BaseRequest;

class SyncShelfTitleRequest extends BaseRequest
{
    public function baseRules(): array
    {
        return [
            'title_id' => ['required', 'integer', 'exists:shelf_titles,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'title_id.required' => __('shelf::validation.sync_shelf_title.title_id.required'),
            'title_id.integer' => __('shelf::validation.sync_shelf_title.title_id.integer'),
            'title_id.exists' => __('shelf::validation.sync_shelf_title.title_id.exists'),
        ];
    }
}
