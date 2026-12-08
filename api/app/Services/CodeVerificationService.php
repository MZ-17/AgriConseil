<?php

namespace App\Services;

use App\Contracts\SmsGateway;
use App\Models\CodeVerification;
use App\Models\ModeleSms;
use App\Models\SmsLog;
use App\Support\Telephone;
use Illuminate\Support\Facades\Hash;

/**
 * Codes à 6 chiffres envoyés par SMS : connexion du producteur et réinitialisation du mot de passe.
 * Le code n'est jamais stocké en clair (code_hash) ni écrit dans sms_logs.
 */
class CodeVerificationService
{
    public function __construct(private readonly SmsGateway $sms) {}

    /** Crée un nouveau code (les précédents du même objet sont annulés) et l'envoie par SMS. */
    public function envoyer(string $telephone, string $objet, string $langue = 'fr'): void
    {
        CodeVerification::where('telephone', $telephone)->where('objet', $objet)->whereNull('utilise_at')
            ->update(['utilise_at' => now()]);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        CodeVerification::create([
            'telephone' => $telephone, 'code_hash' => Hash::make($code), 'objet' => $objet, 'tentatives' => 0,
            'expire_at' => now()->addMinutes(config('agriconseil.auth.code_validite_minutes')),
        ]);

        $modele = ModeleSms::where('code', 'CODE_CONNEXION')->where('actif', true)->first();
        $gabarit = $modele ? ($langue === 'en' ? $modele->contenu_en : $modele->contenu_fr)
            : 'AgriConseil: votre code est {code}. Il expire dans 10 minutes.';

        $resultat = $this->sms->envoyer($telephone, str_replace('{code}', $code, $gabarit));

        SmsLog::create([
            'telephone' => $telephone, 'langue' => $langue,
            'contenu' => str_replace('{code}', '••••••', $gabarit), 'nb_segments' => 1,
            'statut' => $resultat['statut'], 'fournisseur_message_id' => $resultat['id'], 'tentatives' => 1,
            'erreur' => $resultat['erreur'], 'envoye_at' => $resultat['statut'] === 'envoye' ? now() : null,
        ]);
    }

    /** Vrai si le code est bon (il est alors consommé). Chaque erreur compte ; au-delà du maximum, le code est annulé. */
    public function verifier(string $telephone, string $code, string $objet): bool
    {
        $cv = CodeVerification::where('telephone', $telephone)->where('objet', $objet)
            ->whereNull('utilise_at')->where('expire_at', '>', now())->latest('id')->first();
        if (! $cv) {
            return false;
        }
        $max = (int) config('agriconseil.auth.code_tentatives_max');
        if ($cv->tentatives >= $max) {
            $cv->update(['utilise_at' => now()]);

            return false;
        }
        if (! Hash::check($code, $cv->code_hash)) {
            $cv->tentatives++;
            if ($cv->tentatives >= $max) {
                $cv->utilise_at = now();
            }
            $cv->save();

            return false;
        }
        $cv->update(['utilise_at' => now()]);

        return true;
    }

    public static function telephoneValide(?string $telephone): bool
    {
        return Telephone::estValide($telephone);
    }
}
