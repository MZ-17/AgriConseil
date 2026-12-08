<?php

namespace App\Policies;

use App\Enums\Role;
use App\Enums\StatutSignalement;
use App\Models\Producteur;
use App\Models\SignalementMaladie;
use App\Models\User;
use App\Policies\Concerns\Perimetre;
use App\Services\PermissionService;
use Illuminate\Auth\Access\Response;

class SignalementMaladiePolicy
{
    use Perimetre;

    public function viewAny(User $user): bool
    {
        return PermissionService::peut($user, 'signalements.voir');
    }

    public function view(User $user, SignalementMaladie $s): Response
    {
        return $this->verifier($user, $this->voitProducteur($user, $s->producteur), 'signalements.voir');
    }

    /** Le producteur pour lui-même, l'agent pour ses producteurs. */
    public function create(User $user, Producteur $producteur): Response
    {
        return $this->verifier($user, $this->voitProducteur($user, $producteur), 'signalements.creer');
    }

    /** L'agent du producteur ; le délégué seulement quand le signalement est escaladé (48 h sans prise en charge). */
    public function diagnostiquer(User $user, SignalementMaladie $s): Response
    {
        $r = $this->verifier($user, $this->voitProducteur($user, $s->producteur), 'signalements.diagnostiquer');
        if ($r->denied()) {
            return $r;
        }
        if ($user->role === Role::Delegue && $s->escalade_at === null) {
            return Response::deny(__("Le délégué intervient seulement sur un signalement escaladé."));
        }
        if (in_array($s->statut, [StatutSignalement::Diagnostique, StatutSignalement::Clos], true)) {
            return Response::deny(__('Ce signalement a déjà un diagnostic.'));
        }

        return $r;
    }

    public function priseEnCharge(User $user, SignalementMaladie $s): Response
    {
        $r = $this->diagnostiquer($user, $s);

        return $r->allowed() && $s->statut !== StatutSignalement::Nouveau
            ? Response::deny(__('Ce signalement est déjà pris en charge.')) : $r;
    }

    public function clore(User $user, SignalementMaladie $s): Response
    {
        return $this->verifier($user, $this->voitProducteur($user, $s->producteur), 'signalements.clore');
    }
}
