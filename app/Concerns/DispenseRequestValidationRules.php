<?php

namespace App\Concerns;

use Illuminate\Validation\Rule;

trait DispenseRequestValidationRules
{
    /**
     * Get the validation rules used to validate dispense requests.
     *
     * @return array<string, array<mixed>>
     */
    protected function dispenseRequestRules(): array
    {
        return [
            'course_id' => [
                'required',
                'integer',
                'exists:courses,id',
            ],

            'section_id' => [
                'required',
                'integer',
                Rule::exists('course_sections', 'section_id')
                    ->where('course_id', request()->input('course_id')),
            ],

            'national_number' => [
                'required',
                'string',
                'max:255',
            ],

            'basis' => [
                'required',
                'string',
                'max:2000',
            ],
        ];
    }
}

