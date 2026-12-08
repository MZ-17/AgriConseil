<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Arrondissement — table `arrondissements`. */
class Arrondissement extends Model
{
    protected $table = 'arrondissements';

    protected $fillable = [
        'departement_id', 'zone_agroecologique_id', 'code', 'nom', 'latitude', 'longitude',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function departement(): BelongsTo
    {
        return $this->belongsTo(Departement::class, 'departement_id');
    }

    public function zoneAgroecologique(): BelongsTo
    {
        return $this->belongsTo(ZoneAgroecologique::class, 'zone_agroecologique_id');
    }

    public function villages(): HasMany
    {
        return $this->hasMany(Village::class, 'arrondissement_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'arrondissement_id');
    }

    public function campagnesSms(): HasMany
    {
        return $this->hasMany(CampagneSms::class, 'arrondissement_id');
    }

    public function dotations(): HasMany
    {
        return $this->hasMany(Dotation::class, 'arrondissement_id');
    }
}
