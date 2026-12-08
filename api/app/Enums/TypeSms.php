<?php

namespace App\Enums;

/** Référentiel commun (annexe des documents d'architecture) : valeurs identiques en PHP, TypeScript et Dart. */
enum TypeSms: string
{
    case Conseil = 'conseil';
    case Meteo = 'meteo';
    case Phytosanitaire = 'phytosanitaire';
    case Diagnostic = 'diagnostic';
    case Systeme = 'systeme';

    /** Libellé affiché en français. */
    public function libelle(): string
    {
        return match ($this) {
            self::Conseil => 'Conseil',
            self::Meteo => 'Météo',
            self::Phytosanitaire => 'Phytosanitaire',
            self::Diagnostic => 'Diagnostic',
            self::Systeme => 'Système',
        };
    }

    /** @return list<string> toutes les valeurs, pour les règles de validation et les filtres. */
    public static function valeurs(): array
    {
        return array_column(self::cases(), 'value');
    }
}
