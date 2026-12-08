<?php

namespace App\Services;

use App\Enums\TypeAction;
use App\Models\JournalActivite;
use Illuminate\Database\Eloquent\Model;

/** Écrit une ligne dans journal_activites (qui, quoi, sur quel objet, depuis quelle IP). */
class Journal
{
    public static function ecrire(TypeAction $action, ?Model $sujet = null, array $details = [], ?int $userId = null): void
    {
        JournalActivite::create([
            'user_id' => $userId ?? auth()->id(),
            'action' => $action,
            'sujet_type' => $sujet ? class_basename($sujet) : null,
            'sujet_id' => $sujet?->getKey(),
            'details' => $details ?: null,
            'ip' => request()?->ip(),
        ]);
    }
}
