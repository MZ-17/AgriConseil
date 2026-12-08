<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** CultureParcelle (culture pratiquée sur une parcelle pour une campagne) — table `cultures_parcelles`. */
class CultureParcelle extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'cultures_parcelles';

    protected $fillable = [
        'uuid', 'parcelle_id', 'culture_id', 'campagne_agricole_id', 'superficie_cultivee_ha',
        'date_semis', 'variete', 'rendement_observe_t_ha', 'statut', 'version',
    ];

    protected function casts(): array
    {
        return [
            'superficie_cultivee_ha' => 'decimal:4',
            'date_semis' => 'date',
            'rendement_observe_t_ha' => 'decimal:2',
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

    public function parcelle(): BelongsTo
    {
        return $this->belongsTo(Parcelle::class, 'parcelle_id');
    }

    public function culture(): BelongsTo
    {
        return $this->belongsTo(Culture::class, 'culture_id');
    }

    public function campagneAgricole(): BelongsTo
    {
        return $this->belongsTo(CampagneAgricole::class, 'campagne_agricole_id');
    }

    public function sms(): HasMany
    {
        return $this->hasMany(SmsLog::class, 'culture_parcelle_id');
    }

    public function scopeVisiblePar(Builder $query, User $user): Builder
    {
        return $user->estAdmin() ? $query : $query->whereHas('parcelle', fn (Builder $q) => $q->visiblePar($user));
    }
}
