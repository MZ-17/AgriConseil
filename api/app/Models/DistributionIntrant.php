<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** DistributionIntrant (une ligne du bon) — table `distributions_intrants`. */
class DistributionIntrant extends Model
{
    protected $table = 'distributions_intrants';
    public $timestamps = false;

    protected $fillable = [
        'distribution_id', 'intrant_id', 'quantite', 'prix_unitaire_fcfa', 'prix_subventionne_fcfa',
    ];

    protected function casts(): array
    {
        return [
            'quantite' => 'decimal:2',
        ];
    }

    public function distribution(): BelongsTo
    {
        return $this->belongsTo(Distribution::class, 'distribution_id');
    }

    public function intrant(): BelongsTo
    {
        return $this->belongsTo(Intrant::class, 'intrant_id');
    }
}
