<?php

namespace PluginPlatform\Shelf\Requests;

use PluginPlatform\Core\Request\BaseRequest;

class GetShelfTitleByIdRequest extends BaseRequest
{
    public function baseRules(): array
    {
        return [
            'id' => ['required', 'integer', 'exists:shelf_titles,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'id.required' => __('shelf::validation.get_shelf_title_by_id.id.required'),
            'id.integer' => __('shelf::validation.get_shelf_title_by_id.id.integer'),
            'id.exists' => __('shelf::validation.get_shelf_title_by_id.id.exists'),
        ];
    }
}
