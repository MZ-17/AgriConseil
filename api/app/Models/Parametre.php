<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Parametre — table `parametres`. */
class Parametre extends Model
{
    protected $table = 'parametres';
    protected $primaryKey = 'cle';
    protected $keyType = 'string';
    public $incrementing = false;
    public const CREATED_AT = null;

    protected $fillable = [
        'cle', 'valeur', 'description',
    ];

    /** Lit un paramètre système (ex. Parametre::valeur('escalade.delai_heures', 48)). */
    public static function valeur(string $cle, mixed $defaut = null): mixed
    {
        return static::query()->find($cle)?->valeur ?? $defaut;
    }
}
