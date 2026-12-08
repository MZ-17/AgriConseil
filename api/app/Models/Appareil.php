<?php

namespace App\Models;

use App\Enums\Plateforme;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Appareil — table `appareils`. */
class Appareil extends Model
{
    use HasUuids;

    protected $table = 'appareils';

    protected $fillable = [
        'uuid', 'user_id', 'token_id', 'nom', 'plateforme', 'version_app', 'fcm_token',
        'curseur_sync', 'derniere_synchro_at', 'revoque_at',
    ];

    protected function casts(): array
    {
        return [
            'plateforme' => Plateforme::class,
            'derniere_synchro_at' => 'datetime',
            'revoque_at' => 'datetime',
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

    public function operations(): HasMany
    {
        return $this->hasMany(OperationSync::class, 'appareil_id');
    }
}
