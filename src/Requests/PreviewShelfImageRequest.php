<?php

namespace PluginPlatform\Shelf\Requests;

use PluginPlatform\Core\Request\BaseRequest;

class PreviewShelfImageRequest extends BaseRequest
{
    public function baseRules(): array
    {
        return [
            'id' => ['required', 'integer', 'min:1'],
            'version_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'id.required' => __('shelf::validation.preview_shelf_image.id.required'),
            'id.integer' => __('shelf::validation.preview_shelf_image.id.integer'),
            'id.min' => __('shelf::validation.preview_shelf_image.id.min', ['min' => 1]),
            'version_id.integer' => __('shelf::validation.preview_shelf_image.version_id.integer'),
            'version_id.min' => __('shelf::validation.preview_shelf_image.version_id.min', ['min' => 1]),
        ];
    }
}
