<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ChangerMotDePasseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'mot_de_passe_actuel' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', 'different:mot_de_passe_actuel', Password::min(8)->letters()->numbers()],
        ];
    }

    public function attributes(): array
    {
        return ['mot_de_passe_actuel' => __('mot de passe actuel'), 'password' => __('nouveau mot de passe')];
    }
}
