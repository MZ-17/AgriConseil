<?php

namespace App\Models;

use App\Enums\TypeSms;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** ModeleSms (textes types FR/EN) — table `modeles_sms`. */
class ModeleSms extends Model
{
    protected $table = 'modeles_sms';

    protected $fillable = [
        'code', 'type', 'contenu_fr', 'contenu_en', 'actif',
    ];

    protected function casts(): array
    {
        return [
            'type' => TypeSms::class,
            'actif' => 'boolean',
        ];
    }

    public function campagnesSms(): HasMany
    {
        return $this->hasMany(CampagneSms::class, 'modele_sms_id');
    }
}
