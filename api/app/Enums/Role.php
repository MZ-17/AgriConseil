<?php

namespace App\Enums;

/** Référentiel commun (annexe des documents d'architecture) : valeurs identiques en PHP, TypeScript et Dart. */
enum Role: string
{
    case Admin = 'admin';
    case Delegue = 'delegue';
    case Agent = 'agent';
    case Producteur = 'producteur';

    /** Libellé affiché en français. */
    public function libelle(): string
    {
        return match ($this) {
            self::Admin => 'Administrateur',
            self::Delegue => 'Délégué',
            self::Agent => 'Agent',
            self::Producteur => 'Producteur',
        };
    }

    /** @return list<string> toutes les valeurs, pour les règles de validation et les filtres. */
    public static function valeurs(): array
    {
        return array_column(self::cases(), 'value');
    }
}
