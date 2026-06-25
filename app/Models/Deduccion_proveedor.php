<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Deduccion_proveedor extends Model
{
    protected $fillable = [
        'proveedor_id',
        'deduccion_id',
    ];

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class);
    }

    public function deduccion(): BelongsTo
    {
        return $this->belongsTo(Deduccion::class);
    }
}
