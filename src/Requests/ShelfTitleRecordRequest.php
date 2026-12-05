<?php

namespace PluginPlatform\Shelf\Requests;

use PluginPlatform\Core\Request\BaseRequest;

class ShelfTitleRecordRequest extends BaseRequest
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
            'title_id.required' => __('shelf::validation.shelf_title_record.title_id.required'),
            'title_id.integer' => __('shelf::validation.shelf_title_record.title_id.integer'),
            'title_id.exists' => __('shelf::validation.shelf_title_record.title_id.exists'),
        ];
    }
}
