<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\MotDePasseOublieRequest;
use App\Http\Requests\Auth\ReinitialiserMotDePasseRequest;
use App\Models\Appareil;
use App\Models\User;
use App\Services\CodeVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

/**
 * Mot de passe oublié (administrateur, délégué, agent) : un code est envoyé par SMS au téléphone du compte,
 * même si l'identifiant saisi est l'e-mail.
 */
class MotDePasseController extends Controller
{
    public function __construct(private readonly CodeVerificationService $codes) {}

    public function oublie(MotDePasseOublieRequest $request): JsonResponse
    {
        $user = $this->trouver($request->validated('identifiant'));
        if ($user) {
            $this->codes->envoyer($user->telephone, 'reinitialisation', $user->langue->value);
        }

        return response()->json(['message' => __('Si ce compte existe, un code de réinitialisation a été envoyé par SMS.')], 202);
    }

    public function reinitialiser(ReinitialiserMotDePasseRequest $request): JsonResponse
    {
        $user = $this->trouver($request->validated('identifiant'));
        if (! $user || ! $this->codes->verifier($user->telephone, $request->validated('code'), 'reinitialisation')) {
            throw ValidationException::withMessages(['code' => __('Code invalide ou expiré.')]);
        }

        $user->update(['password' => $request->validated('password')]);
        $user->tokens()->delete();   // toutes les sessions mobiles sont fermées
        Appareil::where('user_id', $user->id)->update(['token_id' => null]);

        return response()->json(['message' => __('Mot de passe modifié. Connectez-vous avec le nouveau mot de passe.')]);
    }

    private function trouver(string $identifiant): ?User
    {
        return User::where(str_contains($identifiant, '@') ? 'email' : 'telephone', $identifiant)
            ->where('role', '!=', Role::Producteur)->where('actif', true)->first();
    }
}
