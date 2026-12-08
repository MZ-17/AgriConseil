<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** PATCH /auth/me — langue, prénom, e-mail. Le rôle, le téléphone et l'arrondissement ne se changent pas ici. */
class ModifierMoiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'langue' => ['sometimes', 'in:fr,en'],
            'prenom' => ['sometimes', 'nullable', 'string', 'max:80'],
            'email' => ['sometimes', 'nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($this->user()->id)],
        ];
    }
}
