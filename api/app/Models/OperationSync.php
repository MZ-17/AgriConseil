<?php

namespace App\Models;

use App\Enums\StatutSync;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** OperationSync (idempotence + conflits) — table `operations_sync`. */
class OperationSync extends Model
{
    protected $table = 'operations_sync';
    public $timestamps = false;

    protected $fillable = [
        'uuid_operation', 'appareil_id', 'entite', 'uuid_entite', 'action', 'payload',
        'version_client', 'statut', 'code_erreur', 'message', 'resolu_at', 'recu_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'statut' => StatutSync::class,
            'resolu_at' => 'datetime',
            'recu_at' => 'datetime',
        ];
    }

    public function appareil(): BelongsTo
    {
        return $this->belongsTo(Appareil::class, 'appareil_id');
    }
}
