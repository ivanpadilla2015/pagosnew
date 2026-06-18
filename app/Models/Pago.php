<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pago extends Model
{
    protected $fillable = [
        'num_pago',
        'fecha_pago',
        'total_pago',
        'informe_pert',
        'contrato_id',
        'user_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'fecha_pago' => 'date',
            'total_pago' => 'decimal:2',
        ];
    }

    public function isBorrador(): bool
    {
        return $this->status === 'borrador';
    }

    public function isConfirmado(): bool
    {
        return $this->status === 'confirmado';
    }

    public function contrato(): BelongsTo
    {
        return $this->belongsTo(Contrato::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pagodetas(): HasMany
    {
        return $this->hasMany(Pagodeta::class);
    }

    public function pagodetaregistros(): HasMany
    {
        return $this->hasMany(Pagodetaregistro::class);
    }

    public function pagodetarubros(): HasMany
    {
        return $this->hasMany(Pagodetarubro::class);
    }
}
