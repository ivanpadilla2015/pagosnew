<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class rubro extends Model
{
    protected $fillable = [
        'codigo_rubro',
        'nombre_rubro',
    ];

    public function usos(): HasMany
    {
        return $this->hasMany(uso::class);
    }
}
