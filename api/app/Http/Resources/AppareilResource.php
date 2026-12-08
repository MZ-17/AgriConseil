<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AppareilResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'nom' => $this->nom,
            'plateforme' => $this->plateforme->value,
            'version_app' => $this->version_app,
            'user' => $this->whenLoaded('user', fn () => [
                'uuid' => $this->user->uuid, 'nom' => $this->user->nom, 'prenom' => $this->user->prenom,
                'role' => $this->user->role->value, 'telephone' => $this->user->telephone,
            ]),
            'derniere_synchro_at' => $this->derniere_synchro_at?->toIso8601ZuluString(),
            'revoque_at' => $this->revoque_at?->toIso8601ZuluString(),
            'created_at' => $this->created_at?->toIso8601ZuluString(),
        ];
    }
}
