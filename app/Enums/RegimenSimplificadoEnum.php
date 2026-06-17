<?php

namespace App\Enums;

enum RegimenSimplificadoEnum: int
{
    case No = 0;
    case Si = 1;

    public function label(): string
    {
        return match ($this) {
            self::No => 'No',
            self::Si => 'Sí',
        };
    }
}
