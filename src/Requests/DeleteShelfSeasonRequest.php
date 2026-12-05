<?php

namespace PluginPlatform\Shelf\Requests;

use PluginPlatform\Core\Request\BaseRequest;

class DeleteShelfSeasonRequest extends BaseRequest
{
    public function baseRules(): array
    {
        return [
            'id' => ['required', 'integer', 'exists:shelf_seasons,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'id.required' => __('shelf::validation.delete_shelf_season.id.required'),
            'id.integer' => __('shelf::validation.delete_shelf_season.id.integer'),
            'id.exists' => __('shelf::validation.delete_shelf_season.id.exists'),
        ];
    }
}
