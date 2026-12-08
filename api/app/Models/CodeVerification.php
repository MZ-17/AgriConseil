<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** CodeVerification (codes SMS à usage unique) — table `codes_verification`. */
class CodeVerification extends Model
{
    protected $table = 'codes_verification';

    protected $fillable = [
        'telephone', 'code_hash', 'objet', 'tentatives', 'expire_at', 'utilise_at',
    ];

    protected function casts(): array
    {
        return [
            'expire_at' => 'datetime',
            'utilise_at' => 'datetime',
        ];
    }
}
