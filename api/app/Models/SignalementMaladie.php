<?php

namespace App\Models;

use App\Enums\StatutSignalement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/** SignalementMaladie — table `signalements_maladies`. */
class SignalementMaladie extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'signalements_maladies';

    protected $fillable = [
        'uuid', 'code_suivi', 'producteur_id', 'parcelle_id', 'culture_id', 'saisi_par',
        'description', 'latitude', 'longitude', 'statut', 'escalade_at', 'version',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'statut' => StatutSignalement::class,
            'escalade_at' => 'datetime',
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

    public function parcelle(): BelongsTo
    {
        return $this->belongsTo(Parcelle::class, 'parcelle_id');
    }

    public function culture(): BelongsTo
    {
        return $this->belongsTo(Culture::class, 'culture_id');
    }

    public function saisiPar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'saisi_par');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(PhotoSignalement::class, 'signalement_maladie_id');
    }

    public function diagnostic(): HasOne
    {
        return $this->hasOne(Diagnostic::class, 'signalement_maladie_id');
    }

    /** Même périmètre que le producteur concerné. */
    public function scopeVisiblePar(Builder $query, User $user): Builder
    {
        return $user->estAdmin() ? $query : $query->whereHas('producteur', fn (Builder $q) => $q->visiblePar($user));
    }
}
