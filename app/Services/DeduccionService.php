<?php

namespace App\Services;

use App\Models\Deduccion_fiscal;
use App\Models\Pago;

class DeduccionService
{
    /**
     * Calcula las deducciones fiscales aplicables a un pago.
     *
     * Retorna un array organizado por rubro con:
     * - rubro_id, rubro_nombre
     * - valor_total (suma de valorfac de ese rubro - total real de facturas)
     * - base_total (suma de basefac de ese rubro - base gravable)
     * - deducciones[] (lista de deducciones aplicables con nombre, porcentaje, valor_calculado)
     * - total_deducciones (suma de deducciones de ese rubro)
     * - valor_neto (valor_total - total_deducciones)
     *
     * También retorna el resumen global.
     */
    public function calcularDeducciones(Pago $pago): array
    {
        $pago->load([
            'user.regional',
            'pagodetas.movirubro.rubro',
        ]);

        $regionalId = $pago->user->regional_id ?? null;

        if (! $regionalId) {
            return $this->resultadoVacio($pago);
        }

        // Agrupar valor facturado por rubro_id usando basefac para deducciones
        // y valorfac para el resumen del total facturado
        $valorPorRubro = [];
        foreach ($pago->pagodetas as $detalle) {
            $rubroId = $detalle->movirubro->rubro_id ?? null;
            if ($rubroId) {
                $nombreRubro = $detalle->movirubro->rubro->nombre_rubro ?? 'Sin nombre';
                if (! isset($valorPorRubro[$rubroId])) {
                    $valorPorRubro[$rubroId] = [
                        'rubro_id' => $rubroId,
                        'rubro_nombre' => $nombreRubro,
                        'valor_total' => 0,
                        'base_total' => 0,
                        'deducciones' => [],
                        'total_deducciones' => 0,
                        'valor_neto' => 0,
                    ];
                }
                $valorPorRubro[$rubroId]['valor_total'] += (float) $detalle->valorfac;
                $valorPorRubro[$rubroId]['base_total'] += (float) $detalle->basefac;
            }
        }

        if (empty($valorPorRubro)) {
            return $this->resultadoVacio($pago);
        }

        // Obtener deducciones fiscales activas para esta regional
        $deduccionesFiscales = Deduccion_fiscal::with('deduccion')
            ->where('regional_id', $regionalId)
            ->whereIn('rubro_id', array_keys($valorPorRubro))
            ->get();

        // Calcular deducciones por rubro
        foreach ($deduccionesFiscales as $df) {
            $deduccion = $df->deduccion;
            if (! $deduccion || ! $deduccion->is_active) {
                continue;
            }

            $rubroId = $df->rubro_id;

            // Determinar la base de cálculo según el campo aplicar_a de la deducción
            if ($deduccion->aplicar_a === 'iva') {
                // Sumar ivafac de las facturas de este rubro
                $baseCalculo = 0;
                foreach ($pago->pagodetas as $detalle) {
                    if (($detalle->movirubro->rubro_id ?? null) === $rubroId) {
                        $baseCalculo += (float) $detalle->ivafac;
                    }
                }
            } else {
                // Por defecto: aplicar sobre la base (basefac)
                $baseCalculo = $valorPorRubro[$rubroId]['base_total'];
            }

            // Solo aplica si la base de cálculo supera la base mínima UVT
            if ($baseCalculo < $deduccion->base_minima_uvt) {
                continue;
            }

            $valorDeduccion = round($baseCalculo * ($deduccion->porcentaje / 100), 2);

            $valorPorRubro[$rubroId]['deducciones'][] = [
                'deduccion_id' => $deduccion->id,
                'nombre' => $deduccion->name,
                'tipo' => $deduccion->tipodeduccion->name ?? '-',
                'porcentaje' => $deduccion->porcentaje,
                'base_minima_uvt' => $deduccion->base_minima_uvt,
                'aplicar_a' => $deduccion->aplicar_a,
                'base_calculo' => $baseCalculo,
                'valor_calculado' => $valorDeduccion,
            ];

            $valorPorRubro[$rubroId]['total_deducciones'] += $valorDeduccion;
        }

        // Calcular valor neto por rubro (valor_total = valorfac, no basefac)
        foreach ($valorPorRubro as &$rubro) {
            $rubro['valor_neto'] = round($rubro['valor_total'] - $rubro['total_deducciones'], 2);
        }
        unset($rubro);

        // Resumen global (total facturado = suma de valorfac)
        $totalFacturado = array_sum(array_column($valorPorRubro, 'valor_total'));
        $totalDeducciones = array_sum(array_column($valorPorRubro, 'total_deducciones'));

        return [
            'pago_id' => $pago->id,
            'regional' => $pago->user->regional->name ?? '-',
            'tiene_deducciones' => $totalDeducciones > 0,
            'por_rubro' => array_values($valorPorRubro),
            'resumen' => [
                'total_facturado' => $totalFacturado,
                'total_deducciones' => $totalDeducciones,
                'valor_neto_pagar' => round($totalFacturado - $totalDeducciones, 2),
            ],
        ];
    }

    private function resultadoVacio(Pago $pago): array
    {
        return [
            'pago_id' => $pago->id,
            'regional' => '-',
            'tiene_deducciones' => false,
            'por_rubro' => [],
            'resumen' => [
                'total_facturado' => (float) $pago->total_pago,
                'total_deducciones' => 0,
                'valor_neto_pagar' => (float) $pago->total_pago,
            ],
        ];
    }
}
