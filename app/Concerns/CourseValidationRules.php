<?php

namespace App\Concerns;

use Illuminate\Validation\Rule;

trait CourseValidationRules
{
    /**
     * Règles de validation pour la création et la modification
     * d'un cours.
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

            'teacher_ids' => [
                'required',
                'array',
                'min:1',
            ],

            'teacher_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('users', 'id')
                    ->where('role', 'teacher'),
            ],

            'section_ids' => [
                'required',
                'array',
                'min:1',
            ],

            'section_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('sections', 'id'),
            ],
        ];
    }

    /**
     * Messages personnalisés.
     */
    protected function courseValidationMessages(): array
    {
        return [
            'name.required' => 'Veuillez saisir le nom du cours.',
            'name.max' => 'Le nom du cours ne peut pas dépasser 255 caractères.',

            'session_count.required' => 'Veuillez saisir le nombre de séances.',
            'session_count.integer' => 'Le nombre de séances doit être un nombre entier.',
            'session_count.min' => 'Un cours doit comporter au moins une séance.',

            'teacher_ids.required' => 'Veuillez sélectionner au moins un professeur.',
            'teacher_ids.min' => 'Veuillez sélectionner au moins un professeur.',
            'teacher_ids.*.exists' => 'Un des professeurs sélectionnés est invalide.',
            'teacher_ids.*.distinct' => 'Un professeur ne peut pas être sélectionné plusieurs fois.',

            'section_ids.required' => 'Veuillez sélectionner au moins une section.',
            'section_ids.min' => 'Veuillez sélectionner au moins une section.',
            'section_ids.*.exists' => 'Une des sections sélectionnées est invalide.',
            'section_ids.*.distinct' => 'Une section ne peut pas être sélectionnée plusieurs fois.',
        ];
    }
}
