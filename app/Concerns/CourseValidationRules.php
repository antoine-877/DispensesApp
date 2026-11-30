<?php

namespace App\Concerns;

use Illuminate\Validation\Rule;

trait CourseValidationRules
{
    /**
     * Get the validation rules used to validate courses.
     *
     * @return array<string, array<mixed>>
     */
    protected function courseRules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'session_count' => [
                'required',
                'integer',
                'min:1',
            ],

            'sections' => [
                'required',
                'array',
                'min:1',
            ],

            'sections.*' => [
                'required',
                'integer',
                'distinct',
                'exists:sections,id',
            ],

            'teachers' => [
                'sometimes',
                'array',
            ],

            'teachers.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('users', 'id')
                    ->where('role', 'teacher'),
            ],
        ];
    }
}
