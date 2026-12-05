<?php

namespace PluginPlatform\Shelf\Requests;

use PluginPlatform\Core\Request\BaseRequest;

class GetShelfDiscoverListRequest extends BaseRequest
{
    public function baseRules(): array
    {
        return [
            'tab' => ['required', 'in:trending,year,anime_season,country,library'],
            'page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'season' => ['nullable', 'in:winter,spring,summer,fall'],
            'country' => ['nullable', 'string', 'max:10'],
            'type' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'tab.required' => __('shelf::validation.get_shelf_discover_list.tab.required'),
            'tab.in' => __('shelf::validation.get_shelf_discover_list.tab.in'),
            'page.integer' => __('shelf::validation.get_shelf_discover_list.page.integer'),
            'page.min' => __('shelf::validation.get_shelf_discover_list.page.min', ['min' => 1]),
            'page.max' => __('shelf::validation.get_shelf_discover_list.page.max', ['max' => 50]),
            'year.integer' => __('shelf::validation.get_shelf_discover_list.year.integer'),
            'year.min' => __('shelf::validation.get_shelf_discover_list.year.min', ['min' => 1900]),
            'year.max' => __('shelf::validation.get_shelf_discover_list.year.max', ['max' => 2100]),
            'season.in' => __('shelf::validation.get_shelf_discover_list.season.in'),
            'country.string' => __('shelf::validation.get_shelf_discover_list.country.string'),
            'country.max' => __('shelf::validation.get_shelf_discover_list.country.max', ['max' => 10]),
            'type.string' => __('shelf::validation.get_shelf_discover_list.type.string'),
            'type.max' => __('shelf::validation.get_shelf_discover_list.type.max', ['max' => 50]),
        ];
    }
}
