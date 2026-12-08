<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** PhotoSignalement (1 à 3 par signalement) — table `photos_signalement`. */
class PhotoSignalement extends Model
{
    use HasUuids;

    protected $table = 'photos_signalement';

    protected $fillable = [
        'uuid', 'signalement_maladie_id', 'fichier_path',
    ];

    /** L'uuid (et non l'id) sert d'identifiant public et de clé dans les URL. */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function signalement(): BelongsTo
    {
        return $this->belongsTo(SignalementMaladie::class, 'signalement_maladie_id');
    }
}
