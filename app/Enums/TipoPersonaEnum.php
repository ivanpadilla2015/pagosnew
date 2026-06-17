<?php

namespace App\Enums;

enum TipoPersonaEnum: int
{
    case Juridica = 1;
    case Natural = 2;

    public function label(): string
    {
        return match ($this) {
            self::Juridica => 'Persona Jurídica',
            self::Natural => 'Persona Natural',
        };
    }
}
