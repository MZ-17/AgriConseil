<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Dotation (quantité allouée à un arrondissement) — table `dotations`. */
class Dotation extends Model
{
    protected $table = 'dotations';

    protected $fillable = [
        'arrondissement_id', 'campagne_agricole_id', 'intrant_id', 'quantite_allouee',
    ];

    protected function casts(): array
    {
        return [
            'quantite_allouee' => 'decimal:2',
        ];
    }

    public function arrondissement(): BelongsTo
    {
        return $this->belongsTo(Arrondissement::class, 'arrondissement_id');
    }

    public function campagneAgricole(): BelongsTo
    {
        return $this->belongsTo(CampagneAgricole::class, 'campagne_agricole_id');
    }

    public function intrant(): BelongsTo
    {
        return $this->belongsTo(Intrant::class, 'intrant_id');
    }
}
