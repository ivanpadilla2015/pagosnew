<?php

namespace Database\Seeders;

use App\Models\Tiporegistro;
use Illuminate\Database\Seeder;

class TiporegistroSeeder extends Seeder
{
    public function run(): void
    {
        $tipos = ['Primer Registro', 'Adicion', 'Reduccion'];

        foreach ($tipos as $nombre) {
            Tiporegistro::create([
                'name' => $nombre,
            ]);
        }
    }
}
