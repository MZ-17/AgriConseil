<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Producteur;
use App\Models\User;
use App\Policies\Concerns\Perimetre;
use App\Services\PermissionService;
use Illuminate\Auth\Access\Response;

class ProducteurPolicy
{
    use Perimetre;

    public function viewAny(User $user): bool
    {
        return PermissionService::peut($user, 'producteurs.voir') || $user->role === Role::Producteur;
    }

    public function view(User $user, Producteur $p): Response
    {
        return $this->verifier($user, $this->voitProducteur($user, $p),
            $user->role === Role::Producteur ? 'fiche.voir' : 'producteurs.voir');
    }

    public function create(User $user): bool
    {
        return PermissionService::peut($user, 'producteurs.creer');
    }

    public function update(User $user, Producteur $p): Response
    {
        return $this->verifier($user, $this->voitProducteur($user, $p), 'producteurs.modifier');
    }

    /** Masquer (suppression douce). */
    public function delete(User $user, Producteur $p): Response
    {
        return $this->verifier($user, $this->voitProducteur($user, $p), 'producteurs.masquer');
    }

    public function restore(User $user, Producteur $p): Response
    {
        return $this->verifier($user, $this->voitProducteur($user, $p), 'producteurs.restaurer');
    }

    public function valider(User $user, Producteur $p): Response
    {
        return $this->verifier($user, $this->voitProducteur($user, $p), 'producteurs.valider');
    }

    /** L'agent cible doit être actif et du même arrondissement que le producteur. */
    public function reaffecter(User $user, Producteur $p, ?User $agentCible = null): Response
    {
        $r = $this->verifier($user, $this->voitProducteur($user, $p), 'producteurs.reaffecter');
        if ($r->denied() || ! $agentCible) {
            return $r;
        }
        $arr = $p->village()->value('arrondissement_id');

        return $agentCible->role === Role::Agent && $agentCible->actif && $agentCible->arrondissement_id === $arr
            ? Response::allow()
            : Response::deny(__("L'agent choisi ne travaille pas dans l'arrondissement de ce producteur."));
    }
}
