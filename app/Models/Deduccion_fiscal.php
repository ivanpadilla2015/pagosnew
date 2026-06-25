<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Deduccion_fiscal extends Model
{
    protected $fillable = [
        'regional_id',
        'rubro_id',
        'deduccion_id',
    ];

    public function regional(): BelongsTo
    {
        return $this->belongsTo(Regional::class);
    }

    public function rubro(): BelongsTo
    {
        return $this->belongsTo(rubro::class);
    }

    public function deduccion(): BelongsTo
    {
        return $this->belongsTo(Deduccion::class);
    }
}
