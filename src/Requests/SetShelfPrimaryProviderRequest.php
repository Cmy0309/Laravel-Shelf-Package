<?php

namespace PluginPlatform\Shelf\Requests;

use PluginPlatform\Core\Request\BaseRequest;

class SetShelfPrimaryProviderRequest extends BaseRequest
{
    public function baseRules(): array
    {
        return [
            'title_id' => ['required', 'integer', 'exists:shelf_titles,id'],
            'provider' => ['required', 'string', 'max:30'],
        ];
    }

    public function messages(): array
    {
        return [
            'title_id.required' => __('shelf::validation.set_shelf_primary_provider.title_id.required'),
            'title_id.integer' => __('shelf::validation.set_shelf_primary_provider.title_id.integer'),
            'title_id.exists' => __('shelf::validation.set_shelf_primary_provider.title_id.exists'),
            'provider.required' => __('shelf::validation.set_shelf_primary_provider.provider.required'),
            'provider.string' => __('shelf::validation.set_shelf_primary_provider.provider.string'),
            'provider.max' => __('shelf::validation.set_shelf_primary_provider.provider.max', ['max' => 30]),
        ];
    }
}
