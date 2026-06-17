<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class uso extends Model
{
    protected $fillable = [
        'codigo_uso',
        'nombre_uso',
        'rubro_id',
    ];

    public function rubro()
    {
        return $this->belongsTo(rubro::class);
    }
}
