<?php

namespace App\Concerns;

trait DispenseRequestOpinionValidationRules
{
    /**
     * Get the validation rules used to validate teacher opinions.
     *
     * @return array<string, array<mixed>>
     */
    protected function dispenseRequestOpinionRules(): array
    {
        return [
            'opinion_type' => [
                'nullable',
                'required_with:opinion_comment',
                'in:favorable,unfavorable',
            ],

            'opinion_comment' => [
                'nullable',
                'required_with:opinion_type',
                'string',
                'max:2000',
            ],
        ];
    }
}
