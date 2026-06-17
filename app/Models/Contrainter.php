<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Contrainter extends Model
{
    protected $fillable = [
        'detalle',
        'concargo_a',
        'plazoejecucion',
    ];

    protected function casts(): array
    {
        return [
            'plazoejecucion' => 'date',
        ];
    }
}
