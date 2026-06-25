<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pagodetaregistro extends Model
{
    /**
     * Snapshot del estado de un registro al momento de crear un pago.
     *
     * Almacena los datos del registro (número, valor, fecha, estado, plazo)
     * de modo que al consultar el pago se tenga la información real al momento
     * de su creación, sin depender de los datos actuales del registro.
     */
    protected $fillable = [
        'numero_reg',
        'valor_reg',
        'dependencia_afectacion',
        'fecha_reg',
        'estado',
        'newplazoejecucion',
        'pago_id',
        'tiporegistro_id',
        'registro_id',
    ];

    protected function casts(): array
    {
        return [
            'fecha_reg' => 'date',
            'newplazoejecucion' => 'date',
            'estado' => 'boolean',
            'valor_reg' => 'decimal:2',
        ];
    }

    public function pago(): BelongsTo
    {
        return $this->belongsTo(Pago::class);
    }

    public function tiporegistro(): BelongsTo
    {
        return $this->belongsTo(Tiporegistro::class);
    }

    public function registro(): BelongsTo
    {
        return $this->belongsTo(Registro::class);
    }
}
