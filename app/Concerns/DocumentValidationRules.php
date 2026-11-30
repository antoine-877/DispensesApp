<?php

namespace App\Concerns;

trait DocumentValidationRules
{
    /**
     * Get the validation rules used to validate documents.
     *
     * @return array<string, array<mixed>>
     */
    protected function documentRules(): array
    {
        return [
            'documents' => [
                'sometimes',
                'array',
                'min:1',
            ],

            'documents.*.file' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],
        ];
    }
}

