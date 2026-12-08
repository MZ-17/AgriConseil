<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** CampagneAgricole — table `campagnes_agricoles`. */
class CampagneAgricole extends Model
{
    protected $table = 'campagnes_agricoles';

    protected $fillable = [
        'libelle', 'annee', 'saison', 'date_debut', 'date_fin', 'active',
    ];

    protected function casts(): array
    {
        return [
            'date_debut' => 'date',
            'date_fin' => 'date',
            'active' => 'boolean',
        ];
    }

    public function culturesParcelles(): HasMany
    {
        return $this->hasMany(CultureParcelle::class, 'campagne_agricole_id');
    }

    public function dotations(): HasMany
    {
        return $this->hasMany(Dotation::class, 'campagne_agricole_id');
    }

    public function distributions(): HasMany
    {
        return $this->hasMany(Distribution::class, 'campagne_agricole_id');
    }
}
