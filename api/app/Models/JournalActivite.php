<?php

namespace App\Models;

use App\Enums\TypeAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** JournalActivite (écrit par JournalObserver) — table `journal_activites`. */
class JournalActivite extends Model
{
    protected $table = 'journal_activites';
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'action', 'sujet_type', 'sujet_id', 'details', 'ip', 'latitude', 'longitude',
    ];

    protected function casts(): array
    {
        return [
            'action' => TypeAction::class,
            'details' => 'array',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Objet concerné par l'action (producteur, parcelle…) : sujet_type + sujet_id. */
    public function sujet(): MorphTo
    {
        return $this->morphTo('sujet', 'sujet_type', 'sujet_id');
    }
}
