<?php

namespace PluginPlatform\Shelf\Requests;

use PluginPlatform\Core\Request\BaseRequest;

class UploadShelfPersonImageRequest extends BaseRequest
{
    public function baseRules(): array
    {
        return [
            'person_id' => ['required', 'integer', 'exists:shelf_people,id'],
            'file' => ['required', 'image', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'person_id.required' => __('shelf::validation.upload_shelf_person_image.person_id.required'),
            'person_id.integer' => __('shelf::validation.upload_shelf_person_image.person_id.integer'),
            'person_id.exists' => __('shelf::validation.upload_shelf_person_image.person_id.exists'),
            'file.required' => __('shelf::validation.upload_shelf_person_image.file.required'),
            'file.image' => __('shelf::validation.upload_shelf_person_image.file.image'),
            'file.max' => __('shelf::validation.upload_shelf_person_image.file.max', ['max' => 10240]),
        ];
    }
}
