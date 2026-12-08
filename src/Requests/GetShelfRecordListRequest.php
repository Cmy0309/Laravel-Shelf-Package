<?php

namespace PluginPlatform\Shelf\Requests;

use PluginPlatform\Core\Request\BaseRequest;

class GetShelfRecordListRequest extends BaseRequest
{
    public function baseRules(): array
    {
        return [
            'pageSize' => ['required', 'integer', 'min:1', 'max:100'],
            'pageNumber' => ['required', 'integer', 'min:1'],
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
            'filters.array' => __('shelf::validation.get_shelf_record_list.filters.array'),
            'sorts.array' => __('shelf::validation.get_shelf_record_list.sorts.array'),
            'sorts.*.string' => __('shelf::validation.get_shelf_record_list.sorts.item_string'),
            'sorts.*.max' => __('shelf::validation.get_shelf_record_list.sorts.item_max', ['max' => 100]),
        ];
    }
}
