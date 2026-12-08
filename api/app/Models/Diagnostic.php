<?php

namespace App\Models;

use App\Enums\Gravite;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Diagnostic (au plus un par signalement) — table `diagnostics`. */
class Diagnostic extends Model
{
    use HasUuids;

    protected $table = 'diagnostics';

    protected $fillable = [
        'uuid', 'signalement_maladie_id', 'agent_id', 'maladie_id', 'autre_maladie', 'gravite',
        'recommandation', 'diagnostique_at',
    ];

    protected function casts(): array
    {
        return [
            'gravite' => Gravite::class,
            'diagnostique_at' => 'datetime',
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

    public function signalement(): BelongsTo
    {
        return $this->belongsTo(SignalementMaladie::class, 'signalement_maladie_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function maladie(): BelongsTo
    {
        return $this->belongsTo(Maladie::class, 'maladie_id');
    }
}
