<?php

namespace PluginPlatform\Shelf\Requests;

use PluginPlatform\Core\Request\BaseRequest;

class CreateShelfReleaseReportRequest extends BaseRequest
{
    public function baseRules(): array
    {
        return [
            'season_id' => ['required', 'integer', 'exists:shelf_seasons,id'],
            'reported_up_to' => ['required', 'integer', 'min:1', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'season_id.required' => __('shelf::validation.create_shelf_release_report.season_id.required'),
            'season_id.integer' => __('shelf::validation.create_shelf_release_report.season_id.integer'),
            'season_id.exists' => __('shelf::validation.create_shelf_release_report.season_id.exists'),
            'reported_up_to.required' => __('shelf::validation.create_shelf_release_report.reported_up_to.required'),
            'reported_up_to.integer' => __('shelf::validation.create_shelf_release_report.reported_up_to.integer'),
            'reported_up_to.min' => __('shelf::validation.create_shelf_release_report.reported_up_to.min', ['min' => 1]),
            'reported_up_to.max' => __('shelf::validation.create_shelf_release_report.reported_up_to.max', ['max' => 5000]),
        ];
    }
}
