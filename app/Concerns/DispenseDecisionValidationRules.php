<?php

namespace App\Concerns;

trait DispenseDecisionValidationRules
{
    /**
     * Get the validation rules used to validate final decisions.
     *
     * @return array<string, array<mixed>>
     */
    protected function dispenseDecisionRules(): array
    {
        return [
            'status' => [
                'required',
                'in:accepted,refused',
            ],

            'decision_reason' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ];
    }

    /**
     * Get the validation rules used to mark a request as incomplete.
     *
     * @return array<string, array<mixed>>
     */
    protected function incompleteRequestRules(): array
    {
        return [
            'incomplete_reason' => [
                'required',
                'string',
                'max:2000',
            ],
        ];
    }
}
