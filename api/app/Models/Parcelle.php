<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Parcelle — table `parcelles`. */
class Parcelle extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'parcelles';

    protected $fillable = [
        'uuid', 'producteur_id', 'releve_par', 'nom', 'polygone', 'nb_sommets', 'superficie_ha',
        'superficie_mobile_ha', 'perimetre_m', 'precision_moyenne_m', 'mode_releve',
        'centroide_lat', 'centroide_lng', 'releve_le', 'version',
    ];

    protected function casts(): array
    {
        return [
            'polygone' => 'array',
            'superficie_ha' => 'decimal:4',
            'superficie_mobile_ha' => 'decimal:4',
            'perimetre_m' => 'decimal:1',
            'precision_moyenne_m' => 'decimal:1',
            'centroide_lat' => 'decimal:7',
            'centroide_lng' => 'decimal:7',
            'releve_le' => 'datetime',
        ];
    }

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

    public function relevePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'releve_par');
    }

    public function culturesParcelles(): HasMany
    {
        return $this->hasMany(CultureParcelle::class, 'parcelle_id');
    }

    public function signalements(): HasMany
    {
        return $this->hasMany(SignalementMaladie::class, 'parcelle_id');
    }

    /** Même périmètre que le producteur concerné. */
    public function scopeVisiblePar(Builder $query, User $user): Builder
    {
        return $user->estAdmin() ? $query : $query->whereHas('producteur', fn (Builder $q) => $q->visiblePar($user));
    }
}
