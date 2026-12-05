<?php

namespace PluginPlatform\Shelf\Requests;

use Illuminate\Validation\Rule;
use PluginPlatform\Core\Request\BaseRequest;
use PluginPlatform\Shelf\Enums\ShelfUserTitleStatus;

class SaveShelfUserTitleRequest extends BaseRequest
{
    public function baseRules(): array
    {
        return [
            'title_id' => ['required', 'integer', 'exists:shelf_titles,id'],
            'status' => ['nullable', Rule::enum(ShelfUserTitleStatus::class)],
            'rating' => ['nullable', 'integer', 'min:1', 'max:10'],
            'is_favorite' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'title_id.required' => __('shelf::validation.save_shelf_user_title.title_id.required'),
            'title_id.integer' => __('shelf::validation.save_shelf_user_title.title_id.integer'),
            'title_id.exists' => __('shelf::validation.save_shelf_user_title.title_id.exists'),
            'status.enum' => __('shelf::validation.save_shelf_user_title.status.enum'),
            'rating.integer' => __('shelf::validation.save_shelf_user_title.rating.integer'),
            'rating.min' => __('shelf::validation.save_shelf_user_title.rating.min', ['min' => 1]),
            'rating.max' => __('shelf::validation.save_shelf_user_title.rating.max', ['max' => 10]),
            'is_favorite.boolean' => __('shelf::validation.save_shelf_user_title.is_favorite.boolean'),
            'note.string' => __('shelf::validation.save_shelf_user_title.note.string'),
            'note.max' => __('shelf::validation.save_shelf_user_title.note.max', ['max' => 2000]),
        ];
    }
}
