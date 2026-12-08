<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** ZoneAgroecologique — table `zones_agroecologiques`. */
class ZoneAgroecologique extends Model
{
    protected $table = 'zones_agroecologiques';

    protected $fillable = [
        'code', 'nom_fr', 'nom_en', 'description',
    ];

    public function arrondissements(): HasMany
    {
        return $this->hasMany(Arrondissement::class, 'zone_agroecologique_id');
    }

    public function calendriersCulturaux(): HasMany
    {
        return $this->hasMany(CalendrierCultural::class, 'zone_agroecologique_id');
    }
}
