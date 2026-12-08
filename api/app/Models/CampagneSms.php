<?php

namespace App\Models;

use App\Enums\StatutCampagneSms;
use App\Enums\TypeSms;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** CampagneSms — table `campagnes_sms`. */
class CampagneSms extends Model
{
    use HasUuids;

    protected $table = 'campagnes_sms';

    protected $fillable = [
        'uuid', 'type', 'origine', 'modele_sms_id', 'titre', 'message_fr', 'message_en', 'criteres',
        'arrondissement_id', 'statut', 'planifiee_pour', 'nb_destinataires', 'nb_segments',
        'cout_estime_fcfa', 'cree_par', 'valide_par', 'valide_at', 'motif_rejet',
    ];

    protected function casts(): array
    {
        return [
            'type' => TypeSms::class,
            'criteres' => 'array',
            'statut' => StatutCampagneSms::class,
            'planifiee_pour' => 'datetime',
            'valide_at' => 'datetime',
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

    public function modeleSms(): BelongsTo
    {
        return $this->belongsTo(ModeleSms::class, 'modele_sms_id');
    }

    public function arrondissement(): BelongsTo
    {
        return $this->belongsTo(Arrondissement::class, 'arrondissement_id');
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cree_par');
    }

    public function validateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'valide_par');
    }

    public function sms(): HasMany
    {
        return $this->hasMany(SmsLog::class, 'campagne_sms_id');
    }
}
