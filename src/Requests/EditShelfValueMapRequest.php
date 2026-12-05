<?php

namespace PluginPlatform\Shelf\Requests;

use Illuminate\Validation\Rule;
use PluginPlatform\Core\Request\BaseRequest;
use PluginPlatform\Shelf\Enums\ShelfValueMapStatus;

class EditShelfValueMapRequest extends BaseRequest
{
    public function baseRules(): array
    {
        return [
            'id' => ['required', 'integer', 'exists:shelf_value_maps,id'],
            'dictionary_value' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::enum(ShelfValueMapStatus::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'id.required' => __('shelf::validation.edit_shelf_value_map.id.required'),
            'id.integer' => __('shelf::validation.edit_shelf_value_map.id.integer'),
            'id.exists' => __('shelf::validation.edit_shelf_value_map.id.exists'),
            'dictionary_value.string' => __('shelf::validation.edit_shelf_value_map.dictionary_value.string'),
            'dictionary_value.max' => __('shelf::validation.edit_shelf_value_map.dictionary_value.max', ['max' => 100]),
            'status.required' => __('shelf::validation.edit_shelf_value_map.status.required'),
            'status.enum' => __('shelf::validation.edit_shelf_value_map.status.enum'),
        ];
    }
}
