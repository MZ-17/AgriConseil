<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** CalendrierCultural (une activité par ligne) — table `calendriers_culturaux`. */
class CalendrierCultural extends Model
{
    protected $table = 'calendriers_culturaux';

    protected $fillable = [
        'culture_id', 'zone_agroecologique_id', 'type_activite', 'titre_fr', 'titre_en',
        'conseil_fr', 'conseil_en', 'sms_fr', 'sms_en', 'mode_planification', 'jours_apres_semis',
        'mois_debut', 'jour_debut', 'duree_jours',
    ];

    public function culture(): BelongsTo
    {
        return $this->belongsTo(Culture::class, 'culture_id');
    }

    public function zoneAgroecologique(): BelongsTo
    {
        return $this->belongsTo(ZoneAgroecologique::class, 'zone_agroecologique_id');
    }

    public function sms(): HasMany
    {
        return $this->hasMany(SmsLog::class, 'calendrier_cultural_id');
    }
}
