<?php

use App\Http\Controllers\ImportrubroController;
use App\Http\Controllers\PdfPagosController;
use App\Models\TramitePago;
use App\Services\PlantillaWordService;
use App\Support\DataFeed;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home'); // directamente login

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function () {
        return view('pages.dashboard.dashboard', [
            'dataFeed' => new DataFeed,
        ]);
    })->name('dashboard');

    // Otros
    Route::livewire('otros/directors', 'directors.director')->name('directors');
    Route::livewire('otros/presupuests', 'presupuests.presupuesto')->name('presupuests');
    Route::livewire('otros/proveedors', 'proveedors.proveedor')->name('proveedors');
    Route::livewire('otros/dependencias', 'dependencias.dependencia')->name('dependencias');
    Route::view('otros/tipopersonas', 'pages.tipopersona.index')->name('tipopersonas');
    Route::livewire('otros/contraintersts', 'contrainters.contrainter')->name('contraintersts');
    Route::livewire('otros/usos', 'usos.uso')->name('usos');
    Route::view('otros/rubros', 'Rubros.Indeximport')->name('rubros');
    Route::get('otros/rubros/import', [ImportrubroController::class, 'index'])->name('rubros.import');
    Route::post('otros/rubros/import', [ImportrubroController::class, 'importRubros'])->name('rubros.import.post');
    Route::post('otros/usos/import', [ImportrubroController::class, 'importUsos'])->name('usos.import.post');
    // Route::view('otros/dependencias', 'pages.dependencias.index')->name('dependencias');

    // contratos
    Route::livewire('contratos/tipocontratos', 'contratos.tipocontratos')->name('tipocontratos');
    Route::livewire('contratos/contratos', 'contratos.contrato')->name('contratos');

    // Registros
    Route::livewire('registros/registro', 'registros.registro')->name('registros');

    // Reportes
    Route::livewire('reportes/contratos', 'reportes.contratos-reporte')->name('reportes.contratos');

    // Pagos
    Route::livewire('pagos/facturas', 'pagos.pago-factura')->name('pagos.facturas');
    Route::livewire('pagos/imprimir', 'pagos.imprimir-pago')->name('pagos.imprimir');

    Route::get('pagos/{pago}/imprimir-pdf', [PdfPagosController::class, 'imprimirPdf'])->name('pagos.imprimir-pdf');

    // Deducciones
    Route::livewire('deducciones/tipodeducciones', 'deducciones.⚡tipodeduccion')->name('deducciones.tipodeducciones');
    Route::livewire('deducciones/deducciones', 'deducciones.⚡deduccion')->name('deducciones.deducciones');
    Route::livewire('deducciones/deducciones-fiscales', 'deducciones.⚡deduccion-fiscal')->name('deducciones.fiscales');
    Route::livewire('deducciones/deducciones-proveedores', 'deducciones.⚡deduccion-proveedor')->name('deducciones.proveedores');

    // Trámites de pago
    Route::livewire('tramites/pagos', 'tramite-pagos.tramite-pago')->name('tramite-pagos');

    // Admin: Documentos plantilla
    Route::livewire('admin/plantilla-documentos', 'admin.plantilla-documentos')->name('admin.plantilla-documentos');

    Route::get('tramites/pagos/{tramitePago}/download-plantilla', function (TramitePago $tramitePago) {
        $service = new PlantillaWordService($tramitePago);
        $filename = 'GF-FO-36_Plantilla_'.$tramitePago->id.'_'.now()->format('Ymd_His').'.docx';
        $tempPath = storage_path('app/'.$filename);
        $service->saveToFile($tempPath);

        return response()->download($tempPath, $filename)->deleteFileAfterSend(true);
    })->name('tramite-pagos.download-plantilla');

});

require __DIR__.'/settings.php';
