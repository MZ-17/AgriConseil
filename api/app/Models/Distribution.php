<?php

namespace App\Models;

use App\Enums\StatutDistribution;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Distribution (le bon : en-tête) — table `distributions`. */
class Distribution extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'distributions';

    protected $fillable = [
        'uuid', 'numero', 'producteur_id', 'agent_id', 'campagne_agricole_id', 'montant_total_fcfa',
        'quote_part_fcfa', 'statut', 'photo_bon_path', 'remise_at', 'version',
    ];

    protected function casts(): array
    {
        return [
            'statut' => StatutDistribution::class,
            'remise_at' => 'datetime',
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

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function campagneAgricole(): BelongsTo
    {
        return $this->belongsTo(CampagneAgricole::class, 'campagne_agricole_id');
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(DistributionIntrant::class, 'distribution_id');
    }

    public function paiements(): HasMany
    {
        return $this->hasMany(Paiement::class, 'distribution_id');
    }

    /** Même périmètre que le producteur concerné. */
    public function scopeVisiblePar(Builder $query, User $user): Builder
    {
        return $user->estAdmin() ? $query : $query->whereHas('producteur', fn (Builder $q) => $q->visiblePar($user));
    }
}
