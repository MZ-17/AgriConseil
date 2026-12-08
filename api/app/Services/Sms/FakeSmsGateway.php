<?php

namespace App\Services\Sms;

use App\Contracts\SmsGateway;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Développement et tests : n'envoie rien, écrit le SMS dans storage/logs/laravel.log. */
class FakeSmsGateway implements SmsGateway
{
    /** @var list<array{telephone: string, message: string}> SMS « envoyés » pendant la requête (utile dans les tests) */
    public array $envoyes = [];

    public function envoyer(string $telephone, string $message): array
    {
        $this->envoyes[] = ['telephone' => $telephone, 'message' => $message];
        Log::info("[SMS fake] à {$telephone} : {$message}");

        return ['id' => 'FAKE-'.Str::upper(Str::random(10)), 'statut' => 'envoye', 'erreur' => null];
    }

    public function dernierPour(string $telephone): ?string
    {
        foreach (array_reverse($this->envoyes) as $sms) {
            if ($sms['telephone'] === $telephone) {
                return $sms['message'];
            }
        }

        return null;
    }
}
