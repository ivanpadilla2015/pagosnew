<?php

use Livewire\Component;
use App\Models\Contrato;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public $search = '';
    public $sortField = 'numcontrato';
    public $sortDirection = 'asc';

    #[Computed]
    public function contratos()
    {
        return Contrato::with(['proveedor', 'registros.tiporegistro', 'registros.movirubros.rubro'])
            ->select('contratos.*')
            ->selectRaw('(SELECT COALESCE(SUM(total_pago), 0) FROM pagos WHERE pagos.contrato_id = contratos.id) as total_pagos_calc')
            ->where('numcontrato', 'like', '%' . $this->search . '%')
            ->orWhereHas('proveedor', fn ($q) => $q->where('nombre', 'like', '%' . $this->search . '%'))
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate(15);
    }

    public function sortBy($field)
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    /**
     * Get the total value of a contract (Initial + Aditions).
     * Primer Registro = initial value, Adicion = additional value.
     */
    public function getValorInicial(Contrato $contrato): float
    {
        $valorInicial = 0;
        $adiciones = 0;

        foreach ($contrato->registros as $registro) {
            if ($registro->tiporegistro_id == 1) { // Primer Registro
                $valorInicial = $registro->valor_reg;
            } elseif ($registro->tiporegistro_id == 2) { // Adición
                $adiciones += $registro->valor_reg;
            }
        }

        return $valorInicial + $adiciones;
    }

    /**
     * Get the total paid (total facturado) for a contract.
     * Uses subquery calculated by the database (optimized).
     */
    public function getTotalPagos(Contrato $contrato): float
    {
        return (float) ($contrato->total_pagos_calc ?? 0);
    }

    /**
     * Calculate the saldo (balance) of a contract from movirubros.
     *
     * The saldo is the sum of all saldo_rubro from movirubros,
     * because that's where payments are deducted.
     * If calculated from registros, it wouldn't reflect payments made.
     */
    public function calcularSaldo(Contrato $contrato): float
    {
        $saldo = 0;

        foreach ($contrato->registros as $registro) {
            foreach ($registro->movirubros as $movirubro) {
                $saldo += $movirubro->saldo_rubro;
            }
        }

        return $saldo;
    }

    /**
     * Get the color class based on the saldo percentage.
     * Green: > 50% remaining
     * Red: <= 50% remaining
     */
    public function getColorClass(float $valorInicial, float $saldo): string
    {
        if ($valorInicial <= 0) {
            return 'text-gray-600 dark:text-gray-400';
        }

        $porcentaje = ($saldo / $valorInicial) * 100;

        if ($porcentaje > 50) {
            return 'text-green-600 dark:text-green-400 bg-green-50 dark:bg-green-900/20';
        } else {
            return 'text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-900/20';
        }
    }

    /**
     * Get the percentage bar color class.
     */
    public function getBarColorClass(float $valorInicial, float $saldo): string
    {
        if ($valorInicial <= 0) {
            return 'bg-gray-400';
        }

        $porcentaje = ($saldo / $valorInicial) * 100;

        if ($porcentaje > 50) {
            return 'bg-green-500';
        } else {
            return 'bg-red-500';
        }
    }

    /**
     * Get the percentage of saldo remaining (porcentaje por ejecutar).
     */
    public function getPorcentaje(float $valorInicial, float $saldo): float
    {
        if ($valorInicial <= 0) {
            return 0;
        }

        return round(($saldo / $valorInicial) * 100, 1);
    }

    /**
     * Get the percentage executed (porcentaje ejecutado).
     * This is the opposite of getPorcentaje: 100 - remaining.
     */
    public function getPorcentajeEjecutado(float $valorInicial, float $saldo): float
    {
        if ($valorInicial <= 0) {
            return 0;
        }

        $porcentajeRestante = ($saldo / $valorInicial) * 100;

        return round(100 - $porcentajeRestante, 1);
    }
};
?>

