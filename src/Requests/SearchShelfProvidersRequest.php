<?php

namespace PluginPlatform\Shelf\Requests;

use PluginPlatform\Core\Request\BaseRequest;

class SearchShelfProvidersRequest extends BaseRequest
{
    public function baseRules(): array
    {
        return [
            'keyword' => ['required', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'keyword.required' => __('shelf::validation.search_shelf_providers.keyword.required'),
            'keyword.string' => __('shelf::validation.search_shelf_providers.keyword.string'),
            'keyword.max' => __('shelf::validation.search_shelf_providers.keyword.max', ['max' => 100]),
            'page.integer' => __('shelf::validation.search_shelf_providers.page.integer'),
            'page.min' => __('shelf::validation.search_shelf_providers.page.min', ['min' => 1]),
            'page.max' => __('shelf::validation.search_shelf_providers.page.max', ['max' => 50]),
        ];
    }
}
