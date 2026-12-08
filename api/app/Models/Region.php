<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Region — table `regions`. */
class Region extends Model
{
    protected $table = 'regions';

    protected $fillable = [
        'code', 'nom',
    ];

    public function departements(): HasMany
    {
        return $this->hasMany(Departement::class, 'region_id');
    }
}
