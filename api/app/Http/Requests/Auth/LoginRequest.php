<?php

namespace App\Http\Requests\Auth;

use App\Support\Telephone;
use Illuminate\Foundation\Http\FormRequest;

/** POST /auth/login — téléphone ou e-mail + mot de passe ; `appareil` pour le mobile. */
class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $id = trim((string) $this->input('identifiant'));
        $this->merge(['identifiant' => str_contains($id, '@') ? mb_strtolower($id) : Telephone::normaliser($id)]);
    }

    public function rules(): array
    {
        return [
            'identifiant' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string', 'max:255'],
            'appareil' => ['nullable', 'array'],
            'appareil.uuid' => ['required_with:appareil', 'uuid'],
            'appareil.nom' => ['required_with:appareil', 'string', 'max:100'],
            'appareil.plateforme' => ['required_with:appareil', 'in:android,ios'],
            'appareil.version_app' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function attributes(): array
    {
        return ['identifiant' => __('identifiant'), 'password' => __('mot de passe'), 'appareil' => __('appareil')];
    }
}
