<?php

namespace App\Services\Sms;

use App\Contracts\SmsGateway;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Twilio (compte d'essai pour la démo) : SMS envoyés seulement aux numéros vérifiés dans la console Twilio.
 * Les accusés de réception arrivent sur POST /api/v1/webhooks/sms.
 */
class TwilioSmsGateway implements SmsGateway
{
    public function __construct(
        private readonly string $sid,
        private readonly string $token,
        private readonly string $from,
        private readonly ?string $callbackUrl = null,
    ) {}

    public function envoyer(string $telephone, string $message): array
    {
        try {
            $reponse = Http::asForm()->withBasicAuth($this->sid, $this->token)->timeout(15)
                ->post("https://api.twilio.com/2010-04-01/Accounts/{$this->sid}/Messages.json", array_filter([
                    'To' => $telephone, 'From' => $this->from, 'Body' => $message,
                    'StatusCallback' => $this->callbackUrl,
                ]));
            if ($reponse->successful()) {
                return ['id' => $reponse->json('sid'), 'statut' => 'envoye', 'erreur' => null];
            }

            return ['id' => null, 'statut' => 'echec', 'erreur' => $reponse->json('message') ?? 'Erreur Twilio '.$reponse->status()];
        } catch (Throwable $e) {
            return ['id' => null, 'statut' => 'echec', 'erreur' => $e->getMessage()];
        }
    }
}
