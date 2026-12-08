<?php

namespace App\Policies;

use App\Models\Parcelle;
use App\Models\Producteur;
use App\Models\User;
use App\Policies\Concerns\Perimetre;
use App\Services\PermissionService;
use Illuminate\Auth\Access\Response;

class ParcellePolicy
{
    use Perimetre;

    public function viewAny(User $user): bool
    {
        return PermissionService::peut($user, 'parcelles.voir');
    }

    public function view(User $user, Parcelle $parcelle): Response
    {
        return $this->verifier($user, $this->voitProducteur($user, $parcelle->producteur), 'parcelles.voir');
    }

    /** Relevé GPS : l'agent, pour un producteur qui lui est affecté. */
    public function create(User $user, Producteur $producteur): Response
    {
        return $this->verifier($user, $this->voitProducteur($user, $producteur), 'parcelles.creer');
    }

    public function update(User $user, Parcelle $parcelle): Response
    {
        return $this->verifier($user, $this->voitProducteur($user, $parcelle->producteur), 'parcelles.modifier');
    }

    public function delete(User $user, Parcelle $parcelle): Response
    {
        return $this->verifier($user, $this->voitProducteur($user, $parcelle->producteur), 'parcelles.modifier');
    }
}
