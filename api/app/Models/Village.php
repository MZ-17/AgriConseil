<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Village — table `villages`. */
class Village extends Model
{
    protected $table = 'villages';

    protected $fillable = [
        'arrondissement_id', 'nom', 'latitude', 'longitude',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function arrondissement(): BelongsTo
    {
        return $this->belongsTo(Arrondissement::class, 'arrondissement_id');
    }

    public function organisations(): HasMany
    {
        return $this->hasMany(Organisation::class, 'village_id');
    }

    public function producteurs(): HasMany
    {
        return $this->hasMany(Producteur::class, 'village_id');
    }

    public function agents(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'agent_village', 'village_id', 'agent_id');
    }
}
