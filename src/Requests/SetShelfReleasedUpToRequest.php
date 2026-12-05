<?php

namespace PluginPlatform\Shelf\Requests;

use PluginPlatform\Core\Request\BaseRequest;

class SetShelfReleasedUpToRequest extends BaseRequest
{
    public function baseRules(): array
    {
        return [
            'season_id' => ['required', 'integer', 'exists:shelf_seasons,id'],
            'released_up_to' => ['required', 'integer', 'min:0', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'season_id.required' => __('shelf::validation.set_shelf_released_up_to.season_id.required'),
            'season_id.integer' => __('shelf::validation.set_shelf_released_up_to.season_id.integer'),
            'season_id.exists' => __('shelf::validation.set_shelf_released_up_to.season_id.exists'),
            'released_up_to.required' => __('shelf::validation.set_shelf_released_up_to.released_up_to.required'),
            'released_up_to.integer' => __('shelf::validation.set_shelf_released_up_to.released_up_to.integer'),
            'released_up_to.min' => __('shelf::validation.set_shelf_released_up_to.released_up_to.min', ['min' => 0]),
            'released_up_to.max' => __('shelf::validation.set_shelf_released_up_to.released_up_to.max', ['max' => 5000]),
        ];
    }
}
