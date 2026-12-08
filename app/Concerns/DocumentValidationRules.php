<?php

namespace App\Concerns;

trait DocumentValidationRules
{
    /**
     * Règles communes pour un fichier obligatoire.
     */
    protected function documentFileRules(): array
    {
        return [
            'required',
            'file',
            'mimes:pdf,jpg,jpeg,png',
            'max:10240',
        ];
    }

    /**
     * Règles communes pour un fichier facultatif.
     */
    protected function optionalDocumentFileRules(): array
    {
        return [
            'file',
            'mimes:pdf,jpg,jpeg,png',
            'max:10240',
        ];
    }

    /**
     * Règles pour l'ajout d'un document individuel.
     */
    protected function documentRules(): array
    {
        return [
            'type' => [
                'required',
                'string',
                'max:255',
            ],

            'file' => $this->documentFileRules(),
        ];
    }

    /**
     * Messages personnalisés.
     */
    protected function documentValidationMessages(): array
    {
        return [
            'type.required' => 'Veuillez sélectionner un type de document.',
            'type.string' => 'Le type de document est invalide.',
            'type.max' => 'Le type de document ne peut pas dépasser 255 caractères.',

            'file.required' => 'Veuillez sélectionner un fichier.',
            'file.file' => 'Le fichier envoyé est invalide.',
            'file.mimes' => 'Le fichier doit être au format PDF, JPG ou PNG.',
            'file.max' => 'Le fichier ne peut pas dépasser 10 Mo.',
        ];
    }
}
