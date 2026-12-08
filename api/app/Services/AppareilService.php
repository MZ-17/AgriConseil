<?php

namespace App\Services;

use App\Models\Appareil;
use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

/** Connexion d'un téléphone : un appareil = un jeton Sanctum. */
class AppareilService
{
    /**
     * Enregistre (ou met à jour) l'appareil et lui donne un nouveau jeton ; l'ancien jeton de cet appareil est supprimé.
     *
     * @param  array{uuid: string, nom: string, plateforme: string, version_app?: ?string}  $donnees
     * @return array{0: Appareil, 1: string} l'appareil et le jeton en clair (montré une seule fois)
     */
    public function connecter(User $user, array $donnees): array
    {
        $appareil = Appareil::firstOrNew(['uuid' => $donnees['uuid']]);
        if ($appareil->token_id) {
            PersonalAccessToken::whereKey($appareil->token_id)->delete();
        }

        $jeton = $user->createToken('appareil:'.$donnees['uuid']);

        $appareil->fill([
            'user_id' => $user->id,            // un téléphone partagé passe au dernier compte connecté
            'token_id' => $jeton->accessToken->getKey(),
            'nom' => $donnees['nom'],
            'plateforme' => $donnees['plateforme'],
            'version_app' => $donnees['version_app'] ?? null,
            'revoque_at' => null,
        ])->save();

        return [$appareil, $jeton->plainTextToken];
    }

    /** Déconnexion volontaire depuis le téléphone. */
    public function deconnecter(PersonalAccessToken $jeton): void
    {
        Appareil::where('token_id', $jeton->getKey())->update(['token_id' => null]);
        $jeton->delete();
    }
}
