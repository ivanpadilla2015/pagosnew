<?php

namespace App\Http\Controllers;

use App\Models\Pago;
use App\Services\DeduccionService;
use Illuminate\Http\Response;

class PdfPagosController extends Controller
{
    public function imprimirPdf(Pago $pago, DeduccionService $deduccionService): Response
    {
        $pago->load([
            'contrato.proveedor',
            'user.regional',
            'pagodetas.dependencia',
            'pagodetas.uso',
            'pagodetas.movirubro.rubro',
            'pagodetarubros.rubro',
            'pagodetaregistros',
        ]);

        $deducciones = $deduccionService->calcularDeducciones($pago);

        // Calcular deducciones del proveedor (deduccion_proveedors)
        $deduccionesProveedor = $this->calcularDeduccionesProveedor($pago);

        $pdf = app('dompdf.wrapper')
            ->loadView('pagos.pago-pdf', compact('pago', 'deducciones', 'deduccionesProveedor'))
            ->setPaper('letter', 'portrait')
            ->setOptions([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => false,
                'defaultFont' => 'Helvetica',
            ]);

        $filename = 'Pago_N'.$pago->num_pago.'_Contrato_'.$pago->contrato->numcontrato.'.pdf';

        return $pdf->download($filename);
    }

    private function calcularDeduccionesProveedor(Pago $pago): array
    {
        $proveedor = $pago->contrato->proveedor ?? null;

        if (! $proveedor) {
            return [];
        }

        $tipootroContrato = $pago->contrato->tipootro ?? 'comercial';

        $deducciones = $proveedor->deducciones()
            ->where('is_active', true)
            ->where('tipootro', $tipootroContrato)
            ->get();

        if ($deducciones->isEmpty()) {
            return [];
        }

        $resultado = [];
        $totalDeducciones = 0;

        foreach ($deducciones as $deduccion) {
            $baseCalculo = 0;

            foreach ($pago->pagodetas as $detalle) {
                if ($deduccion->aplicar_a === 'iva') {
                    $baseCalculo += (float) $detalle->ivafac;
                } else {
                    $baseCalculo += (float) $detalle->basefac;
                }
            }

            if ($baseCalculo < $deduccion->base_minima_uvt) {
                continue;
            }

            $valorDeduccion = round($baseCalculo * ($deduccion->porcentaje / 100), 2);

            $resultado[] = [
                'nombre' => $deduccion->name,
                'tipo' => $deduccion->tipodeduccion->name ?? '-',
                'porcentaje' => $deduccion->porcentaje,
                'aplicar_a' => $deduccion->aplicar_a,
                'base_calculo' => $baseCalculo,
                'valor_calculado' => $valorDeduccion,
            ];

            $totalDeducciones += $valorDeduccion;
        }

        return [
            'deducciones' => $resultado,
            'total' => $totalDeducciones,
        ];
    }
}
