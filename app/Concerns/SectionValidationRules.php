<?php

namespace App\Concerns;

use App\Models\Section;
use Illuminate\Validation\Rule;

trait SectionValidationRules
{
    /**
     * Validation lors de la création d'une section.
     */
    protected function sectionStoreRules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique(Section::class, 'name'),
            ],
        ];
    }

    /**
     * Validation lors de la modification d'une section.
     */
    protected function sectionUpdateRules(Section $section): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique(Section::class, 'name')->ignore($section->id),
            ],
        ];
    }

    /**
     * Messages personnalisés.
     */
    protected function sectionValidationMessages(): array
    {
        return [
            'name.required' => 'Veuillez saisir le nom de la section.',
            'name.string' => 'Le nom de la section doit être du texte.',
            'name.max' => 'Le nom de la section ne peut pas dépasser 255 caractères.',
            'name.unique' => 'Cette section existe déjà.',
        ];
    }
}
