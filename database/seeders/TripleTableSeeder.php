<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Director;
use App\Models\Presupuesto;
use App\Models\Regional;

class TripleTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
         // 1. Llenamos la tabla 'directores' y obtenemos el modelo creado
        $direct = Director::create([
            'name' => 'TC(r) Ricardo Jerez Soto',
            'cargo' => 'Director Regional Norte',
            
        ]);

        $presu = Presupuesto::create([
            'name' => 'Laura Anibal Santana',
            'cargo' => 'Jefa de Presupuesto',
            
        ]);

        $region = Regional::create([
            'name' => 'Regional Norte',
            'presupuesto_id' => $presu->id,
            'director_id' => $direct->id,
        ]);


    }
}
