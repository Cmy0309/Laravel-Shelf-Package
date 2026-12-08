<?php

namespace PluginPlatform\Shelf\Requests;

use Illuminate\Validation\Rule;
use PluginPlatform\Core\Request\BaseRequest;
use PluginPlatform\Shelf\Enums\ShelfUserTitleStatus;

class GetShelfRecordListRequest extends BaseRequest
{
    public function baseRules(): array
    {
        return [
            'pageSize' => ['required', 'integer', 'min:1', 'max:100'],
            'pageNumber' => ['required', 'integer', 'min:1'],
            'status' => ['nullable', Rule::enum(ShelfUserTitleStatus::class)],
            'type' => ['nullable', 'string', 'max:50'],
            'keyword' => ['nullable', 'string', 'max:100'],
            'favorite' => ['nullable', 'boolean'],
            'filters' => ['nullable', 'array'],
            'sorts' => ['nullable', 'array'],
            'sorts.*' => ['string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'pageSize.required' => __('shelf::validation.get_shelf_record_list.pageSize.required'),
            'pageSize.integer' => __('shelf::validation.get_shelf_record_list.pageSize.integer'),
            'pageSize.min' => __('shelf::validation.get_shelf_record_list.pageSize.min', ['min' => 1]),
            'pageSize.max' => __('shelf::validation.get_shelf_record_list.pageSize.max', ['max' => 100]),
            'pageNumber.required' => __('shelf::validation.get_shelf_record_list.pageNumber.required'),
            'pageNumber.integer' => __('shelf::validation.get_shelf_record_list.pageNumber.integer'),
            'pageNumber.min' => __('shelf::validation.get_shelf_record_list.pageNumber.min', ['min' => 1]),
            'status.enum' => __('shelf::validation.get_shelf_record_list.status.enum'),
            'type.string' => __('shelf::validation.get_shelf_record_list.type.string'),
            'type.max' => __('shelf::validation.get_shelf_record_list.type.max', ['max' => 50]),
            'keyword.string' => __('shelf::validation.get_shelf_record_list.keyword.string'),
            'keyword.max' => __('shelf::validation.get_shelf_record_list.keyword.max', ['max' => 100]),
            'favorite.boolean' => __('shelf::validation.get_shelf_record_list.favorite.boolean'),
            'filters.array' => __('shelf::validation.get_shelf_record_list.filters.array'),
            'sorts.array' => __('shelf::validation.get_shelf_record_list.sorts.array'),
            'sorts.*.string' => __('shelf::validation.get_shelf_record_list.sorts.item_string'),
            'sorts.*.max' => __('shelf::validation.get_shelf_record_list.sorts.item_max', ['max' => 100]),
        ];
    }
}
