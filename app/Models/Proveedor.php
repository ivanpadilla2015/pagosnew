<?php

namespace App\Models;

use App\Enums\RegimenSimplificadoEnum;
use App\Enums\TipoCuentaEnum;
use App\Enums\TipoPersonaEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Proveedor extends Model
{
    protected $fillable = [
        'nombre',
        'nit',
        'digver',
        'email',
        'telefono',
        'direccion',
        'representante_legal',
        'tipoper',
        'regimensimpli',
        'cuenta_bancaria',
        'numero_cuenta',
        'tipocuenta',
    ];

    protected $casts = [
        'tipoper' => TipoPersonaEnum::class,
        'regimensimpli' => RegimenSimplificadoEnum::class,
        'tipocuenta' => TipoCuentaEnum::class,
    ];

    public function deducciones(): BelongsToMany
    {
        return $this->belongsToMany(Deduccion::class, 'deduccion_proveedors');
    }
}
