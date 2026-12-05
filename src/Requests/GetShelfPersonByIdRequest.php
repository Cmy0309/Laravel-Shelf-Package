<?php

namespace PluginPlatform\Shelf\Requests;

use PluginPlatform\Core\Request\BaseRequest;

class GetShelfPersonByIdRequest extends BaseRequest
{
    public function baseRules(): array
    {
        return [
            'id' => ['required', 'integer', 'exists:shelf_people,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'id.required' => __('shelf::validation.get_shelf_person_by_id.id.required'),
            'id.integer' => __('shelf::validation.get_shelf_person_by_id.id.integer'),
            'id.exists' => __('shelf::validation.get_shelf_person_by_id.id.exists'),
        ];
    }
}
