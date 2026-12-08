<?php

namespace App\Enums;

/** Référentiel commun (annexe des documents d'architecture) : valeurs identiques en PHP, TypeScript et Dart. */
enum StatutDistribution: string
{
    case EnAttentePaiement = 'en_attente_paiement';
    case Payee = 'payee';
    case Remise = 'remise';
    case Annulee = 'annulee';

    /** Libellé affiché en français. */
    public function libelle(): string
    {
        return match ($this) {
            self::EnAttentePaiement => 'En attente de paiement',
            self::Payee => 'Payée',
            self::Remise => 'Remise',
            self::Annulee => 'Annulée',
        };
    }

    /** @return list<string> toutes les valeurs, pour les règles de validation et les filtres. */
    public static function valeurs(): array
    {
        return array_column(self::cases(), 'value');
    }
}
