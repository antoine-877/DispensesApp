<?php

namespace App\Concerns;

use Illuminate\Validation\Rule;

trait DispenseRequestOpinionValidationRules
{
    protected function dispenseRequestOpinionUpdateRules(): array
    {
        return [
            'opinion_type' => [
                'required',
                Rule::in([
                    'favorable',
                    'unfavorable',
                    'conditional',
                ]),
            ],
            'opinion_comment' => [
                'required',
                'string',
                'max:2000',
            ],
        ];
    }

    protected function opinionValidationMessages(): array
    {
        return [
            'opinion_type.required' => 'Veuillez sélectionner un avis.',
            'opinion_type.in' => 'Le type d’avis sélectionné est invalide.',
            'opinion_comment.required' => 'Veuillez saisir un commentaire.',
            'opinion_comment.string' => 'Le commentaire doit être du texte.',
            'opinion_comment.max' => 'Le commentaire ne peut pas dépasser 2000 caractères.',
        ];
    }
}
