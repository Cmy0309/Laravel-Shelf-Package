<?php

namespace PluginPlatform\Shelf\Requests;

use Illuminate\Validation\Rule;
use PluginPlatform\Core\Request\BaseRequest;
use PluginPlatform\Shelf\Enums\ShelfUserTitleStatus;

class ImportShelfTitleRequest extends BaseRequest
{
    public function baseRules(): array
    {
        return [
            'refs' => ['required', 'array', 'min:1', 'max:10'],
            'refs.*.provider' => ['required', 'string', 'max:30'],
            'refs.*.external_type' => ['required', 'string', 'max:30'],
            'refs.*.external_id' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9_-]+$/D'],
            'decision' => ['nullable', 'in:auto,new,merge'],
            'merge_title_id' => ['nullable', 'integer', 'exists:shelf_titles,id'],
            'status' => ['nullable', Rule::enum(ShelfUserTitleStatus::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'refs.required' => __('shelf::validation.import_shelf_title.refs.required'),
            'refs.array' => __('shelf::validation.import_shelf_title.refs.array'),
            'refs.min' => __('shelf::validation.import_shelf_title.refs.min', ['min' => 1]),
            'refs.max' => __('shelf::validation.import_shelf_title.refs.max', ['max' => 10]),
            'refs.*.provider.required' => __('shelf::validation.import_shelf_title.refs_provider.required'),
            'refs.*.provider.string' => __('shelf::validation.import_shelf_title.refs_provider.string'),
            'refs.*.provider.max' => __('shelf::validation.import_shelf_title.refs_provider.max', ['max' => 30]),
            'refs.*.external_type.required' => __('shelf::validation.import_shelf_title.refs_external_type.required'),
            'refs.*.external_type.string' => __('shelf::validation.import_shelf_title.refs_external_type.string'),
            'refs.*.external_type.max' => __('shelf::validation.import_shelf_title.refs_external_type.max', ['max' => 30]),
            'refs.*.external_id.required' => __('shelf::validation.import_shelf_title.refs_external_id.required'),
            'refs.*.external_id.string' => __('shelf::validation.import_shelf_title.refs_external_id.string'),
            'refs.*.external_id.max' => __('shelf::validation.import_shelf_title.refs_external_id.max', ['max' => 100]),
            'refs.*.external_id.regex' => __('shelf::validation.import_shelf_title.refs_external_id.regex'),
            'decision.in' => __('shelf::validation.import_shelf_title.decision.in'),
            'merge_title_id.integer' => __('shelf::validation.import_shelf_title.merge_title_id.integer'),
            'merge_title_id.exists' => __('shelf::validation.import_shelf_title.merge_title_id.exists'),
            'status.enum' => __('shelf::validation.import_shelf_title.status.enum'),
        ];
    }
}
