<?php

namespace App\Policies;

use App\Enums\Role;
use App\Enums\StatutCampagneSms;
use App\Models\CampagneSms;
use App\Models\User;
use App\Services\PermissionService;
use Illuminate\Auth\Access\Response;

class CampagneSmsPolicy
{
    public function viewAny(User $user): bool
    {
        return PermissionService::peut($user, 'sms.campagnes');
    }

    public function view(User $user, CampagneSms $c): Response
    {
        return $this->dansPerimetre($user, $c) ? Response::allow() : Response::denyAsNotFound();
    }

    public function create(User $user): bool
    {
        return PermissionService::peut($user, 'sms.campagnes');
    }

    /** Grosses campagnes (au-delà du seuil) : l'administrateur seulement. */
    public function valider(User $user, CampagneSms $c): Response
    {
        if (! PermissionService::peut($user, 'sms.valider')) {
            return $this->dansPerimetre($user, $c) ? Response::deny() : Response::denyAsNotFound();
        }

        return $c->statut === StatutCampagneSms::EnAttenteValidation
            ? Response::allow() : Response::deny(__("Cette campagne n'attend pas de validation."));
    }

    /** L'administrateur, ou le délégué pour ses propres campagnes, tant qu'elles ne sont pas terminées. */
    public function annuler(User $user, CampagneSms $c): Response
    {
        if (! $this->dansPerimetre($user, $c)) {
            return Response::denyAsNotFound();
        }
        if ($user->role !== Role::Admin && $c->cree_par !== $user->id) {
            return Response::deny();
        }

        return in_array($c->statut, [StatutCampagneSms::Terminee, StatutCampagneSms::Annulee, StatutCampagneSms::Rejetee], true)
            ? Response::deny(__('Cette campagne ne peut plus être annulée.')) : Response::allow();
    }

    private function dansPerimetre(User $user, CampagneSms $c): bool
    {
        return match ($user->role) {
            Role::Admin => true,
            Role::Delegue => $c->arrondissement_id === $user->arrondissement_id,
            default => false,
        };
    }
}
