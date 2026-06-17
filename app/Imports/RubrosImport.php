<?php

namespace App\Imports;

use App\Models\Rubro;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\ToModel;

class RubrosImport implements ToModel
{
    /**
     * @return Model|null
     */
    public function model(array $row)
    {
        return new Rubro([
            'codigo_rubro' => $row['0'],
            'nombre_rubro' => $row['1'],
        ]);
    }
}
