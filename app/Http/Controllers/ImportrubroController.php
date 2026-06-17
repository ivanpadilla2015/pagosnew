<?php

namespace App\Http\Controllers;

use App\Imports\RubrosImport;
use App\Imports\UsosImport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ImportrubroController extends Controller
{
    public function index()
    {
        return view('Rubros.Indeximport');
    }

    public function importRubros(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls|max:2048',
        ]);

        Excel::import(new RubrosImport, $request->file('file'));

        return redirect()->back()->with('success', 'Rubros importados exitosamente.');
    }

    public function importUsos(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls|max:2048',
        ]);

        Excel::import(new UsosImport, $request->file('file'));

        return redirect()->back()->with('success', 'Usos importados exitosamente.');
    }
}
