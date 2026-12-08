<?php

namespace App\Enums;

/** Référentiel commun (annexe des documents d'architecture) : valeurs identiques en PHP, TypeScript et Dart. */
enum StatutPaiement: string
{
    case Initie = 'initie';
    case EnAttente = 'en_attente';
    case Reussi = 'reussi';
    case Echoue = 'echoue';
    case Expire = 'expire';

    /** Libellé affiché en français. */
    public function libelle(): string
    {
        return match ($this) {
            self::Initie => 'Initié',
            self::EnAttente => 'En attente',
            self::Reussi => 'Réussi',
            self::Echoue => 'Échoué',
            self::Expire => 'Expiré',
        };
    }

    /** @return list<string> toutes les valeurs, pour les règles de validation et les filtres. */
    public static function valeurs(): array
    {
        return array_column(self::cases(), 'value');
    }
}
