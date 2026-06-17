<?php

namespace App\Imports;

use App\Models\Uso;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\ToModel;

class UsosImport implements ToModel
{
    /**
     * @return Model|null
     */
    public function model(array $row)
    {
        return new Uso([
            'codigo_uso' => $row['0'],
            'nombre_uso' => $row['1'],
            'rubro_id' => $row['2'],
        ]);

    }
}
