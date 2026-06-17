<?php

namespace App\Models;

use App\Enums\RegimenSimplificadoEnum;
use App\Enums\TipoPersonaEnum;
use Illuminate\Database\Eloquent\Model;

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
    ];

    protected $casts = [
        'tipoper' => TipoPersonaEnum::class,
        'regimensimpli' => RegimenSimplificadoEnum::class,
    ];
}
