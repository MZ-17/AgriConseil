<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Role;
use App\Enums\StatutFiche;
use App\Enums\TypeAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\DemanderCodeRequest;
use App\Http\Requests\Auth\VerifierCodeRequest;
use App\Http\Resources\AppareilResource;
use App\Http\Resources\MoiResource;
use App\Models\Producteur;
use App\Models\User;
use App\Services\AppareilService;
use App\Services\CodeVerificationService;
use App\Services\Journal;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Connexion du producteur par code SMS (pas de mot de passe).
 * Si le producteur n'a pas encore de compte, il est créé à la première connexion,
 * à condition qu'une seule fiche validée corresponde à ce numéro.
 */
class CodeSmsController extends Controller
{
    public function __construct(
        private readonly CodeVerificationService $codes,
        private readonly AppareilService $appareils,
    ) {}

    public function demander(DemanderCodeRequest $request): JsonResponse
    {
        $tel = $request->validated('telephone');
        [$compte, $fiche] = $this->trouver($tel);

        if ($compte || $fiche) {
            $langue = ($compte?->langue ?? $fiche?->langue)?->value ?? 'fr';
            $this->codes->envoyer($tel, 'connexion', $langue);
        }

        // Même réponse dans tous les cas : on ne révèle pas si le numéro est connu.
        return response()->json(['message' => __('Si ce numéro est enregistré, un code vient de lui être envoyé par SMS.')], 202);
    }

    public function verifier(VerifierCodeRequest $request): JsonResponse
    {
        $tel = $request->validated('telephone');
        if (! $this->codes->verifier($tel, $request->validated('code'), 'connexion')) {
            throw ValidationException::withMessages(['code' => __('Code invalide ou expiré.')]);
        }

        [$compte, $fiche] = $this->trouver($tel);
        if (! $compte && ! $fiche) {
            throw ValidationException::withMessages(['code' => __('Code invalide ou expiré.')]);
        }
        if ($compte && ! $compte->actif) {
            return response()->json(['message' => __('Ce compte est désactivé.')], 403);
        }

        $compte ??= DB::transaction(function () use ($fiche) {
            $u = User::create([
                'nom' => $fiche->nom, 'prenom' => $fiche->prenom, 'telephone' => $fiche->telephone,
                'role' => Role::Producteur, 'langue' => $fiche->langue, 'actif' => true,
            ]);
            $fiche->update(['user_id' => $u->id]);

            return $u;
        });

        [$appareil, $token] = $this->appareils->connecter($compte, $request->validated('appareil'));
        $compte->forceFill(['derniere_connexion_at' => now()])->save();
        Journal::ecrire(TypeAction::Connexion, $compte, ['canal' => 'code_sms'], $compte->id);

        return response()->json(['data' => [
            'user' => new MoiResource($compte),
            'token' => $token,
            'appareil' => new AppareilResource($appareil),
        ]]);
    }

    /**
     * @return array{0: ?User, 1: ?Producteur} le compte producteur existant, sinon la fiche qui permettra de le créer
     */
    private function trouver(string $tel): array
    {
        $compte = User::where('telephone', $tel)->first();
        if ($compte) {
            return [$compte->role === Role::Producteur ? $compte : null, null];
        }

        $fiches = Producteur::where('telephone', $tel)->whereNull('user_id')->where('statut', StatutFiche::Valide)->limit(2)->get();

        return [null, $fiches->count() === 1 ? $fiches->first() : null];
    }
}
