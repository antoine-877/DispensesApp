<?php

namespace App\Concerns;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

trait DispenseRequestValidationRules
{
    use DocumentValidationRules;

    /**
     * Règles pour la création d'une demande.
     */
    protected function dispenseRequestStoreRules(Request $request): array
    {
        return [
            'section_id' => [
                'required',
                'integer',
                'exists:sections,id',
            ],

            'course_id' => [
                'required',
                'integer',
                'exists:courses,id',
            ],

            'basis' => [
                'required',
                Rule::in(['formation', 'experience', 'autre']),
            ],

            'document_types' => [
                'required',
                'array',
                'min:1',
            ],

            'document_types.*' => [
                'required',
                'string',
                'distinct',
                Rule::in([
                    'diploma',
                    'success_certificate',
                    'transcript',
                    'course_description',
                    'table_of_contents',
                    'cv',
                    'job_description',
                    'other',
                ]),
            ],

            'other_document_type' => [
                Rule::requiredIf(
                    fn () => is_array($request->input('document_types'))
                        && in_array(
                            'other',
                            $request->input('document_types'),
                            true
                        )
                ),
                'nullable',
                'string',
                'max:255',
            ],

            'documents_by_type' => [
                'required',
                'array',
            ],

            'documents_by_type.*' => [
                'required',
                'array',
                'min:1',
            ],

            'documents_by_type.*.*' => $this->documentFileRules(),
        ];
    }

    /**
     * Règles pour la modification d'une demande.
     */
    protected function dispenseRequestUpdateRules(): array
    {
        return [
            'section_id' => [
                'required',
                'integer',
                'exists:sections,id',
            ],

            'course_id' => [
                'required',
                'integer',
                'exists:courses,id',
            ],

            'basis' => [
                'required',
                Rule::in(['formation', 'experience', 'autre']),
            ],

            'delete_document_ids' => [
                'nullable',
                'array',
            ],

            'delete_document_ids.*' => [
                'integer',
                'distinct',
                'exists:documents,id',
            ],

            'documents_by_type' => [
                'nullable',
                'array',
            ],

            'documents_by_type.*' => [
                'nullable',
                'array',
            ],

            'documents_by_type.*.*' => $this->optionalDocumentFileRules(),

            'other_document_type' => [
                'nullable',
                'string',
                'max:255',
            ],
        ];
    }

    /**
     * Règles pour signaler une demande incomplète.
     */
    protected function dispenseRequestIncompleteRules(): array
    {
        return [
            'incomplete_reason' => [
                'required',
                'string',
            ],
        ];
    }

    /**
     * Règles pour prendre une décision.
     */
    protected function dispenseRequestDecisionRules(): array
    {
        return [
            'status' => [
                'required',
                Rule::in(['accepted', 'refused']),
            ],

            'decision_reason' => [
                'required',
                'string',
            ],
        ];
    }

    /**
     * Messages personnalisés.
     */
    protected function dispenseRequestValidationMessages(): array
    {
        return [
            'section_id.required' => 'Veuillez sélectionner une section.',
            'section_id.exists' => 'La section sélectionnée est invalide.',

            'course_id.required' => 'Veuillez sélectionner un cours.',
            'course_id.exists' => 'Le cours sélectionné est invalide.',

            'basis.required' => 'Veuillez sélectionner une base pour votre demande.',
            'basis.in' => 'La base sélectionnée est invalide.',

            'document_types.required' => 'Veuillez sélectionner au moins un type de document.',
            'document_types.min' => 'Veuillez sélectionner au moins un type de document.',
            'document_types.*.in' => 'Un type de document sélectionné est invalide.',
            'document_types.*.distinct' => 'Un type de document ne peut pas être sélectionné plusieurs fois.',

            'other_document_type.required' => 'Veuillez préciser le type de document.',
            'other_document_type.max' => 'Le nom du document ne peut pas dépasser 255 caractères.',

            'documents_by_type.required' => 'Veuillez ajouter les documents demandés.',
            'documents_by_type.*.required' => 'Veuillez ajouter au moins un fichier pour chaque type de document.',
            'documents_by_type.*.min' => 'Veuillez ajouter au moins un fichier pour chaque type de document.',

            'documents_by_type.*.*.required' => 'Veuillez sélectionner un fichier.',
            'documents_by_type.*.*.file' => 'Le fichier envoyé est invalide.',
            'documents_by_type.*.*.mimes' => 'Les fichiers doivent être au format PDF, JPG ou PNG.',
            'documents_by_type.*.*.max' => 'Chaque fichier ne peut pas dépasser 10 Mo.',

            'delete_document_ids.*.exists' => 'Un des documents sélectionnés est invalide.',
            'delete_document_ids.*.distinct' => 'Un document ne peut pas être sélectionné plusieurs fois.',

            'incomplete_reason.required' => 'Veuillez préciser les éléments manquants.',

            'status.required' => 'Veuillez sélectionner une décision.',
            'status.in' => 'La décision sélectionnée est invalide.',
            'decision_reason.required' => 'Veuillez expliquer votre décision.',
        ];
    }
}
