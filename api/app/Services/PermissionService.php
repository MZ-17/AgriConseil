<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\User;

/**
 * Ce que chaque rôle a le droit de faire (sans tenir compte du périmètre, vérifié par les Policies).
 * Renvoyé au web et au mobile dans GET /auth/me pour afficher ou cacher les boutons.
 * Chaque permission est aussi une Gate : Gate::allows('sms.conseil').
 */
class PermissionService
{
    public const PAR_ROLE = [
        'admin' => [
            'utilisateurs.gerer', 'agents.gerer', 'territoire.gerer', 'referentiels.gerer', 'dotations.gerer',
            'producteurs.voir', 'producteurs.creer', 'producteurs.modifier', 'producteurs.masquer',
            'producteurs.restaurer', 'producteurs.valider', 'producteurs.reaffecter',
            'parcelles.voir', 'parcelles.modifier', 'distributions.voir', 'distributions.annuler',
            'signalements.voir', 'signalements.diagnostiquer', 'signalements.clore',
            'sms.campagnes', 'sms.valider', 'sms.modeles', 'journal.voir', 'appareils.revoquer',
            'parametres.gerer', 'statistiques.voir', 'exports',
        ],
        'delegue' => [
            'agents.gerer',
            'producteurs.voir', 'producteurs.creer', 'producteurs.modifier', 'producteurs.masquer',
            'producteurs.restaurer', 'producteurs.valider', 'producteurs.reaffecter',
            'parcelles.voir', 'parcelles.modifier', 'distributions.voir', 'distributions.annuler',
            'signalements.voir', 'signalements.diagnostiquer', 'signalements.clore',
            'sms.campagnes', 'appareils.revoquer', 'statistiques.voir', 'exports',
        ],
        'agent' => [
            'producteurs.voir', 'producteurs.creer', 'producteurs.modifier', 'producteurs.masquer',
            'parcelles.voir', 'parcelles.creer', 'parcelles.modifier',
            'distributions.voir', 'distributions.creer', 'distributions.encaisser', 'distributions.remettre',
            'distributions.annuler', 'distributions.payer',
            'signalements.voir', 'signalements.creer', 'signalements.diagnostiquer', 'signalements.clore',
            'sms.conseil', 'statistiques.voir', 'exports',
        ],
        'producteur' => [
            'fiche.voir', 'parcelles.voir', 'distributions.voir', 'distributions.payer',
            'signalements.voir', 'signalements.creer',
        ],
    ];

    /** @return list<string> */
    public static function pour(User $user): array
    {
        return self::PAR_ROLE[$user->role->value] ?? [];
    }

    public static function peut(User $user, string $permission): bool
    {
        return $user->actif && in_array($permission, self::pour($user), true);
    }

    /** @return list<string> toutes les permissions connues */
    public static function toutes(): array
    {
        return array_values(array_unique(array_merge(...array_values(self::PAR_ROLE))));
    }

    public static function role(User $user, Role ...$roles): bool
    {
        return in_array($user->role, $roles, true);
    }
}
