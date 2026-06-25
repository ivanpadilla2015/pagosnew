<?php

use Livewire\Component;
use App\Models\Contrato;
use App\Services\DeduccionService;

new class extends Component
{
    public $numcontrato = '';
    public $contrato_id;
    public $contrato_encontrado = false;
    public $contrato_data = null;
    public $pagos = [];
    public $resultados_busqueda = [];

    public function buscarContrato()
    {
        if (strlen($this->numcontrato) < 2) {
            $this->resultados_busqueda = [];
            $this->contrato_encontrado = false;
            $this->contrato_data = null;
            $this->pagos = [];
            return;
        }

        $this->resultados_busqueda = Contrato::with(['proveedor'])
            ->where('numcontrato', 'like', '%' . $this->numcontrato . '%')
            ->limit(10)
            ->get()
            ->toArray();
    }

    public function seleccionarContrato($contratoId)
    {
        $contrato = Contrato::with(['proveedor', 'pagos.user.regional', 'pagos.pagodetas.dependencia', 'pagos.pagodetas.uso', 'pagos.pagodetas.movirubro.rubro'])->find($contratoId);

        if (! $contrato) {
            return;
        }

        $this->contrato_id = $contrato->id;
        $this->numcontrato = $contrato->numcontrato;
        $this->contrato_encontrado = true;
        $this->resultados_busqueda = [];
        $this->contrato_data = $contrato->toArray();

        $deduccionService = app(DeduccionService::class);

        $this->pagos = $contrato->pagos->map(function ($pago) use ($deduccionService) {
            $deducciones = $deduccionService->calcularDeducciones($pago);

            // Deducciones del proveedor
            $proveedor = $pago->contrato->proveedor ?? null;
            $totalDedProveedor = 0;
            if ($proveedor) {
                $dedProveedor = $proveedor->deducciones()->where('is_active', true)->get();
                foreach ($dedProveedor as $ded) {
                    $baseCalculo = 0;
                    foreach ($pago->pagodetas as $detalle) {
                        $baseCalculo += (float) ($ded->aplicar_a === 'iva' ? $detalle->ivafac : $detalle->basefac);
                    }
                    if ($baseCalculo >= $ded->base_minima_uvt) {
                        $totalDedProveedor += round($baseCalculo * ($ded->porcentaje / 100), 2);
                    }
                }
            }

            $totalDeducciones = $deducciones['resumen']['total_deducciones'] + $totalDedProveedor;

            return [
                'id' => $pago->id,
                'num_pago' => $pago->num_pago,
                'fecha_pago' => $pago->fecha_pago?->format('d/m/Y'),
                'total_pago' => $pago->total_pago,
                'status' => $pago->status,
                'informe_pert' => $pago->informe_pert,
                'tiene_deducciones' => $totalDeducciones > 0,
                'total_deducciones' => $totalDeducciones,
                'valor_neto' => $deducciones['resumen']['total_facturado'] - $totalDeducciones,
                'detalles' => $pago->pagodetas->map(function ($d) {
                    return [
                        'numfac' => $d->numfac,
                        'fechafac' => $d->fechafac?->format('d/m/Y'),
                        'valorfac' => $d->valorfac,
                        'dependencia' => $d->dependencia->name ?? '-',
                        'uso' => $d->uso->nombre_uso ?? '-',
                        'rubro' => $d->movirubro->rubro->nombre_rubro ?? '-',
                    ];
                })->toArray(),
            ];
        })->toArray();
    }
};
?>

