<?php

namespace App\Enums;

/** Référentiel commun (annexe des documents d'architecture) : valeurs identiques en PHP, TypeScript et Dart. */
enum CodeErreur: string
{
    case VersionConflit = 'VERSION_CONFLIT';
    case ProducteurReaffecte = 'PRODUCTEUR_REAFFECTE';
    case SessionRevoquee = 'SESSION_REVOQUEE';

    /** Libellé affiché en français. */
    public function libelle(): string
    {
        return match ($this) {
            self::VersionConflit => 'Version en conflit',
            self::ProducteurReaffecte => 'Producteur réaffecté',
            self::SessionRevoquee => 'Session révoquée',
        };
    }

    /** @return list<string> toutes les valeurs, pour les règles de validation et les filtres. */
    public static function valeurs(): array
    {
        return array_column(self::cases(), 'value');
    }
}
