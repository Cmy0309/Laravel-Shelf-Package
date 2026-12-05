<?php

namespace PluginPlatform\Shelf\Requests;

use PluginPlatform\Core\Request\BaseRequest;

class MergeShelfTitlesRequest extends BaseRequest
{
    public function baseRules(): array
    {
        return [
            'keep_title_id' => ['required', 'integer', 'exists:shelf_titles,id'],
            'merge_title_id' => ['required', 'integer', 'exists:shelf_titles,id', 'different:keep_title_id'],
        ];
    }

    public function messages(): array
    {
        return [
            'keep_title_id.required' => __('shelf::validation.merge_shelf_titles.keep_title_id.required'),
            'keep_title_id.integer' => __('shelf::validation.merge_shelf_titles.keep_title_id.integer'),
            'keep_title_id.exists' => __('shelf::validation.merge_shelf_titles.keep_title_id.exists'),
            'merge_title_id.required' => __('shelf::validation.merge_shelf_titles.merge_title_id.required'),
            'merge_title_id.integer' => __('shelf::validation.merge_shelf_titles.merge_title_id.integer'),
            'merge_title_id.exists' => __('shelf::validation.merge_shelf_titles.merge_title_id.exists'),
            'merge_title_id.different' => __('shelf::validation.merge_shelf_titles.merge_title_id.different'),
        ];
    }
}
