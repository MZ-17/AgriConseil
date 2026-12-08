<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangerMotDePasseRequest;
use App\Http\Requests\Auth\ModifierMoiRequest;
use App\Http\Resources\MoiResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class MoiController extends Controller
{
    public function show(Request $request): MoiResource
    {
        return new MoiResource($request->user());
    }

    public function update(ModifierMoiRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->update($request->validated());

        return (new MoiResource($user))->additional(['message' => __('Profil mis à jour.')])->response();
    }

    /** Change le mot de passe et ferme les autres sessions mobiles (pas celle en cours). */
    public function motDePasse(ChangerMotDePasseRequest $request): Response|JsonResponse
    {
        $user = $request->user();
        if ($user->role === Role::Producteur) {
            return response()->json(['message' => __('Le producteur se connecte par code SMS.')], 403);
        }
        if (! Hash::check($request->validated('mot_de_passe_actuel'), $user->password)) {
            throw ValidationException::withMessages(['mot_de_passe_actuel' => __('Le mot de passe actuel est incorrect.')]);
        }

        $user->update(['password' => $request->validated('password')]);
        $courant = $user->currentAccessToken();
        $user->tokens()->when($courant instanceof PersonalAccessToken, fn ($q) => $q->whereKeyNot($courant->getKey()))->delete();

        return response()->noContent();
    }
}
