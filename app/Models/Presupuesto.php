<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Presupuesto extends Model
{
    protected $fillable = [
        'name',
        'cargo',
    ];

    public function regionals(): HasMany
    {
        return $this->hasMany(Regional::class);
    }
}
