<?php

namespace App\Models;

use App\Enums\Agregateur;
use App\Enums\ModePaiement;
use App\Enums\StatutPaiement;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Paiement — table `paiements`. */
class Paiement extends Model
{
    use HasUuids;

    protected $table = 'paiements';

    protected $fillable = [
        'uuid', 'distribution_id', 'mode', 'agregateur', 'telephone_payeur', 'montant_fcfa',
        'reference_interne', 'reference_agregateur', 'numero_recu', 'statut', 'payload_webhook',
        'encaisse_par', 'confirme_at',
    ];

    protected function casts(): array
    {
        return [
            'mode' => ModePaiement::class,
            'agregateur' => Agregateur::class,
            'statut' => StatutPaiement::class,
            'payload_webhook' => 'array',
            'confirme_at' => 'datetime',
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

    public function distribution(): BelongsTo
    {
        return $this->belongsTo(Distribution::class, 'distribution_id');
    }

    public function encaissePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'encaisse_par');
    }
}
