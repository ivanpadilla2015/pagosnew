<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Deduccion extends Model
{
    protected $fillable = [
        'name',
        'porcentaje',
        'base_minima_uvt',
        'is_active',
        'aplicar_a',
        'tipootro',
        'tipodeduccion_id',
    ];

    protected function casts(): array
    {
        return [
            'porcentaje' => 'decimal:2',
            'base_minima_uvt' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function tipodeduccion(): BelongsTo
    {
        return $this->belongsTo(Tipodeduccion::class);
    }

    public function proveedores(): BelongsToMany
    {
        return $this->belongsToMany(Proveedor::class, 'deduccion_proveedors');
    }
}
