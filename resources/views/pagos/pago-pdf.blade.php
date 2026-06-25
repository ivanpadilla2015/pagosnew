<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Pago N° {{ $pago->num_pago }} - Contrato {{ $pago->contrato->numcontrato }}</title>
    <style>
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 11px;
            color: #333;
            margin: 15px 25px;
            padding: 0;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #5b21b6;
            padding-bottom: 10px;
        }
        .header h1 {
            font-size: 18px;
            color: #5b21b6;
            margin-bottom: 5px;
        }
        .header p {
            font-size: 12px;
            color: #666;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        .info-table td {
            padding: 4px 8px;
            vertical-align: top;
            font-size: 11px;
        }
        .info-table td.label {
            font-weight: bold;
            color: #555;
            width: 25%;
            text-transform: uppercase;
            font-size: 10px;
        }
        .info-table td.value {
            color: #222;
            width: 25%;
        }
        .section-title {
            font-size: 13px;
            font-weight: bold;
            color: #5b21b6;
            border-bottom: 1px solid #ddd;
            padding-bottom: 4px;
            margin: 15px 0 8px 0;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        table.data-table th {
            background-color: #f3f4f6;
            font-size: 10px;
            text-transform: uppercase;
            font-weight: bold;
            color: #555;
            padding: 6px 6px;
            text-align: left;
            border: 1px solid #ddd;
        }
        table.data-table td {
            padding: 5px 6px;
            border: 1px solid #ddd;
            font-size: 10px;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .total-row { background-color: #f9fafb; font-weight: bold; }
        .deduccion-row { background-color: #fef3c7; }
        .neto-row { background-color: #d1fae5; font-weight: bold; }
        .badge-si { background-color: #d1fae5; color: #065f46; padding: 2px 8px; border-radius: 10px; font-size: 9px; font-weight: bold; }
        .badge-no { background-color: #fee2e2; color: #991b1b; padding: 2px 8px; border-radius: 10px; font-size: 9px; font-weight: bold; }
        .footer {
            margin-top: 20px;
            text-align: center;
            font-size: 9px;
            color: #999;
            border-top: 1px solid #ddd;
            padding-top: 8px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>COMPROBANTE DE PAGO</h1>
        <p>Pago N° {{ $pago->num_pago }} | Contrato N° {{ $pago->contrato->numcontrato }}</p>
    </div>

    <table class="info-table">
        <tr>
            <td class="label">N° Contrato:</td>
            <td class="value">{{ $pago->contrato->numcontrato }}</td>
            <td class="label">Proveedor:</td>
            <td class="value">{{ $pago->contrato->proveedor->nombre ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">NIT:</td>
            <td class="value">{{ $pago->contrato->proveedor->nit ?? '-' }}{{ $pago->contrato->proveedor->digver ? '-' . $pago->contrato->proveedor->digver : '' }}</td>
            <td class="label">Fecha de Pago:</td>
            <td class="value">{{ $pago->fecha_pago->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <td class="label">N° Pago:</td>
            <td class="value">{{ $pago->num_pago }}</td>
            <td class="label">Estado:</td>
            <td class="value">{{ ucfirst($pago->status) }}</td>
        </tr>
        <tr>
            <td class="label">Informe:</td>
            <td class="value">{{ $pago->informe_pert ?? '-' }}</td>
            <td class="label">Objeto:</td>
            <td class="value">{{ Str::limit($pago->contrato->objetocontrato ?? '-', 80) }}</td>
        </tr>
    </table>

    <div class="section-title">Detalle de Facturas</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>N° Factura</th>
                <th>Fecha</th>
                <th>Dependencia</th>
                <th>Uso</th>
                <th>Rubro</th>
                <th class="text-right">Base</th>
                <th class="text-right">IVA</th>
                <th class="text-right">Valor</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pago->pagodetas as $detalle)
                <tr>
                    <td>{{ $detalle->numfac }}</td>
                    <td>{{ $detalle->fechafac->format('d/m/Y') }}</td>
                    <td>{{ $detalle->dependencia->name ?? '-' }}</td>
                    <td>{{ $detalle->uso->nombre_uso ?? '-' }}</td>
                    <td>{{ $detalle->movirubro->rubro->nombre_rubro ?? '-' }}</td>
                    <td class="text-right">${{ number_format($detalle->basefac, 2, ',', '.') }}</td>
                    <td class="text-right">${{ number_format($detalle->ivafac, 2, ',', '.') }}</td>
                    <td class="text-right">${{ number_format($detalle->valorfac, 2, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center">No hay detalles registrados</td>
                </tr>
            @endforelse
            <tr class="total-row">
                <td colspan="6" class="text-right">TOTAL PAGO:</td>
                <td class="text-right">${{ number_format($pago->pagodetas->sum('basefac'), 2, ',', '.') }}</td>
                <td class="text-right">${{ number_format($pago->pagodetas->sum('ivafac'), 2, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    @if ($pago->pagodetarubros->count() > 0)
        <div class="section-title">Detalle de Rubros</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Rubro</th>
                    <th class="text-right">Valor</th>
                    <th class="text-right">Saldo Anterior</th>
                    <th class="text-right">Saldo Actual</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pago->pagodetarubros as $rubro)
                    <tr>
                        <td>{{ $rubro->rubro->nombre_rubro ?? '-' }}</td>
                        <td class="text-right">${{ number_format($rubro->valor_rubro, 2, ',', '.') }}</td>
                        <td class="text-right">${{ number_format($rubro->saldo_anterior, 2, ',', '.') }}</td>
                        <td class="text-right">${{ number_format($rubro->saldo_rubro, 2, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($pago->pagodetaregistros->count() > 0)
        <div class="section-title">Registros Asociados</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>N° Registro</th>
                    <th>Fecha</th>
                    <th class="text-right">Valor</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pago->pagodetaregistros as $registro)
                    <tr>
                        <td>{{ $registro->numero_reg }}</td>
                        <td>{{ $registro->fecha_reg->format('d/m/Y') }}</td>
                        <td class="text-right">${{ number_format($registro->valor_reg, 2, ',', '.') }}</td>
                        <td class="text-center">{{ $registro->estado ? 'Activo' : 'Inactivo' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- Sección de Deducciones Fiscales --}}
    @php
        $deduccionesData = $deducciones ?? null;
        $totalDedProveedor = $deduccionesProveedor['total'] ?? 0;
        $totalDedFiscal = $deduccionesData['resumen']['total_deducciones'] ?? 0;
        $totalFacturado = $deduccionesData['resumen']['total_facturado'] ?? $pago->total_pago;
        $totalDeduccionesGeneral = $totalDedFiscal + $totalDedProveedor;
        $valorNetoGeneral = $totalFacturado - $totalDeduccionesGeneral;
    @endphp

    @if ($deduccionesData && $deduccionesData['tiene_deducciones'])
        <div class="section-title">Deducciones Fiscales - Regional: {{ $deduccionesData['regional'] }}</div>

        @foreach ($deduccionesData['por_rubro'] as $rubroDed)
            @if (count($rubroDed['deducciones']) > 0)
                <table class="data-table">
                    <thead>
                        <tr>
                            <th colspan="5" style="background-color: #ede9fe; color: #5b21b6; font-size: 11px;">
                                Rubro: {{ $rubroDed['rubro_nombre'] }}
                            </th>
                        </tr>
                        <tr>
                            <th>Deducción</th>
                            <th>Tipo</th>
                            <th class="text-right">%</th>
                            <th class="text-right">Base</th>
                            <th class="text-right">Valor</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rubroDed['deducciones'] as $ded)
                            <tr>
                                <td>{{ $ded['nombre'] }}</td>
                                <td>{{ $ded['tipo'] }}</td>
                                <td class="text-right">{{ number_format($ded['porcentaje'], 2, ',', '.') }}%</td>
                                <td class="text-right">${{ number_format($ded['base_calculo'] ?? $ded['base_minima_uvt'], 2, ',', '.') }}</td>
                                <td class="text-right">${{ number_format($ded['valor_calculado'], 2, ',', '.') }}</td>
                            </tr>
                        @endforeach
                        <tr class="deduccion-row">
                            <td colspan="4" class="text-right">Total Deducciones {{ $rubroDed['rubro_nombre'] }}:</td>
                            <td class="text-right">-${{ number_format($rubroDed['total_deducciones'], 2, ',', '.') }}</td>
                        </tr>
                        <tr class="neto-row">
                            <td colspan="4" class="text-right">Valor Neto {{ $rubroDed['rubro_nombre'] }}:</td>
                            <td class="text-right">${{ number_format($rubroDed['valor_neto'], 2, ',', '.') }}</td>
                        </tr>
                    </tbody>
                </table>
            @endif
        @endforeach

        {{-- Resumen Global --}}
        <table class="data-table">
            <thead>
                <tr>
                    <th colspan="3" style="background-color: #5b21b6; color: #fff; font-size: 11px;">
                        RESUMEN DE DEDUCCIONES
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="font-weight: bold; width: 50%;">Total Facturado</td>
                    <td class="text-right" style="width: 25%;">${{ number_format($totalFacturado, 2, ',', '.') }}</td>
                    <td style="width: 25%;"></td>
                </tr>
                @if ($totalDedFiscal > 0)
                    <tr>
                        <td>Deducciones Fiscales (x Rubro)</td>
                        <td class="text-right">-${{ number_format($totalDedFiscal, 2, ',', '.') }}</td>
                        <td></td>
                    </tr>
                @endif
                @if ($totalDedProveedor > 0)
                    <tr>
                        <td>Deducciones Fiscales</td>
                        <td class="text-right">-${{ number_format($totalDedProveedor, 2, ',', '.') }}</td>
                        <td></td>
                    </tr>
                @endif
                <tr class="deduccion-row">
                    <td style="font-weight: bold;">Total Deducciones</td>
                    <td class="text-right">-${{ number_format($totalDeduccionesGeneral, 2, ',', '.') }}</td>
                    <td></td>
                </tr>
                <tr class="neto-row">
                    <td style="font-weight: bold;">VALOR NETO A PAGAR</td>
                    <td class="text-right">${{ number_format($valorNetoGeneral, 2, ',', '.') }}</td>
                    <td><span class="badge-si">CON DEDUCCIONES</span></td>
                </tr>
            </tbody>
        </table>
    @else
        @if ($totalDedProveedor > 0)
            {{-- Resumen Global (solo proveedor) --}}
            <table class="data-table">
                <thead>
                    <tr>
                        <th colspan="3" style="background-color: #5b21b6; color: #fff; font-size: 11px;">
                            RESUMEN DE DEDUCCIONES
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="font-weight: bold; width: 50%;">Total Facturado</td>
                        <td class="text-right" style="width: 25%;">${{ number_format($totalFacturado, 2, ',', '.') }}</td>
                        <td style="width: 25%;"></td>
                    </tr>
                    <tr>
                        <td>Deducciones por Proveedor</td>
                        <td class="text-right">-${{ number_format($totalDedProveedor, 2, ',', '.') }}</td>
                        <td></td>
                    </tr>
                    <tr class="deduccion-row">
                        <td style="font-weight: bold;">Total Deducciones</td>
                        <td class="text-right">-${{ number_format($totalDedProveedor, 2, ',', '.') }}</td>
                        <td></td>
                    </tr>
                    <tr class="neto-row">
                        <td style="font-weight: bold;">VALOR NETO A PAGAR</td>
                        <td class="text-right">${{ number_format($valorNetoGeneral, 2, ',', '.') }}</td>
                        <td><span class="badge-si">CON DEDUCCIONES</span></td>
                    </tr>
                </tbody>
            </table>
        @else
            <div class="section-title">Deducciones Fiscales</div>
            <table class="data-table">
                <tbody>
                    <tr>
                        <td style="text-align: center; padding: 10px;">
                            <span class="badge-no">SIN DEDUCCIONES DECLARADAS</span>
                            <br/>
                            <span style="font-size: 9px; color: #999;">Este pago no tiene deducciones fiscales aplicables para la regional del usuario.</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        @endif
    @endif

    {{-- Sección de Deducciones por Proveedor --}}
    @if (!empty($deduccionesProveedor) && count($deduccionesProveedor['deducciones']) > 0)
        <div class="section-title">Deducciones por Proveedor - {{ $pago->contrato->proveedor->nombre ?? '-' }}</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Deducción</th>
                    <th>Tipo</th>
                    <th class="text-right">%</th>
                    <th class="text-right">Base</th>
                    <th class="text-right">Valor</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($deduccionesProveedor['deducciones'] as $ded)
                    <tr>
                        <td>{{ $ded['nombre'] }}</td>
                        <td>{{ $ded['tipo'] }}</td>
                        <td class="text-right">{{ number_format($ded['porcentaje'], 2, ',', '.') }}%</td>
                        <td class="text-right">${{ number_format($ded['base_calculo'], 2, ',', '.') }}</td>
                        <td class="text-right">${{ number_format($ded['valor_calculado'], 2, ',', '.') }}</td>
                    </tr>
                @endforeach
                <tr class="deduccion-row">
                    <td colspan="4" class="text-right">Total Deducciones Proveedor:</td>
                    <td class="text-right">-${{ number_format($deduccionesProveedor['total'], 2, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>
    @endif

    <div class="footer">
        <p>Documento generado el {{ now()->format('d/m/Y H:i:s') }}</p>
    </div>
</body>
</html>
