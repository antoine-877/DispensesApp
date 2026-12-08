<?php

namespace App\Concerns;

use App\Models\User;
use Illuminate\Validation\Rule;

trait UserValidationRules
{
    use ProfileValidationRules;
    use PasswordValidationRules;

    /**
     * Validation des filtres de la liste des utilisateurs.
     */
    protected function userIndexRules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'role' => [
                'nullable',
                Rule::in(['student', 'teacher', 'coordinator', 'admin']),
            ],
        ];
    }

    /**
     * Validation de la création d'un utilisateur par la coordinatrice.
     */
    protected function userStoreRules(): array
    {
        return [
            ...$this->profileRules(),
            ...$this->extraProfileRules(),

            'password' => $this->passwordRules(),

            'role' => [
                'required',
                Rule::in(['student', 'teacher']),
            ],

            'section_id' => [
                'nullable',
                'required_if:role,student',
                'integer',
                'exists:sections,id',
                'prohibited_unless:role,student',
            ],
        ];
    }

    /**
     * Validation de la modification d'un utilisateur par la coordinatrice.
     */
    protected function userUpdateRules(User $user): array
    {
        return [
            ...$this->profileRules($user->id),
            ...$this->extraProfileRules(),

            'role' => [
                'required',
                Rule::in(['student', 'teacher', 'coordinator']),
            ],

            'section_id' => [
                'nullable',
                'required_if:role,student',
                'integer',
                'exists:sections,id',
            ],
        ];
    }

    /**
     * Validation du changement de rôle par l'administrateur.
     */
    protected function adminUpdateRoleRules(): array
    {
        return [
            'role' => [
                'required',
                Rule::in(['coordinator', 'admin']),
            ],
        ];
    }

    /**
     * Messages personnalisés.
     */
    protected function userValidationMessages(): array
    {
        return [
            'first_name.required' => 'Veuillez saisir le prénom.',
            'last_name.required' => 'Veuillez saisir le nom.',
            'email.required' => 'Veuillez saisir une adresse e-mail.',
            'email.email' => 'Veuillez saisir une adresse e-mail valide.',
            'email.unique' => 'Cette adresse e-mail est déjà utilisée.',

            'password.required' => 'Veuillez saisir un mot de passe.',
            'password.confirmed' => 'Les mots de passe ne correspondent pas.',

            'role.required' => 'Veuillez sélectionner un rôle.',
            'role.in' => 'Le rôle sélectionné est invalide.',

            'section_id.required_if' => 'Veuillez sélectionner une section pour cet étudiant.',
            'section_id.exists' => 'La section sélectionnée est invalide.',
        ];
    }
}
