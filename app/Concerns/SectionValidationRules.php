<?php

namespace App\Concerns;

use Illuminate\Validation\Rule;

trait SectionValidationRules
{
    /**
     * Get the validation rules used to validate sections.
     *
     * @return array<string, array<mixed>>
     */
    protected function sectionRules(?int $sectionId = null): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('sections', 'name')->ignore($sectionId),
            ],
        ];
    }
}
