<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pagodetarubro extends Model
{
    /**
     * Snapshot del estado de un rubro (movirubro) al momento de crear un pago.
     *
     * Almacena el saldo anterior y el nuevo saldo después de descontar el valor
     * de la factura, de modo que al consultar el pago se tenga la información
     * real al momento de su creación, sin depender de saldos actuales.
     */
    protected $fillable = [
        'valor_rubro',
        'saldo_anterior',
        'saldo_rubro',
        'rubro_id',
        'movirubro_id',
        'registro_id',
        'pago_id',
    ];

    protected function casts(): array
    {
        return [
            'valor_rubro' => 'decimal:2',
            'saldo_anterior' => 'decimal:2',
            'saldo_rubro' => 'decimal:2',
        ];
    }

    public function rubro(): BelongsTo
    {
        return $this->belongsTo(rubro::class);
    }

    public function movirubro(): BelongsTo
    {
        return $this->belongsTo(Movirubro::class);
    }

    public function registro(): BelongsTo
    {
        return $this->belongsTo(Registro::class);
    }

    public function pago(): BelongsTo
    {
        return $this->belongsTo(Pago::class);
    }
}
