<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Intrant (catalogue) — table `intrants`. */
class Intrant extends Model
{
    protected $table = 'intrants';

    protected $fillable = [
        'code', 'nom_fr', 'nom_en', 'type', 'unite', 'prix_unitaire_fcfa', 'prix_subventionne_fcfa',
        'plafond_par_ha', 'actif',
    ];

    protected function casts(): array
    {
        return [
            'plafond_par_ha' => 'decimal:2',
            'actif' => 'boolean',
        ];
    }

    public function dotations(): HasMany
    {
        return $this->hasMany(Dotation::class, 'intrant_id');
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(DistributionIntrant::class, 'intrant_id');
    }
}
