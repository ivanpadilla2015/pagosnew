<?php

namespace App\Enums;

enum TipoCuentaEnum: int
{
    case Ahorro = 1;
    case Corriente = 2;

    public function label(): string
    {
        return match ($this) {
            self::Ahorro => 'Ahorros',
            self::Corriente => 'Corriente',
        };
    }
}
