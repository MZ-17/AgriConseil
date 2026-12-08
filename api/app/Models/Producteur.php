<?php

namespace App\Models;

use App\Enums\Langue;
use App\Enums\Role;
use App\Enums\StatutFiche;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Producteur — table `producteurs`. */
class Producteur extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'producteurs';

    protected $fillable = [
        'uuid', 'code_producteur', 'user_id', 'agent_id', 'village_id', 'organisation_id', 'nom',
        'prenom', 'sexe', 'date_naissance', 'annee_naissance', 'telephone', 'langue',
        'point_repere', 'latitude', 'longitude', 'photo_path', 'consentement_at', 'sms_actif',
        'statut', 'motif_rejet', 'version',
    ];

    protected function casts(): array
    {
        return [
            'date_naissance' => 'date',
            'langue' => Langue::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'consentement_at' => 'datetime',
            'sms_actif' => 'boolean',
            'statut' => StatutFiche::class,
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class, 'village_id');
    }

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class, 'organisation_id');
    }

    public function affectations(): HasMany
    {
        return $this->hasMany(Affectation::class, 'producteur_id');
    }

    public function pieces(): HasMany
    {
        return $this->hasMany(PieceProducteur::class, 'producteur_id');
    }

    public function parcelles(): HasMany
    {
        return $this->hasMany(Parcelle::class, 'producteur_id');
    }

    public function sms(): HasMany
    {
        return $this->hasMany(SmsLog::class, 'producteur_id');
    }

    public function signalements(): HasMany
    {
        return $this->hasMany(SignalementMaladie::class, 'producteur_id');
    }

    public function distributions(): HasMany
    {
        return $this->hasMany(Distribution::class, 'producteur_id');
    }

    /**
     * Périmètre de visibilité (utilisé par les contrôleurs et les Policies) :
     * admin → tout ; délégué → son arrondissement ; agent → ses producteurs ; producteur → sa fiche.
     */
    public function scopeVisiblePar(Builder $query, User $user): Builder
    {
        return match ($user->role) {
            Role::Admin => $query,
            Role::Delegue => $query->whereHas('village', fn (Builder $q) => $q->where('arrondissement_id', $user->arrondissement_id)),
            Role::Agent => $query->where('agent_id', $user->id),
            Role::Producteur => $query->where('user_id', $user->id),
        };
    }

    /** Affectation en cours (date_fin vide). */
    public function affectationEnCours(): HasOne
    {
        return $this->hasOne(Affectation::class, 'producteur_id')->whereNull('date_fin')->latestOfMany('date_debut');
    }
}
