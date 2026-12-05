<?php

namespace PluginPlatform\Shelf\Requests;

use PluginPlatform\Core\Request\BaseRequest;

class GetShelfCalendarRequest extends BaseRequest
{
    public function baseRules(): array
    {
        return [
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'scope' => ['nullable', 'in:mine,all'],
        ];
    }

    public function messages(): array
    {
        return [
            'from.required' => __('shelf::validation.get_shelf_calendar.from.required'),
            'from.date' => __('shelf::validation.get_shelf_calendar.from.date'),
            'to.required' => __('shelf::validation.get_shelf_calendar.to.required'),
            'to.date' => __('shelf::validation.get_shelf_calendar.to.date'),
            'to.after_or_equal' => __('shelf::validation.get_shelf_calendar.to.after_or_equal'),
            'scope.in' => __('shelf::validation.get_shelf_calendar.scope.in'),
        ];
    }
}
