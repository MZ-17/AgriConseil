<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;
use App\Services\PermissionService;
use Illuminate\Auth\Access\Response;

/**
 * Gestion des comptes : l'administrateur gère tous les comptes ;
 * le délégué gère seulement les agents de son arrondissement.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return PermissionService::peut($user, 'utilisateurs.gerer') || PermissionService::peut($user, 'agents.gerer');
    }

    public function view(User $user, User $cible): Response
    {
        if ($user->is($cible)) {
            return Response::allow();
        }

        return $this->gere($user, $cible) ? Response::allow() : Response::denyAsNotFound();
    }

    /** Création d'un compte de n'importe quel rôle (administrateur). */
    public function create(User $user): bool
    {
        return PermissionService::peut($user, 'utilisateurs.gerer');
    }

    /** Création d'un agent : l'administrateur, ou le délégué dans son arrondissement. */
    public function creerAgent(User $user, ?int $arrondissementId = null): bool
    {
        if (PermissionService::peut($user, 'utilisateurs.gerer')) {
            return true;
        }

        return PermissionService::peut($user, 'agents.gerer')
            && ($arrondissementId === null || $arrondissementId === $user->arrondissement_id);
    }

    public function update(User $user, User $cible): Response
    {
        return $this->gere($user, $cible) ? Response::allow() : Response::denyAsNotFound();
    }

    /** Masquer un compte ; personne ne peut se masquer lui-même. */
    public function delete(User $user, User $cible): Response
    {
        if ($user->is($cible)) {
            return Response::deny(__('Vous ne pouvez pas masquer votre propre compte.'));
        }

        return $this->gere($user, $cible) ? Response::allow() : Response::denyAsNotFound();
    }

    private function gere(User $user, User $cible): bool
    {
        if (PermissionService::peut($user, 'utilisateurs.gerer')) {
            return true;
        }

        return PermissionService::peut($user, 'agents.gerer')
            && $cible->role === Role::Agent
            && $cible->arrondissement_id === $user->arrondissement_id;
    }
}
