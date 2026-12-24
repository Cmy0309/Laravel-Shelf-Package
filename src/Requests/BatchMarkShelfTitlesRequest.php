<?php

namespace PluginPlatform\Shelf\Requests;

use PluginPlatform\Core\Request\BaseRequest;

class BatchMarkShelfTitlesRequest extends BaseRequest
{
    public function baseRules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.title_id' => ['nullable', 'integer', 'exists:shelf_titles,id'],
            'items.*.refs' => ['nullable', 'array', 'max:10'],
            'items.*.refs.*.provider' => ['required', 'string', 'max:30'],
            'items.*.refs.*.external_type' => ['required', 'string', 'max:30'],
            'items.*.refs.*.external_id' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9_-]+$/D'],
            'status' => ['required', 'in:completed,interested'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => __('shelf::validation.batch_mark_shelf_titles.items.required'),
            'items.array' => __('shelf::validation.batch_mark_shelf_titles.items.array'),
            'items.min' => __('shelf::validation.batch_mark_shelf_titles.items.min', ['min' => 1]),
            'items.max' => __('shelf::validation.batch_mark_shelf_titles.items.max', ['max' => 50]),
            'items.*.title_id.integer' => __('shelf::validation.batch_mark_shelf_titles.items_title_id.integer'),
            'items.*.title_id.exists' => __('shelf::validation.batch_mark_shelf_titles.items_title_id.exists'),
            'items.*.refs.array' => __('shelf::validation.batch_mark_shelf_titles.items_refs.array'),
            'items.*.refs.max' => __('shelf::validation.batch_mark_shelf_titles.items_refs.max', ['max' => 10]),
            'items.*.refs.*.provider.required' => __('shelf::validation.batch_mark_shelf_titles.items_refs_provider.required'),
            'items.*.refs.*.provider.string' => __('shelf::validation.batch_mark_shelf_titles.items_refs_provider.string'),
            'items.*.refs.*.provider.max' => __('shelf::validation.batch_mark_shelf_titles.items_refs_provider.max', ['max' => 30]),
            'items.*.refs.*.external_type.required' => __('shelf::validation.batch_mark_shelf_titles.items_refs_external_type.required'),
            'items.*.refs.*.external_type.string' => __('shelf::validation.batch_mark_shelf_titles.items_refs_external_type.string'),
            'items.*.refs.*.external_type.max' => __('shelf::validation.batch_mark_shelf_titles.items_refs_external_type.max', ['max' => 30]),
            'items.*.refs.*.external_id.required' => __('shelf::validation.batch_mark_shelf_titles.items_refs_external_id.required'),
            'items.*.refs.*.external_id.string' => __('shelf::validation.batch_mark_shelf_titles.items_refs_external_id.string'),
            'items.*.refs.*.external_id.max' => __('shelf::validation.batch_mark_shelf_titles.items_refs_external_id.max', ['max' => 100]),
            'items.*.refs.*.external_id.regex' => __('shelf::validation.batch_mark_shelf_titles.items_refs_external_id.regex'),
            'status.required' => __('shelf::validation.batch_mark_shelf_titles.status.required'),
            'status.in' => __('shelf::validation.batch_mark_shelf_titles.status.in'),
        ];
    }
}
