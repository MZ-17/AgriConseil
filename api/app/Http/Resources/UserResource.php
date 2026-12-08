<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Schéma « User » du contrat OpenAPI. Jamais l'id interne : l'uuid. */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'nom' => $this->nom,
            'prenom' => $this->prenom,
            'telephone' => $this->telephone,
            'email' => $this->email,
            'role' => $this->role->value,
            'langue' => $this->langue->value,
            'actif' => $this->actif,
            'arrondissement' => $this->whenLoaded('arrondissement', fn () => $this->arrondissement
                ? ['id' => $this->arrondissement->id, 'nom' => $this->arrondissement->nom] : null),
            'derniere_connexion_at' => $this->derniere_connexion_at?->toIso8601ZuluString(),
            'created_at' => $this->created_at?->toIso8601ZuluString(),
        ];
    }
}
