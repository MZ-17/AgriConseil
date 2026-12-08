<?php

namespace App\Enums;

/** Référentiel commun (annexe des documents d'architecture) : valeurs identiques en PHP, TypeScript et Dart. */
enum Agregateur: string
{
    case Notchpay = 'notchpay';
    case Cinetpay = 'cinetpay';

    /** Libellé affiché en français. */
    public function libelle(): string
    {
        return match ($this) {
            self::Notchpay => 'NotchPay',
            self::Cinetpay => 'CinetPay',
        };
    }

    /** @return list<string> toutes les valeurs, pour les règles de validation et les filtres. */
    public static function valeurs(): array
    {
        return array_column(self::cases(), 'value');
    }
}
