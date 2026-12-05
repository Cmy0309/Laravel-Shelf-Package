<?php

namespace PluginPlatform\Shelf\Requests;

use Illuminate\Validation\Rule;
use PluginPlatform\Core\Request\BaseRequest;
use PluginPlatform\Shelf\Enums\ShelfImageKind;

class UploadShelfTitleImageRequest extends BaseRequest
{
    public function baseRules(): array
    {
        return [
            'title_id' => ['required', 'integer', 'exists:shelf_titles,id'],
            'kind' => ['required', Rule::enum(ShelfImageKind::class)],
            'file' => ['required', 'image', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'title_id.required' => __('shelf::validation.upload_shelf_title_image.title_id.required'),
            'title_id.integer' => __('shelf::validation.upload_shelf_title_image.title_id.integer'),
            'title_id.exists' => __('shelf::validation.upload_shelf_title_image.title_id.exists'),
            'kind.required' => __('shelf::validation.upload_shelf_title_image.kind.required'),
            'kind.enum' => __('shelf::validation.upload_shelf_title_image.kind.enum'),
            'file.required' => __('shelf::validation.upload_shelf_title_image.file.required'),
            'file.image' => __('shelf::validation.upload_shelf_title_image.file.image'),
            'file.max' => __('shelf::validation.upload_shelf_title_image.file.max', ['max' => 10240]),
        ];
    }
}
