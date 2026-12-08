<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Role;
use App\Enums\TypeAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\AppareilResource;
use App\Http\Resources\MoiResource;
use App\Models\User;
use App\Services\AppareilService;
use App\Services\Journal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Connexion par mot de passe (administrateur, délégué, agent).
 * - Web : session par cookie (appeler d'abord GET /sanctum/csrf-cookie) ;
 * - Mobile : envoyer `appareil`, la réponse contient un jeton propre à ce téléphone.
 */
class AuthController extends Controller
{
    public function __construct(private readonly AppareilService $appareils) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $id = $request->validated('identifiant');
        $user = User::where(str_contains($id, '@') ? 'email' : 'telephone', $id)->first();

        // Même message si le compte n'existe pas ou si le mot de passe est faux (pas d'indice pour un attaquant).
        // Le producteur n'a pas de mot de passe : il se connecte par code SMS.
        if (! $user || $user->role === Role::Producteur || ! $user->password
            || ! Hash::check($request->validated('password'), $user->password)) {
            throw ValidationException::withMessages(['identifiant' => __('Identifiant ou mot de passe incorrect.')]);
        }
        if (! $user->actif) {
            return response()->json(['message' => __('Ce compte est désactivé.')], 403);
        }

        $token = null;
        $appareil = null;
        if ($request->filled('appareil')) {
            [$appareil, $token] = $this->appareils->connecter($user, $request->validated('appareil'));
        } elseif ($request->hasSession()) {
            Auth::guard('web')->login($user);
            $request->session()->regenerate();
        } else {
            throw ValidationException::withMessages(['appareil' => __("L'application mobile doit envoyer les informations de l'appareil.")]);
        }

        $user->forceFill(['derniere_connexion_at' => now()])->save();
        Journal::ecrire(TypeAction::Connexion, $user, ['canal' => $appareil ? 'mobile' : 'web'], $user->id);

        return response()->json(['data' => [
            'user' => new MoiResource($user),
            'token' => $token,
            'appareil' => $appareil ? new AppareilResource($appareil) : null,
        ]]);
    }

    public function logout(Request $request): Response
    {
        $user = $request->user();
        $jeton = $user->currentAccessToken();

        if ($jeton instanceof PersonalAccessToken) {
            $this->appareils->deconnecter($jeton);
        } else {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
        Journal::ecrire(TypeAction::Deconnexion, $user, [], $user->id);

        return response()->noContent();
    }
}
