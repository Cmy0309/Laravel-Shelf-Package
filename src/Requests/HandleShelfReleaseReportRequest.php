<?php

namespace PluginPlatform\Shelf\Requests;

use PluginPlatform\Core\Request\BaseRequest;

class HandleShelfReleaseReportRequest extends BaseRequest
{
    public function baseRules(): array
    {
        return [
            'id' => ['required', 'integer', 'exists:shelf_release_reports,id'],
            'action' => ['required', 'in:accept,reject'],
        ];
    }

    public function messages(): array
    {
        return [
            'id.required' => __('shelf::validation.handle_shelf_release_report.id.required'),
            'id.integer' => __('shelf::validation.handle_shelf_release_report.id.integer'),
            'id.exists' => __('shelf::validation.handle_shelf_release_report.id.exists'),
            'action.required' => __('shelf::validation.handle_shelf_release_report.action.required'),
            'action.in' => __('shelf::validation.handle_shelf_release_report.action.in'),
        ];
    }
}
