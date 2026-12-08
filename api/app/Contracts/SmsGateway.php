<?php

namespace App\Contracts;

/**
 * Envoi d'un SMS, quel que soit le fournisseur (pilote choisi par SMS_DRIVER : fake ou twilio).
 * Les contrôleurs et les jobs ne connaissent que cette interface.
 */
interface SmsGateway
{
    /**
     * @return array{id: ?string, statut: string, erreur: ?string} statut = envoye | echec
     */
    public function envoyer(string $telephone, string $message): array;
}