<div>
    <div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-9xl mx-auto">
        {{-- Header --}}
        <div class="sm:flex sm:justify-between sm:items-center mb-8">
            <div class="mb-4 sm:mb-0">
                <h1 class="text-2xl md:text-3xl text-gray-800 dark:text-gray-100 font-bold">Reporte de Contratos</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Vista general de contratos con saldo y estado</p>
            </div>
        </div>

        {{-- Legend --}}
        <div class="mb-6 flex flex-wrap gap-4">
            <div class="flex items-center gap-2">
                <span class="w-3 h-3 rounded-full bg-blue-500"></span>
                <span class="text-sm text-gray-600 dark:text-gray-400">Ejecutado</span>
            </div>
            <div class="flex items-center gap-2">
                <span class="w-3 h-3 rounded-full bg-orange-500"></span>
                <span class="text-sm text-gray-600 dark:text-gray-400">Por ejecutar (>50%)</span>
            </div>
            <div class="flex items-center gap-2">
                <span class="w-3 h-3 rounded-full bg-red-500"></span>
                <span class="text-sm text-gray-600 dark:text-gray-400">Por ejecutar (≤50%)</span>
            </div>
        </div>

        {{-- Table --}}
        <div class="bg-white dark:bg-gray-800 rounded-sm border border-gray-200 dark:border-gray-700">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 px-6 py-5 border-b border-gray-200 dark:border-gray-700">
                <div class="w-full sm:max-w-xs">
                    <x-input type="text" wire:model.live="search" placeholder="Buscar por contrato o proveedor..." />
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 border-b border-gray-200 dark:border-gray-700">
                            <th wire:click="sortBy('numcontrato')" class="cursor-pointer px-6 py-4 text-left">
                                N° Contrato
                                @if ($sortField === 'numcontrato')
                                    <span class="ml-1">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </th>
                            <th class="px-6 py-4 text-left">Proveedor</th>
                            <th class="px-6 py-4 text-left">Objeto</th>
                            <th wire:click="sortBy('valor_poliza_asegurado')" class="cursor-pointer px-6 py-4 text-right">
                                Valor Contrato
                                @if ($sortField === 'valor_poliza_asegurado')
                                    <span class="ml-1">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </th>
                            <th class="px-6 py-4 text-right">Total Pagos</th>
                            <th class="px-6 py-4 text-right">Saldo</th>
                            <th class="px-6 py-4 text-center">% Ejecutado</th>
                            <th class="px-6 py-4 text-center">Estado</th>
                            <th class="px-6 py-4 text-center">Registros</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse ($this->contratos as $contrato)
                            @php
                                $valorInicial = $this->getValorInicial($contrato);
                                $totalPagos = $this->getTotalPagos($contrato);
                                $saldo = $this->calcularSaldo($contrato);
                                $porcentajeRestante = $this->getPorcentaje($valorInicial, $saldo);
                                $porcentajeEjecutado = $this->getPorcentajeEjecutado($valorInicial, $saldo);
                                $colorClass = $this->getColorClass($valorInicial, $saldo);
                                $barColorClass = $this->getBarColorClass($valorInicial, $saldo);
                            @endphp
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                <td class="px-6 py-4 whitespace-nowrap font-medium text-gray-900 dark:text-gray-100">
                                    {{ $contrato->numcontrato }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    {{ $contrato->proveedor->nombre ?? '-' }}
                                </td>
                                <td class="px-6 py-4 max-w-xs truncate" title="{{ $contrato->objetocontrato }}">
                                    {{ Str::limit($contrato->objetocontrato, 50) ?: '-' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right font-medium">
                                    ${{ number_format($valorInicial, 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right font-medium text-blue-600 dark:text-blue-400">
                                    ${{ number_format($totalPagos, 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    <span class="inline-flex items-center px-3 py-1 rounded-lg text-sm font-bold {{ $colorClass }}">
                                        ${{ number_format($saldo, 0, ',', '.') }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex flex-col items-center gap-1">
                                        <span class="text-xs font-medium text-blue-600 dark:text-blue-400">{{ $porcentajeEjecutado }}% ejecutado</span>
                                        <div class="w-16 h-2 bg-gray-200 dark:bg-gray-600 rounded-full overflow-hidden">
                                            <div class="h-full transition-all duration-300 {{ $porcentajeRestante <= 50 ? 'bg-red-500' : 'bg-blue-500' }}" style="width: {{ min($porcentajeEjecutado, 100) }}%"></div>
                                        </div>
                                        <span class="text-[10px] {{ $porcentajeRestante <= 50 ? 'text-red-500 dark:text-red-400 font-medium' : 'text-orange-500 dark:text-orange-400' }}">{{ $porcentajeRestante }}% por ejecutar</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    @if ($contrato->fecha_fin_contrato && $contrato->fecha_fin_contrato->isPast())
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-400">
                                            Vencido
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400">
                                            Vigente
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300">
                                        {{ $contrato->registros->count() }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                    No se encontraron contratos.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                {{ $this->contratos->links() }}
            </div>
        </div>
    </div>
</div>
