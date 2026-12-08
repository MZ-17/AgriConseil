<?php

namespace App\Models;

use App\Enums\Langue;
use App\Enums\StatutSms;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** SmsLog (un SMS envoyé à un producteur) — table `sms_logs`. */
class SmsLog extends Model
{
    protected $table = 'sms_logs';

    protected $fillable = [
        'campagne_sms_id', 'producteur_id', 'calendrier_cultural_id', 'culture_parcelle_id',
        'telephone', 'langue', 'contenu', 'nb_segments', 'statut', 'fournisseur_message_id',
        'tentatives', 'erreur', 'envoye_at', 'delivre_at',
    ];

    protected function casts(): array
    {
        return [
            'langue' => Langue::class,
            'statut' => StatutSms::class,
            'envoye_at' => 'datetime',
            'delivre_at' => 'datetime',
        ];
    }

    public function campagneSms(): BelongsTo
    {
        return $this->belongsTo(CampagneSms::class, 'campagne_sms_id');
    }

    public function producteur(): BelongsTo
    {
        return $this->belongsTo(Producteur::class, 'producteur_id');
    }

    public function calendrierCultural(): BelongsTo
    {
        return $this->belongsTo(CalendrierCultural::class, 'calendrier_cultural_id');
    }

    public function cultureParcelle(): BelongsTo
    {
        return $this->belongsTo(CultureParcelle::class, 'culture_parcelle_id');
    }
}
