<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Culture — table `cultures`. */
class Culture extends Model
{
    protected $table = 'cultures';

    protected $fillable = [
        'code', 'nom_fr', 'nom_en', 'type', 'rendement_reference_t_ha', 'cycle_jours',
        'couleur_carte',
    ];

    protected function casts(): array
    {
        return [
            'rendement_reference_t_ha' => 'decimal:2',
        ];
    }

    public function culturesParcelles(): HasMany
    {
        return $this->hasMany(CultureParcelle::class, 'culture_id');
    }

    public function calendriersCulturaux(): HasMany
    {
        return $this->hasMany(CalendrierCultural::class, 'culture_id');
    }

    public function maladies(): HasMany
    {
        return $this->hasMany(Maladie::class, 'culture_id');
    }

    public function signalements(): HasMany
    {
        return $this->hasMany(SignalementMaladie::class, 'culture_id');
    }
}
