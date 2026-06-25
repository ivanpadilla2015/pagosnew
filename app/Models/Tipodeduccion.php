<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tipodeduccion extends Model
{
    protected $fillable = ['name', 'regional_id'];

    public function regional(): BelongsTo
    {
        return $this->belongsTo(Regional::class);
    }
}
