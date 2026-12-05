<?php

namespace PluginPlatform\Shelf\Requests;

use PluginPlatform\Core\Mechanisms\Dictionary\Rules\ValidDictionaryValue;
use PluginPlatform\Core\Request\BaseRequest;

class EditShelfPersonRequest extends BaseRequest
{
    public function baseRules(): array
    {
        return [
            'id' => ['required', 'integer', 'exists:shelf_people,id'],
            'name' => ['required', 'string', 'max:255'],
            'original_name' => ['nullable', 'string', 'max:255'],
            'birth_date' => ['nullable', 'date'],
            'known_for_role' => ['nullable', 'string', 'max:30', new ValidDictionaryValue('shelf_credit_role')],
        ];
    }

    public function messages(): array
    {
        return [
            'id.required' => __('shelf::validation.edit_shelf_person.id.required'),
            'id.integer' => __('shelf::validation.edit_shelf_person.id.integer'),
            'id.exists' => __('shelf::validation.edit_shelf_person.id.exists'),
            'name.required' => __('shelf::validation.edit_shelf_person.name.required'),
            'name.string' => __('shelf::validation.edit_shelf_person.name.string'),
            'name.max' => __('shelf::validation.edit_shelf_person.name.max', ['max' => 255]),
            'original_name.string' => __('shelf::validation.edit_shelf_person.original_name.string'),
            'original_name.max' => __('shelf::validation.edit_shelf_person.original_name.max', ['max' => 255]),
            'birth_date.date' => __('shelf::validation.edit_shelf_person.birth_date.date'),
            'known_for_role.string' => __('shelf::validation.edit_shelf_person.known_for_role.string'),
            'known_for_role.max' => __('shelf::validation.edit_shelf_person.known_for_role.max', ['max' => 30]),
        ];
    }
}
