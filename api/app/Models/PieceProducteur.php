<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** PieceProducteur — table `pieces_producteur`. */
class PieceProducteur extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'pieces_producteur';

    protected $fillable = [
        'uuid', 'producteur_id', 'type', 'fichier_path',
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

    public function producteur(): BelongsTo
    {
        return $this->belongsTo(Producteur::class, 'producteur_id');
    }

    /** Même périmètre que le producteur concerné. */
    public function scopeVisiblePar(Builder $query, User $user): Builder
    {
        return $user->estAdmin() ? $query : $query->whereHas('producteur', fn (Builder $q) => $q->visiblePar($user));
    }
}
