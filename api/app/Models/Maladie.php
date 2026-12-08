<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Maladie (catalogue) — table `maladies`. */
class Maladie extends Model
{
    protected $table = 'maladies';

    protected $fillable = [
        'culture_id', 'nom_fr', 'nom_en', 'type', 'symptomes_fr', 'symptomes_en', 'traitement_fr',
        'traitement_en', 'photo_reference_path',
    ];

    public function culture(): BelongsTo
    {
        return $this->belongsTo(Culture::class, 'culture_id');
    }

    public function diagnostics(): HasMany
    {
        return $this->hasMany(Diagnostic::class, 'maladie_id');
    }
}
