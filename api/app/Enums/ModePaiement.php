<?php

namespace App\Enums;

/** Référentiel commun (annexe des documents d'architecture) : valeurs identiques en PHP, TypeScript et Dart. */
enum ModePaiement: string
{
    case OrangeMoney = 'orange_money';
    case Especes = 'especes';

    /** Libellé affiché en français. */
    public function libelle(): string
    {
        return match ($this) {
            self::OrangeMoney => 'Orange Money',
            self::Especes => 'Espèces',
        };
    }

    /** @return list<string> toutes les valeurs, pour les règles de validation et les filtres. */
    public static function valeurs(): array
    {
        return array_column(self::cases(), 'value');
    }
}
