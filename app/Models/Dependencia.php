<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Dependencia extends Model
{
    protected $fillable = [
        'name',
        'regional_id',
        'lugar',
        'estapilla',
        'porcentaje',
        'base_minima_uvt',
    ];

    protected function casts(): array
    {
        return [
            'porcentaje' => 'decimal:2',
            'base_minima_uvt' => 'decimal:2',
        ];
    }

    public function regional(): BelongsTo
    {
        return $this->belongsTo(Regional::class);
    }
}
