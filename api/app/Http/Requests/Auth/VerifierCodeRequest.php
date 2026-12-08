<?php

namespace App\Http\Requests\Auth;

/** POST /auth/code/verifier — code reçu + appareil (le producteur se connecte depuis le mobile). */
class VerifierCodeRequest extends DemanderCodeRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'code' => ['required', 'string', 'digits:6'],
            'appareil' => ['required', 'array'],
            'appareil.uuid' => ['required', 'uuid'],
            'appareil.nom' => ['required', 'string', 'max:100'],
            'appareil.plateforme' => ['required', 'in:android,ios'],
            'appareil.version_app' => ['nullable', 'string', 'max:20'],
        ];
    }
}
