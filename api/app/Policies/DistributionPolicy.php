<?php

namespace App\Policies;

use App\Enums\StatutDistribution;
use App\Models\Distribution;
use App\Models\Producteur;
use App\Models\User;
use App\Policies\Concerns\Perimetre;
use App\Services\PermissionService;
use Illuminate\Auth\Access\Response;

class DistributionPolicy
{
    use Perimetre;

    public function viewAny(User $user): bool
    {
        return PermissionService::peut($user, 'distributions.voir');
    }

    public function view(User $user, Distribution $d): Response
    {
        return $this->verifier($user, $this->voitProducteur($user, $d->producteur), 'distributions.voir');
    }

    public function create(User $user, Producteur $producteur): Response
    {
        return $this->verifier($user, $this->voitProducteur($user, $producteur), 'distributions.creer');
    }

    /** Modifiable tant qu'elle n'est pas payée. */
    public function update(User $user, Distribution $d): Response
    {
        $r = $this->verifier($user, $this->voitProducteur($user, $d->producteur), 'distributions.creer');

        return $r->allowed() && $d->statut !== StatutDistribution::EnAttentePaiement
            ? Response::deny(__('Ce bon ne peut plus être modifié.')) : $r;
    }

    public function annuler(User $user, Distribution $d): Response
    {
        $r = $this->verifier($user, $this->voitProducteur($user, $d->producteur), 'distributions.annuler');

        return $r->allowed() && $d->statut !== StatutDistribution::EnAttentePaiement
            ? Response::deny(__('Un bon payé ne peut pas être annulé.')) : $r;
    }

    public function encaisser(User $user, Distribution $d): Response
    {
        $r = $this->verifier($user, $this->voitProducteur($user, $d->producteur), 'distributions.encaisser');

        return $r->allowed() && $d->statut !== StatutDistribution::EnAttentePaiement
            ? Response::deny(__('Ce bon est déjà payé ou annulé.')) : $r;
    }

    /** Paiement Orange Money : le producteur pour ses bons, ou l'agent pour lui. */
    public function payer(User $user, Distribution $d): Response
    {
        $r = $this->verifier($user, $this->voitProducteur($user, $d->producteur), 'distributions.payer');

        return $r->allowed() && $d->statut !== StatutDistribution::EnAttentePaiement
            ? Response::deny(__('Ce bon est déjà payé ou annulé.')) : $r;
    }

    public function remettre(User $user, Distribution $d): Response
    {
        $r = $this->verifier($user, $this->voitProducteur($user, $d->producteur), 'distributions.remettre');

        return $r->allowed() && $d->statut !== StatutDistribution::Payee
            ? Response::deny(__("Le bon doit être payé avant la remise des intrants.")) : $r;
    }
}
