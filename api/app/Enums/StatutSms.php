<?php

namespace App\Enums;

/** Référentiel commun (annexe des documents d'architecture) : valeurs identiques en PHP, TypeScript et Dart. */
enum StatutSms: string
{
    case EnAttente = 'en_attente';
    case Envoye = 'envoye';
    case Delivre = 'delivre';
    case Echec = 'echec';

    /** Libellé affiché en français. */
    public function libelle(): string
    {
        return match ($this) {
            self::EnAttente => 'En attente',
            self::Envoye => 'Envoyé',
            self::Delivre => 'Délivré',
            self::Echec => 'Échec',
        };
    }

    /** @return list<string> toutes les valeurs, pour les règles de validation et les filtres. */
    public static function valeurs(): array
    {
        return array_column(self::cases(), 'value');
    }
}
