<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contrato extends Model
{
    protected $fillable = [
        'numcontrato',
        'fechacontrato',
        'fecha_inicio_contrato',
        'fecha_fin_contrato',
        'objetocontrato',
        'num_mes',
        'cansecu_pagos',
        'cansecu_infor',
        'cansecu_tramite',
        'numero_poliza',
        'valor_poliza_asegurado',
        'fecha_poliza_inicio',
        'fecha_poliza_fin',
        'sape_acreedor',
        'orden_erp_sap',
        'expediente_orfeo',
        'proveedor_id',
        'tipocontrato_id',
        'contrainter_id',
        'user_id',
        'tipootro',
    ];

    protected function casts(): array
    {
        return [
            'fechacontrato' => 'date',
            'fecha_inicio_contrato' => 'date',
            'fecha_fin_contrato' => 'date',
            'fecha_poliza_inicio' => 'date',
            'fecha_poliza_fin' => 'date',
            'valor_poliza_asegurado' => 'decimal:2',
            'num_mes' => 'integer',
            'cansecu_pagos' => 'integer',
            'cansecu_infor' => 'integer',
            'cansecu_tramite' => 'integer',
        ];
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class);
    }

    public function tipocontrato(): BelongsTo
    {
        return $this->belongsTo(Tipocontrato::class);
    }

    public function contrainter(): BelongsTo
    {
        return $this->belongsTo(Contrainter::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tramitePagos(): HasMany
    {
        return $this->hasMany(TramitePago::class);
    }

    public function registros(): HasMany
    {
        return $this->hasMany(Registro::class);
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class);
    }
}
