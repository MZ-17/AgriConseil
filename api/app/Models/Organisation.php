<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Organisation (GIC, coopérative) — table `organisations`. */
class Organisation extends Model
{
    protected $table = 'organisations';

    protected $fillable = [
        'village_id', 'nom', 'type', 'telephone',
    ];

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class, 'village_id');
    }

    public function producteurs(): HasMany
    {
        return $this->hasMany(Producteur::class, 'organisation_id');
    }
}
