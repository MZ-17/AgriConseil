<?php

namespace App\Http\Requests\Auth;

use Illuminate\Validation\Rules\Password;

class ReinitialiserMotDePasseRequest extends MotDePasseOublieRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'code' => ['required', 'string', 'digits:6'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }
}
