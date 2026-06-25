<?php

namespace Database\Seeders;

use App\Models\Dependencia;
use Illuminate\Database\Seeder;

class DependenciaSeeder extends Seeder
{
    public function run(): void
    {
        $dependencias = [
            'Administrativa',
            'Servicios Administrativos',
            'Abasetcimiento',
            'Tecnologia',
            'Gestion Documental',
            'Seguridad y Salud en el Trabajo',
        ];

        foreach ($dependencias as $nombre) {
            Dependencia::create([
                'name' => $nombre,
            ]);
        }
    }
}
