<?php

namespace App\Enums;

/** Référentiel commun (annexe des documents d'architecture) : valeurs identiques en PHP, TypeScript et Dart. */
enum StatutCampagneSms: string
{
    case Brouillon = 'brouillon';
    case EnAttenteValidation = 'en_attente_validation';
    case Planifiee = 'planifiee';
    case EnCours = 'en_cours';
    case Terminee = 'terminee';
    case Rejetee = 'rejetee';
    case Annulee = 'annulee';

    /** Libellé affiché en français. */
    public function libelle(): string
    {
        return match ($this) {
            self::Brouillon => 'Brouillon',
            self::EnAttenteValidation => 'En attente de validation',
            self::Planifiee => 'Planifiée',
            self::EnCours => 'En cours',
            self::Terminee => 'Terminée',
            self::Rejetee => 'Rejetée',
            self::Annulee => 'Annulée',
        };
    }

    /** @return list<string> toutes les valeurs, pour les règles de validation et les filtres. */
    public static function valeurs(): array
    {
        return array_column(self::cases(), 'value');
    }
}
