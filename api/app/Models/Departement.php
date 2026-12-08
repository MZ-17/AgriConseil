<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Departement — table `departements`. */
class Departement extends Model
{
    protected $table = 'departements';

    protected $fillable = [
        'region_id', 'nom',
    ];

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'region_id');
    }

    public function arrondissements(): HasMany
    {
        return $this->hasMany(Arrondissement::class, 'departement_id');
    }
}
