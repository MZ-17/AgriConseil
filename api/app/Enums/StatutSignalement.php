<?php

namespace App\Enums;

/** Référentiel commun (annexe des documents d'architecture) : valeurs identiques en PHP, TypeScript et Dart. */
enum StatutSignalement: string
{
    case Nouveau = 'nouveau';
    case EnCours = 'en_cours';
    case Diagnostique = 'diagnostique';
    case Clos = 'clos';

    /** Libellé affiché en français. */
    public function libelle(): string
    {
        return match ($this) {
            self::Nouveau => 'Nouveau',
            self::EnCours => 'En cours',
            self::Diagnostique => 'Diagnostiqué',
            self::Clos => 'Clos',
        };
    }

    /** @return list<string> toutes les valeurs, pour les règles de validation et les filtres. */
    public static function valeurs(): array
    {
        return array_column(self::cases(), 'value');
    }
}
