<?php

namespace App\Enums;

/** Référentiel commun (annexe des documents d'architecture) : valeurs identiques en PHP, TypeScript et Dart. */
enum TypeAction: string
{
    case Creation = 'creation';
    case Modification = 'modification';
    case Masquage = 'masquage';
    case Restauration = 'restauration';
    case Reaffectation = 'reaffectation';
    case Connexion = 'connexion';
    case Deconnexion = 'deconnexion';
    case Export = 'export';
    case EnvoiSms = 'envoi_sms';
    case Paiement = 'paiement';
    case Revocation = 'revocation';

    /** Libellé affiché en français. */
    public function libelle(): string
    {
        return match ($this) {
            self::Creation => 'Création',
            self::Modification => 'Modification',
            self::Masquage => 'Masquage',
            self::Restauration => 'Restauration',
            self::Reaffectation => 'Réaffectation',
            self::Connexion => 'Connexion',
            self::Deconnexion => 'Déconnexion',
            self::Export => 'Export',
            self::EnvoiSms => 'Envoi de SMS',
            self::Paiement => 'Paiement',
            self::Revocation => 'Révocation',
        };
    }

    /** @return list<string> toutes les valeurs, pour les règles de validation et les filtres. */
    public static function valeurs(): array
    {
        return array_column(self::cases(), 'value');
    }
}
