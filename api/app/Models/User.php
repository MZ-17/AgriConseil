<?php

namespace App\Models;

use App\Enums\Langue;
use App\Enums\Role;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/** User — table `users`. */
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasUuids, SoftDeletes;

    protected $table = 'users';
    protected $hidden = ['password', 'remember_token'];

    protected $fillable = [
        'uuid', 'nom', 'prenom', 'telephone', 'email', 'password', 'role', 'langue', 'actif',
        'arrondissement_id', 'cree_par', 'derniere_connexion_at',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => Role::class,
            'langue' => Langue::class,
            'actif' => 'boolean',
            'derniere_connexion_at' => 'datetime',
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

    public function arrondissement(): BelongsTo
    {
        return $this->belongsTo(Arrondissement::class, 'arrondissement_id');
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cree_par');
    }

    /** Villages couverts par un agent (son secteur). */
    public function villages(): BelongsToMany
    {
        return $this->belongsToMany(Village::class, 'agent_village', 'agent_id', 'village_id');
    }

    /** Producteurs actuellement affectés à cet agent. */
    public function producteursAffectes(): HasMany
    {
        return $this->hasMany(Producteur::class, 'agent_id');
    }

    /** Fiche producteur liée à ce compte (rôle producteur). */
    public function producteur(): HasOne
    {
        return $this->hasOne(Producteur::class, 'user_id');
    }

    public function appareils(): HasMany
    {
        return $this->hasMany(Appareil::class, 'user_id');
    }

    public function estAdmin(): bool { return $this->role === Role::Admin; }
    public function estDelegue(): bool { return $this->role === Role::Delegue; }
    public function estAgent(): bool { return $this->role === Role::Agent; }
    public function estProducteur(): bool { return $this->role === Role::Producteur; }
}
