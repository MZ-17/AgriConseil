<?php

namespace App\Policies\Concerns;

use App\Enums\Role;
use App\Models\Producteur;
use App\Models\User;
use App\Services\PermissionService;
use Illuminate\Auth\Access\Response;

/**
 * Règles de périmètre communes aux Policies.
 * Hors périmètre → 404 (on ne révèle pas que l'objet existe) ; dans le périmètre mais sans le droit → 403.
 */
trait Perimetre
{
    /** Le producteur fait-il partie du périmètre de l'utilisateur ? */
    protected function voitProducteur(User $user, ?Producteur $p): bool
    {
        if (! $p) {
            return false;
        }

        return match ($user->role) {
            Role::Admin => true,
            Role::Delegue => $p->village()->value('arrondissement_id') === $user->arrondissement_id,
            Role::Agent => $p->agent_id === $user->id,
            Role::Producteur => $p->user_id === $user->id,
        };
    }

    /** 404 si hors périmètre, 403 si la permission manque, sinon autorisé. */
    protected function verifier(User $user, bool $dansPerimetre, string $permission): Response
    {
        if (! $dansPerimetre) {
            return Response::denyAsNotFound();
        }

        return PermissionService::peut($user, $permission) ? Response::allow() : Response::deny();
    }
}
