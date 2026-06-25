<?php

namespace Database\Seeders;

use App\Models\Proveedor;
use Illuminate\Database\Seeder;

class ProveedorSeeder extends Seeder
{
    public function run(): void
    {
        Proveedor::create([
            'nombre' => 'Business Center Wall',
            'nit' => '9008168099',
            'email' => 'bcwsas@gmail.com',
            'telefono' => '6053739910 - 304 665 7121',
            'representante_legal' => 'SANTIAGO JOAQUIN PEREZ ARROYO',
            'tipoper' => 1,
            'cuenta_bancaria' => 'BANCOLOMBIA S.A.S',
            'numero_cuenta' => '69238463408',
            'tipocuenta' => 1,

        ]);
    }
}
