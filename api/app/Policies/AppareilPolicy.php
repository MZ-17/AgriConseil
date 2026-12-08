<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Appareil;
use App\Models\User;
use App\Services\PermissionService;
use Illuminate\Auth\Access\Response;

class AppareilPolicy
{
    /** Révoquer un téléphone (perdu, volé, agent parti) : l'administrateur, ou le délégué pour ses agents. */
    public function revoquer(User $user, Appareil $appareil): Response
    {
        $proprietaire = $appareil->user;
        if (PermissionService::peut($user, 'appareils.revoquer')) {
            if ($user->role === Role::Admin) {
                return Response::allow();
            }
            if ($proprietaire && $proprietaire->role === Role::Agent && $proprietaire->arrondissement_id === $user->arrondissement_id) {
                return Response::allow();
            }
        }

        return Response::denyAsNotFound();
    }

    /** Mettre à jour le jeton de notification : seulement son propre appareil. */
    public function update(User $user, Appareil $appareil): Response
    {
        return $appareil->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }
}
