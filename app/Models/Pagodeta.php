<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pagodeta extends Model
{
    protected $fillable = [
        'numfac',
        'fechafac',
        'valorfac',
        'basefac',
        'ivafac',
        'informe_pert',
        'contrato_id',
        'dependencia_id',
        'uso_id',
        'movirubro_id',
        'pago_id',
    ];

    protected function casts(): array
    {
        return [
            'fechafac' => 'date',
            'valorfac' => 'decimal:2',
            'basefac' => 'decimal:2',
            'ivafac' => 'decimal:2',
        ];
    }

    public function contrato(): BelongsTo
    {
        return $this->belongsTo(Contrato::class);
    }

    public function dependencia(): BelongsTo
    {
        return $this->belongsTo(Dependencia::class);
    }

    public function uso(): BelongsTo
    {
        return $this->belongsTo(uso::class);
    }

    public function movirubro(): BelongsTo
    {
        return $this->belongsTo(Movirubro::class);
    }

    public function pago(): BelongsTo
    {
        return $this->belongsTo(Pago::class);
    }
}
