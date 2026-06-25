<?php

namespace Database\Seeders;

use App\Models\Tipocontrato;
use Illuminate\Database\Seeder;

class TipocontratoSeeder extends Seeder
{
    public function run(): void
    {
        $tipos = ['Minima Cuantia', 'Seleccion Abreviada'];

        foreach ($tipos as $nombre) {
            Tipocontrato::create([
                'nombretipo' => $nombre,
            ]);
        }
    }
}
