<?php

namespace App\Enums;

/** Référentiel commun (annexe des documents d'architecture) : valeurs identiques en PHP, TypeScript et Dart. */
enum StatutSync: string
{
    case Appliquee = 'appliquee';
    case Conflit = 'conflit';
    case Refusee = 'refusee';

    /** Libellé affiché en français. */
    public function libelle(): string
    {
        return match ($this) {
            self::Appliquee => 'Appliquée',
            self::Conflit => 'Conflit',
            self::Refusee => 'Refusée',
        };
    }

    /** @return list<string> toutes les valeurs, pour les règles de validation et les filtres. */
    public static function valeurs(): array
    {
        return array_column(self::cases(), 'value');
    }
}
