<?php

namespace App\Http\Resources;

use App\Enums\Role;
use App\Services\PermissionService;
use Illuminate\Http\Request;

/** Schéma « Moi » : le compte connecté + son périmètre et ses permissions (GET /auth/me). */
class MoiResource extends UserResource
{
    public function toArray(Request $request): array
    {
        $this->resource->loadMissing('arrondissement', 'villages', 'producteur');
        $arr = $this->arrondissement;

        return parent::toArray($request) + [
            'perimetre' => [
                'arrondissement' => $arr ? [
                    'id' => $arr->id, 'code' => $arr->code, 'nom' => $arr->nom,
                    'zone_agroecologique_id' => $arr->zone_agroecologique_id,
                ] : null,
                'village_ids' => $this->role === Role::Agent ? $this->villages->pluck('id')->values() : [],
                'producteur_uuid' => $this->role === Role::Producteur ? $this->producteur?->uuid : null,
                'permissions' => PermissionService::pour($this->resource),
            ],
        ];
    }
}