<div>
    <div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-9xl mx-auto">
        <div class="sm:flex sm:justify-between sm:items-center mb-8">
            <div class="mb-4 sm:mb-0">
                <h1 class="text-2xl md:text-3xl text-gray-800 dark:text-gray-100 font-bold">Imprimir Pagos</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Buscar contrato e imprimir pagos</p>
            </div>
        </div>

        @if (session()->has('message'))
            <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700 dark:bg-green-900/30 dark:text-green-400">
                {{ session('message') }}
            </div>
        @endif

        @if (session()->has('error'))
            <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700 dark:bg-red-900/30 dark:text-red-400">
                {{ session('error') }}
            </div>
        @endif

        <div class="bg-white dark:bg-gray-800 shadow-sm rounded-xl p-6 mb-6">
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Número de Contrato</label>
            <div class="relative">
                <input
                    type="text"
                    wire:model.live="numcontrato"
                    wire:input="buscarContrato"
                    placeholder="Digite el número del contrato..."
                    class="w-full max-w-md rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 focus:border-violet-500 focus:ring-violet-500"
                />
                @if (!empty($resultados_busqueda))
                    <div class="absolute z-10 mt-1 w-full max-w-md bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg shadow-lg max-h-60 overflow-auto">
                        @foreach ($resultados_busqueda as $resultado)
                            <button
                                wire:click="seleccionarContrato({{ $resultado['id'] }})"
                                class="w-full text-left px-4 py-2 hover:bg-violet-50 dark:hover:bg-violet-900/20 text-gray-700 dark:text-gray-300 text-sm border-b border-gray-100 dark:border-gray-600 last:border-b-0"
                            >
                                <span class="font-medium">{{ $resultado['numcontrato'] }}</span>
                                <span class="text-gray-500 dark:text-gray-400 ml-2">- {{ $resultado['proveedor']['nombre'] ?? 'Sin proveedor' }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        @if ($contrato_encontrado && $contrato_data)
            <div class="bg-white dark:bg-gray-800 shadow-sm rounded-xl p-6 mb-6">
                <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-100 mb-4">Datos del Contrato</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                    <div>
                        <span class="text-gray-500 dark:text-gray-400">N° Contrato:</span>
                        <p class="font-medium text-gray-800 dark:text-gray-100">{{ $contrato_data['numcontrato'] }}</p>
                    </div>
                    <div>
                        <span class="text-gray-500 dark:text-gray-400">Proveedor:</span>
                        <p class="font-medium text-gray-800 dark:text-gray-100">{{ $contrato_data['proveedor']['nombre'] ?? '-' }}</p>
                    </div>
                    <div>
                        <span class="text-gray-500 dark:text-gray-400">Objeto:</span>
                        <p class="font-medium text-gray-800 dark:text-gray-100">{{ Str::limit($contrato_data['objetocontrato'] ?? '-', 80) }}</p>
                    </div>
                </div>
            </div>

            @if (count($pagos) > 0)
                <div class="bg-white dark:bg-gray-800 shadow-sm rounded-xl overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                        <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-100">Pagos del Contrato ({{ count($pagos) }})</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 dark:bg-gray-700/50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">N° Pago</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Fecha</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Total</th>
                                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Deducciones</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Valor Neto</th>
                                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Estado</th>
                                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Imprimir</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach ($pagos as $pago)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                        <td class="px-6 py-4 whitespace-nowrap text-gray-800 dark:text-gray-100 font-medium">{{ $pago['num_pago'] }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-gray-600 dark:text-gray-300">{{ $pago['fecha_pago'] }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-gray-800 dark:text-gray-100 text-right">${{ number_format($pago['total_pago'], 2, ',', '.') }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-center">
                                            @if ($pago['tiene_deducciones'])
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-400">
                                                    -${{ number_format($pago['total_deducciones'], 2, ',', '.') }}
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400">
                                                    Sin deducciones
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right font-medium text-green-700 dark:text-green-400">
                                            ${{ number_format($pago['valor_neto'], 2, ',', '.') }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            @if ($pago['status'] === 'confirmado')
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400">Confirmado</span>
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400">Borrador</span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-center">
                                            <a href="{{ route('pagos.imprimir-pdf', $pago['id']) }}" target="_blank"
                                               class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-violet-600 hover:bg-violet-700 text-white text-xs font-medium rounded-lg transition">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                                                </svg>
                                                Imprimir
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @else
                <div class="bg-white dark:bg-gray-800 shadow-sm rounded-xl p-6 text-center">
                    <p class="text-gray-500 dark:text-gray-400">Este contrato no tiene pagos registrados.</p>
                </div>
            @endif
        @endif
    </div>
</div>
