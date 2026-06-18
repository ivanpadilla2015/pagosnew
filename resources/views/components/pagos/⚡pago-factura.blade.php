<?php

use Livewire\Component;
use App\Models\Pago;
use App\Models\Contrato;
use App\Models\Registro;
use App\Models\Pagodeta;
use App\Models\Factura;
use App\Models\Dependencia;
use App\Models\uso;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public $search = '';
    public $sortField = 'id';
    public $sortDirection = 'desc';

    // Modal states
    public $pago_id;
    public $showFormModal = false;
    public $showDeleteModal = false;
    public $confirmDeleteId = null;
    public $editing = false;

    // Form fields
    public $num_pago;
    public $fecha_pago;
    public $total_pago = 0;
    public $informe_pert;
    public $contrato_id;

    // Búsqueda de contrato
    public $numcontrato = '';
    public $contrato_encontrado = false;
    public $resultados_busqueda = [];

    // Datos del contrato seleccionado
    public $contrato_data = null;
    public $registros = [];
    public $valor_total_contrato = 0;
    public $saldo_contrato = 0;
    public $editando_informe = false;

    // ========================================
    // DETALLE DE PAGO DE FACTURAS (pagodeta)
    // ========================================
    public $detalles = [];
    public $new_numfac = '';
    public $new_fechafac = '';
    public $new_valorfac = 0;
    public $new_dependencia_id = '';
    public $new_uso_id = '';
    public $new_movirubro_id = '';
    public $showDetalleModal = false;
    public $usos_select = [];

    #[Computed]
    public function dependencias()
    {
        return Dependencia::orderBy('name')->get();
    }

    public function updatedNewMovirubroId()
    {
        $this->new_uso_id = '';
        $this->cargarUsos();
    }

    private function cargarUsos(): void
    {
        if (! $this->new_movirubro_id) {
            $this->usos_select = [];
            return;
        }

        $movirubro = \App\Models\Movirubro::with(['rubro.usos'])->find($this->new_movirubro_id);
        if (! $movirubro || ! $movirubro->rubro) {
            $this->usos_select = [];
            return;
        }

        $this->usos_select = $movirubro->rubro->usos->toArray();
    }

    public function addDetalle()
    {
        $validator = \Validator::make([
            'new_numfac' => $this->new_numfac,
            'new_fechafac' => $this->new_fechafac,
            'new_valorfac' => $this->new_valorfac,
            'new_dependencia_id' => $this->new_dependencia_id,
            'new_uso_id' => $this->new_uso_id,
            'new_movirubro_id' => $this->new_movirubro_id,
        ], [
            'new_numfac' => 'required|string|max:255',
            'new_fechafac' => 'required|date',
            'new_valorfac' => 'required|numeric|min:0.01',
            'new_dependencia_id' => 'required|exists:dependencias,id',
            'new_uso_id' => 'required|exists:usos,id',
            'new_movirubro_id' => 'required|exists:movirubros,id',
        ]);

        if ($validator->fails()) {
            session()->flash('error', $validator->errors()->first());
            return;
        }

        $movirubro = \App\Models\Movirubro::with(['rubro'])->find($this->new_movirubro_id);
        $dependencia = Dependencia::find($this->new_dependencia_id);
        $uso = uso::find($this->new_uso_id);

        $this->detalles[] = [
            'numfac' => $this->new_numfac,
            'fechafac' => $this->new_fechafac,
            'valorfac' => $this->new_valorfac,
            'dependencia_id' => $this->new_dependencia_id,
            'dependencia_nombre' => $dependencia->name ?? '',
            'uso_id' => $this->new_uso_id,
            'uso_nombre' => $uso->nombre_uso ?? '',
            'movirubro_id' => $this->new_movirubro_id,
            'movirubro_info' => $movirubro->rubro->nombre_rubro ?? '',
            'saldo_rubro' => $movirubro->saldo_rubro ?? 0,
        ];

        $this->reset(['new_numfac', 'new_fechafac', 'new_valorfac', 'new_dependencia_id', 'new_uso_id', 'new_movirubro_id']);
        $this->recalcularTotal();
    }

    public function removeDetalle($index)
    {
        unset($this->detalles[$index]);
        $this->detalles = array_values($this->detalles);
        $this->recalcularTotal();
    }

    private function recalcularTotal(): void
    {
        $this->total_pago = collect($this->detalles)->sum('valorfac');
    }

    private function guardarDetalleFacturas(Pago $pago): void
    {
        foreach ($this->detalles as $detalle) {
            // Generar código de factura única
            $codigoFactura = $detalle['numfac'] . '_' . $this->contrato_data['proveedor_id'] . '_' . date('Y');

            // Buscar o crear factura
            $factura = Factura::firstOrCreate(
                ['numfac' => $codigoFactura],
                [
                    'fechafac' => $detalle['fechafac'],
                    'status' => true,
                    'contrato_id' => $this->contrato_id,
                    'pago_id' => $pago->id,
                ]
            );

            // Crear detalle
            Pagodeta::create([
                'numfac' => $detalle['numfac'],
                'fechafac' => $detalle['fechafac'],
                'valorfac' => $detalle['valorfac'],
                'informe_pert' => $this->informe_pert,
                'contrato_id' => $this->contrato_id,
                'dependencia_id' => $detalle['dependencia_id'],
                'uso_id' => $detalle['uso_id'],
                'movirubro_id' => $detalle['movirubro_id'],
                'pago_id' => $pago->id,
            ]);
        }
    }

    public function abrirDetalleModal()
    {
        $this->reset(['new_numfac', 'new_fechafac', 'new_valorfac', 'new_dependencia_id', 'new_uso_id', 'new_movirubro_id']);
        $this->showDetalleModal = true;
    }

    public function cerrarDetalleModal()
    {
        $this->showDetalleModal = false;
    }

    #[Computed]
    public function saldoColorClass(): string
    {
        if ($this->valor_total_contrato <= 0) {
            return 'gray';
        }

        $porcentaje = ($this->saldo_contrato / $this->valor_total_contrato) * 100;

        return $porcentaje > 50 ? 'green' : 'red';
    }

    #[Computed]
    public function saldoPorcentaje(): float
    {
        if ($this->valor_total_contrato <= 0) {
            return 0;
        }

        return round(($this->saldo_contrato / $this->valor_total_contrato) * 100, 1);
    }

    #[Computed]
    public function pagos()
    {
        return Pago::with(['contrato.proveedor'])
            ->whereHas('contrato', fn ($q) => $q->where('numcontrato', 'like', '%' . $this->search . '%'))
            ->orWhere('num_pago', 'like', '%' . $this->search . '%')
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate(10);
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

    public function create()
    {
        $this->resetInputFields();
        $this->editing = false;
        $this->showFormModal = true;
    }

    public function buscarContrato()
    {
        if (strlen($this->numcontrato) < 2) {
            $this->resultados_busqueda = [];
            $this->contrato_encontrado = false;
            $this->contrato_data = null;
            $this->registros = [];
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
        $contrato = Contrato::with(['proveedor', 'registros.tiporegistro', 'registros.movirubros.rubro'])->find($contratoId);

        if ($contrato) {
            $this->contrato_id = $contrato->id;
            $this->numcontrato = $contrato->numcontrato;
            $this->contrato_encontrado = true;
            $this->resultados_busqueda = [];
            $this->contrato_data = $contrato->toArray();

            // Incrementar cansecu_pagos y usar como número de pago
            $nuevoConsecutivo = ($contrato->cansecu_pagos ?? 0) + 1;
            $this->num_pago = (string) $nuevoConsecutivo;

            // Establecer informe_pert desde cansecu_infor (o 1 si es 0)
            $this->informe_pert = ($contrato->cansecu_infor ?? 0) > 0 ? $contrato->cansecu_infor : 1;

            $this->registros = $contrato->registros->map(function ($registro) {
                return [
                    'id' => $registro->id,
                    'numero_reg' => $registro->numero_reg,
                    'fecha_reg' => $registro->fecha_reg?->format('d/m/Y'),
                    'valor_reg' => $registro->valor_reg,
                    'tiporegistro' => $registro->tiporegistro->name ?? '-',
                    'tiporegistro_id' => $registro->tiporegistro_id,
                    'movirubros' => $registro->movirubros->map(function ($m) {
                        return [
                            'id' => $m->id,
                            'codigo_rubro' => $m->rubro->codigo_rubro ?? '-',
                            'nombre_rubro' => $m->rubro->nombre_rubro ?? '-',
                            'valor_rubro' => $m->valor_rubro,
                            'saldo_rubro' => $m->saldo_rubro,
                        ];
                    })->toArray(),
                ];
            })->toArray();

            // Calcular valor total y saldo del contrato
            $this->calcularValoresContrato($contrato);
        }
    }

    private function calcularValoresContrato(Contrato $contrato): void
    {
        $valorInicial = 0;
        $adiciones = 0;
        $reducciones = 0;

        foreach ($contrato->registros as $registro) {
            if ($registro->tiporegistro_id == 1) { // Primer Registro
                $valorInicial = $registro->valor_reg;
            } elseif ($registro->tiporegistro_id == 2) { // Adición
                $adiciones += $registro->valor_reg;
            } elseif ($registro->tiporegistro_id == 3) { // Reducción
                $reducciones += $registro->valor_reg;
            }
        }

        $this->valor_total_contrato = $valorInicial + $adiciones;
        $this->saldo_contrato = $valorInicial + $adiciones - $reducciones;
    }

    public function store()
    {
        $validator = \Validator::make([
            'contrato_id' => $this->contrato_id,
            'num_pago' => $this->num_pago,
            'fecha_pago' => $this->fecha_pago,
        ], [
            'contrato_id' => 'required|exists:contratos,id',
            'num_pago' => 'required|string|max:255',
            'fecha_pago' => 'required|date',
        ]);

        if ($validator->fails()) {
            session()->flash('error', $validator->errors()->first());
            return;
        }

        // Calcular total desde los detalles
        $totalDetalles = collect($this->detalles)->sum('valorfac');
        if ($totalDetalles <= 0) {
            session()->flash('error', 'Debe agregar al menos un detalle de factura.');
            return;
        }

        // Guardar el pago como borrador
        $pago = Pago::create([
            'num_pago' => $this->num_pago,
            'fecha_pago' => $this->fecha_pago,
            'total_pago' => $totalDetalles,
            'informe_pert' => $this->informe_pert,
            'contrato_id' => $this->contrato_id,
            'user_id' => auth()->id(),
            'status' => 'borrador',
        ]);

        // Guardar detalles de facturas
        $this->guardarDetalleFacturas($pago);

        // Incrementar cansecu_pagos en el contrato
        $contrato = Contrato::findOrFail($this->contrato_id);
        $contrato->update([
            'cansecu_pagos' => $this->num_pago,
        ]);

        session()->flash('message', 'Pago guardado como borrador. Puede agregar más facturas o confirmar el pago.');
        $this->showFormModal = false;
        $this->editing = false;
        $this->resetInputFields();
    }

    public function edit($id)
    {
        $pago = Pago::with(['contrato.proveedor', 'contrato.registros.tiporegistro', 'pagodetas'])->findOrFail($id);

        // No permitir editar pagos confirmados
        if ($pago->isConfirmado()) {
            session()->flash('error', 'No se puede editar un pago confirmado.');
            return;
        }

        $this->pago_id = $pago->id;
        $this->contrato_id = $pago->contrato_id;
        $this->num_pago = $pago->num_pago;
        $this->fecha_pago = $pago->fecha_pago?->format('Y-m-d');
        $this->total_pago = $pago->total_pago;
        $this->informe_pert = $pago->informe_pert;

        // Cargar datos del contrato
        $this->numcontrato = $pago->contrato->numcontrato ?? '';
        $this->contrato_encontrado = true;
        $this->contrato_data = $pago->contrato->toArray();

        // Cargar detalles existentes
        $this->detalles = $pago->pagodetas->map(fn($d) => [
            'id' => $d->id,
            'numfac' => $d->numfac,
            'fechafac' => $d->fechafac?->format('Y-m-d'),
            'valorfac' => $d->valorfac,
            'dependencia_id' => $d->dependencia_id,
            'dependencia_nombre' => $d->dependencia->name ?? '',
            'uso_id' => $d->uso_id,
            'uso_nombre' => $d->uso->nombre_uso ?? '',
            'movirubro_id' => $d->movirubro_id,
            'movirubro_info' => $d->movirubro->rubro->nombre_rubro ?? '',
            'saldo_rubro' => $d->movirubro->saldo_rubro ?? 0,
        ])->toArray();

        // Calcular valores del contrato
        $this->calcularValoresContrato($pago->contrato);

        $this->editing = true;
        $this->showFormModal = true;
    }

    public function update()
    {
        $validator = \Validator::make([
            'contrato_id' => $this->contrato_id,
            'num_pago' => $this->num_pago,
            'fecha_pago' => $this->fecha_pago,
        ], [
            'contrato_id' => 'required|exists:contratos,id',
            'num_pago' => 'required|string|max:255',
            'fecha_pago' => 'required|date',
        ]);

        if ($validator->fails()) {
            session()->flash('error', $validator->errors()->first());
            return;
        }

        $pago = Pago::findOrFail($this->pago_id);

        // No permitir actualizar pagos confirmados
        if ($pago->isConfirmado()) {
            session()->flash('error', 'No se puede actualizar un pago confirmado.');
            return;
        }

        // Calcular total desde los detalles
        $totalDetalles = collect($this->detalles)->sum('valorfac');
        if ($totalDetalles <= 0) {
            session()->flash('error', 'Debe agregar al menos un detalle de factura.');
            return;
        }

        $pago->update([
            'num_pago' => $this->num_pago,
            'fecha_pago' => $this->fecha_pago,
            'total_pago' => $totalDetalles,
            'informe_pert' => $this->informe_pert,
            'contrato_id' => $this->contrato_id,
        ]);

        // Eliminar detalles anteriores y guardar los actuales
        $pago->pagodetas()->delete();
        $this->guardarDetalleFacturas($pago);

        session()->flash('message', 'Pago actualizado exitosamente.');
        $this->showFormModal = false;
        $this->editing = false;
        $this->resetInputFields();
    }

    public function confirmarPago($id)
    {
        $pago = Pago::findOrFail($id);

        if ($pago->isConfirmado()) {
            session()->flash('error', 'El pago ya está confirmado.');
            return;
        }

        $pago->update(['status' => 'confirmado']);

        session()->flash('message', 'Pago confirmado exitosamente. Ya no se puede modificar.');
        $this->showFormModal = false;
        $this->editing = false;
        $this->resetInputFields();
    }

    public function confirmDelete($id)
    {
        $this->confirmDeleteId = $id;
        $this->showDeleteModal = true;
    }

    public function delete()
    {
        $pago = Pago::findOrFail($this->confirmDeleteId);
        $pago->pagodetas()->delete();
        $pago->pagodetaregistros()->delete();
        $pago->pagodetarubros()->delete();
        $pago->delete();

        session()->flash('message', 'Pago eliminado exitosamente.');
        $this->confirmDeleteId = null;
        $this->showDeleteModal = false;
    }

    public function toggleEditarInforme()
    {
        $this->editando_informe = ! $this->editando_informe;
    }

    public function closeModal()
    {
        $this->showFormModal = false;
        $this->showDeleteModal = false;
        $this->editing = false;
        $this->resetInputFields();
    }

    public function updatedShowFormModal($value)
    {
        if (! $value) {
            $this->editing = false;
        }
    }

    public function updatedShowDeleteModal($value)
    {
        if (! $value) {
            $this->confirmDeleteId = null;
        }
    }

    private function resetInputFields(): void
    {
        $this->reset();
        $this->numcontrato = '';
        $this->contrato_encontrado = false;
        $this->contrato_data = null;
        $this->registros = [];
        $this->resultados_busqueda = [];
        $this->valor_total_contrato = 0;
        $this->saldo_contrato = 0;
        $this->editando_informe = false;
        $this->detalles = [];
        $this->showDetalleModal = false;
    }
};
?>

<div>
    <div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-9xl mx-auto">
        <div class="sm:flex sm:justify-between sm:items-center mb-8">
            <div class="mb-4 sm:mb-0">
                <h1 class="text-2xl md:text-3xl text-gray-800 dark:text-gray-100 font-bold">Pagos de Facturas</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Gestión de pagos de facturas</p>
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

        {{-- Tabla de listado --}}
        <div class="bg-white dark:bg-gray-800 rounded-sm border border-gray-200 dark:border-gray-700">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 px-6 py-5 border-b border-gray-200 dark:border-gray-700">
                <div class="w-full sm:max-w-xs">
                    <x-input type="text" wire:model.live="search" placeholder="Buscar por contrato o N° pago..." />
                </div>
                <x-button wire:click="create">
                    <svg class="w-4 h-4 fill-current shrink-0" viewBox="0 0 16 16">
                        <path d="M15 7H9V1c0-.6-.4-1-1-1S7 .4 7 1v6H1c-.6 0-1 .4-1 1s.4 1 1 1h6v6c0 .6.4 1 1 1s1-.4 1-1V9h6c.6 0 1-.4 1-1s-.4-1-1-1z" />
                    </svg>
                    <span class="ml-2">Nuevo Pago</span>
                </x-button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 border-b border-gray-200 dark:border-gray-700">
                            <th wire:click="sortBy('id')" class="cursor-pointer px-6 py-4 text-left">
                                ID
                                @if ($sortField === 'id')
                                    <span class="ml-1">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </th>
                            <th class="px-6 py-4 text-left">N° Pago</th>
                            <th class="px-6 py-4 text-left">Contrato</th>
                            <th class="px-6 py-4 text-left">Proveedor</th>
                            <th wire:click="sortBy('fecha_pago')" class="cursor-pointer px-6 py-4 text-left">
                                Fecha
                                @if ($sortField === 'fecha_pago')
                                    <span class="ml-1">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </th>
                            <th wire:click="sortBy('total_pago')" class="cursor-pointer px-6 py-4 text-right">
                                Total
                                @if ($sortField === 'total_pago')
                                    <span class="ml-1">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </th>
                            <th class="px-6 py-4 text-center">Estado</th>
                            <th class="px-6 py-4 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse ($this->pagos as $pago)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                <td class="px-6 py-4 whitespace-nowrap">{{ $pago->id }}</td>
                                <td class="px-6 py-4 whitespace-nowrap font-medium text-gray-900 dark:text-gray-100">
                                    {{ $pago->num_pago }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $pago->contrato->numcontrato ?? '-' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $pago->contrato->proveedor->nombre ?? '-' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $pago->fecha_pago?->format('d/m/Y') }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">${{ number_format($pago->total_pago, 0, ',', '.') }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    @if ($pago->status === 'confirmado')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400">
                                            Confirmado
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400">
                                            Borrador
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    <div class="flex items-center justify-center gap-1">
                                        @if ($pago->status !== 'confirmado')
                                            <button wire:click="edit({{ $pago->id }})" class="inline-flex items-center gap-1 px-2 py-1 text-xs font-medium text-indigo-600 bg-indigo-50 rounded hover:bg-indigo-100 dark:bg-indigo-900/20 dark:text-indigo-400 transition" title="Editar">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                                Editar
                                            </button>
                                            <button wire:click="confirmarPago({{ $pago->id }})" class="inline-flex items-center gap-1 px-2 py-1 text-xs font-medium text-green-600 bg-green-50 rounded hover:bg-green-100 dark:bg-green-900/20 dark:text-green-400 transition" title="Confirmar Pago">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                                </svg>
                                            </button>
                                            <button wire:click="confirmDelete({{ $pago->id }})" class="inline-flex items-center gap-1 px-2 py-1 text-xs font-medium text-red-600 bg-red-50 rounded hover:bg-red-100 dark:bg-red-900/20 dark:text-red-400 transition" title="Eliminar">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        @else
                                            <span class="text-xs text-gray-500 dark:text-gray-400 italic">Solo lectura</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                    No se encontraron pagos.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                {{ $this->pagos->links() }}
            </div>
        </div>

        {{-- Modal Formulario --}}
        <div wire:ignore.self wire:key="form-modal"
            x-data="{ show: @entangle('showFormModal') }"
            x-show="show"
            @keydown.escape.window="show = false"
            class="fixed inset-0 z-50 overflow-y-auto px-4 py-6 sm:px-0">
            <div class="fixed inset-0 bg-gray-500 opacity-75 dark:bg-gray-900"
                x-show="show"
                x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
            </div>
            <div x-show="show"
                class="mb-6 w-full max-w-5xl mx-auto bg-white rounded-lg overflow-hidden shadow-xl transition-all dark:bg-gray-800 relative"
                x-trap.inert.noscroll="show"
                x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">
                <div class="px-6 py-4 max-h-[80vh] overflow-y-auto">
                    <div class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">
                        {{ $editing ? 'Editar Pago' : 'Crear Nuevo Pago' }}
                    </div>

                    @if (session()->has('error'))
                        <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700 dark:bg-red-900/30 dark:text-red-400">
                            {{ session('error') }}
                        </div>
                    @endif

                    {{-- Selección de Contrato --}}
                    <div class="mb-6" x-data="{ open: false }" @click.away="open = false">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Contrato <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <input type="text" wire:model.live="numcontrato" 
                                wire:keydown.debounce.300ms="buscarContrato"
                                @focus="open = true"
                                @keydown.escape="open = false"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 focus:border-violet-500 focus:ring-violet-500"
                                placeholder="Digite el número del contrato..."
                                {{ $editing ? 'disabled' : '' }}
                                autocomplete="off" />
                            
                            @if ($contrato_encontrado)
                                <div class="mt-1 flex items-center gap-2 text-sm text-green-600 dark:text-green-400">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                    </svg>
                                    {{ $contrato_data['proveedor']['nombre'] ?? 'Proveedor encontrado' }}
                                </div>
                            @endif

                            @if (count($resultados_busqueda) > 0 && !$contrato_encontrado && !$editing)
                                <div class="absolute z-10 w-full mt-1 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-md shadow-lg max-h-60 overflow-auto">
                                    @foreach ($resultados_busqueda as $resultado)
                                        <button type="button" 
                                            wire:click="seleccionarContrato({{ $resultado['id'] }})"
                                            @click="open = false"
                                            class="w-full px-4 py-2 text-left hover:bg-violet-50 dark:hover:bg-violet-900/20 border-b border-gray-100 dark:border-gray-600 last:border-0">
                                            <div class="font-medium text-gray-900 dark:text-gray-100">{{ $resultado['numcontrato'] }}</div>
                                            <div class="text-sm text-gray-500 dark:text-gray-400">{{ $resultado['proveedor']['nombre'] ?? '-' }}</div>
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                        <input type="hidden" wire:model="contrato_id" />
                        <x-input-error for="contrato_id" />
                        <x-input-error for="numcontrato" />
                    </div>

                    {{-- Valores destacados del contrato --}}
                    @if ($contrato_encontrado)
                        <div class="grid grid-cols-2 gap-3 mb-5">
                            <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-3">
                                <div class="flex items-center gap-2 mb-1">
                                    <div class="bg-blue-500 rounded-md p-1.5">
                                        <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                    </div>
                                    <span class="text-xs font-medium text-blue-700 dark:text-blue-400">Valor Total</span>
                                </div>
                                <p class="text-lg font-bold text-blue-900 dark:text-blue-100">${{ number_format($valor_total_contrato, 0, ',', '.') }}</p>
                            </div>
                            <div class="rounded-lg p-3 border 
                                @if($this->saldoColorClass === 'green') bg-green-50 dark:bg-green-900/20 border-green-200 dark:border-green-800
                                @elseif($this->saldoColorClass === 'red') bg-red-50 dark:bg-red-900/20 border-red-200 dark:border-red-800
                                @else bg-gray-50 dark:bg-gray-900/20 border-gray-200 dark:border-gray-800 @endif">
                                <div class="flex items-center gap-2 mb-1">
                                    <div class="rounded-md p-1.5 
                                        @if($this->saldoColorClass === 'green') bg-green-500
                                        @elseif($this->saldoColorClass === 'red') bg-red-500
                                        @else bg-gray-500 @endif">
                                        <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                        </svg>
                                    </div>
                                    <span class="text-xs font-medium 
                                        @if($this->saldoColorClass === 'green') text-green-700 dark:text-green-400
                                        @elseif($this->saldoColorClass === 'red') text-red-700 dark:text-red-400
                                        @else text-gray-700 dark:text-gray-400 @endif">Saldo</span>
                                </div>
                                <p class="text-lg font-bold 
                                    @if($this->saldoColorClass === 'green') text-green-900 dark:text-green-100
                                    @elseif($this->saldoColorClass === 'red') text-red-900 dark:text-red-100
                                    @else text-gray-900 dark:text-gray-100 @endif">${{ number_format($saldo_contrato, 0, ',', '.') }}</p>
                                @if ($valor_total_contrato > 0)
                                    <div class="mt-1.5">
                                        <div class="w-full rounded-full h-1.5 
                                            @if($this->saldoColorClass === 'green') bg-green-200 dark:bg-green-800
                                            @elseif($this->saldoColorClass === 'red') bg-red-200 dark:bg-red-800
                                            @else bg-gray-200 dark:bg-gray-800 @endif">
                                            <div class="rounded-full h-1.5 transition-all duration-300 
                                                @if($this->saldoColorClass === 'green') bg-green-500
                                                @elseif($this->saldoColorClass === 'red') bg-red-500
                                                @else bg-gray-500 @endif" style="width: {{ min($this->saldoPorcentaje, 100) }}%"></div>
                                        </div>
                                        <p class="text-[10px] mt-0.5 
                                            @if($this->saldoColorClass === 'green') text-green-600 dark:text-green-400
                                            @elseif($this->saldoColorClass === 'red') text-red-600 dark:text-red-400
                                            @else text-gray-600 dark:text-gray-400 @endif">{{ $this->saldoPorcentaje }}%</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif

                    {{-- Datos del pago --}}
                    <div class="border-l-4 border-violet-500 bg-violet-50/50 dark:bg-violet-900/10 rounded-r-lg p-4 mb-6">
                        <h3 class="text-sm font-semibold text-violet-700 dark:text-violet-400 mb-3">Datos del Pago</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <x-label for="num_pago" value="N° Pago" />
                                <input type="text" wire:model="num_pago" class="w-full rounded-md border-gray-300 dark:border-gray-600 bg-gray-100 dark:bg-gray-600 text-gray-700 dark:text-gray-300 focus:border-violet-500 focus:ring-violet-500" readonly />
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Número consecutivo automático</p>
                            </div>
                            <div>
                                <x-label for="fecha_pago" value="Fecha Pago *" />
                                <x-input id="fecha_pago" type="date" wire:model="fecha_pago" class="w-full" />
                                <x-input-error for="fecha_pago" />
                            </div>
                            <div>
                                <x-label for="total_pago" value="Total Pago *" />
                                <x-input id="total_pago" type="number" step="0.01" wire:model="total_pago" class="w-full bg-gray-100 dark:bg-gray-800" readonly />
                                <x-input-error for="total_pago" />
                            </div>
                            <div>
                                <x-label for="informe_pert" value="Informe al que pertenece" />
                                <div class="flex gap-2">
                                    <input type="text" wire:model="informe_pert" 
                                        class="flex-1 rounded-md border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 focus:border-violet-500 focus:ring-violet-500 {{ $editando_informe ? 'bg-white dark:bg-gray-700' : 'bg-gray-100 dark:bg-gray-600' }}" 
                                        {{ $editando_informe ? '' : 'readonly' }} />
                                    <button type="button" wire:click="toggleEditarInforme" 
                                        class="px-3 py-2 rounded-md text-sm font-medium transition
                                            @if($editando_informe) 
                                                bg-green-500 hover:bg-green-600 text-white
                                            @else 
                                                bg-gray-200 dark:bg-gray-600 hover:bg-gray-300 dark:hover:bg-gray-500 text-gray-700 dark:text-gray-300
                                            @endif">
                                        @if($editando_informe)
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                            </svg>
                                        @else
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        @endif
                                    </button>
                                </div>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Número de informe del contrato</p>
                            </div>
                        </div>
                    </div>

                    {{-- Registros del contrato --}}
                    @if ($contrato_encontrado && count($registros) > 0)
                        <div class="border-l-4 border-blue-500 bg-blue-50/50 dark:bg-blue-900/10 rounded-r-lg p-4">
                            <h3 class="text-sm font-semibold text-blue-700 dark:text-blue-400 mb-3">Registros del Contrato</h3>
                            <div class="overflow-x-auto">
                                <table class="w-full text-xs">
                                    <thead>
                                        <tr class="border-b border-gray-200 dark:border-gray-600">
                                            <th class="px-2 py-1 text-left">N° Registro</th>
                                            <th class="px-2 py-1 text-left">Tipo</th>
                                            <th class="px-2 py-1 text-right">Valor</th>
                                            <th class="px-2 py-1 text-left">Rubros</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($registros as $registro)
                                            <tr class="border-b border-gray-100 dark:border-gray-600">
                                                <td class="px-2 py-2 font-medium">{{ $registro['numero_reg'] }}</td>
                                                <td class="px-2 py-2">
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium
                                                        @if($registro['tiporegistro'] === 'Primer Registro') bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400
                                                        @elseif($registro['tiporegistro'] === 'Adición') bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400
                                                        @else bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400
                                                        @endif">
                                                        {{ $registro['tiporegistro'] }}
                                                    </span>
                                                </td>
                                                <td class="px-2 py-2 text-right">${{ number_format($registro['valor_reg'], 0, ',', '.') }}</td>
                                                <td class="px-2 py-2">
                                                    @if (count($registro['movirubros']) > 0)
                                                        <div class="bg-gray-50 dark:bg-gray-700/50 rounded p-2">
                                                            @foreach ($registro['movirubros'] as $movirubro)
                                                                <div class="flex justify-between text-xs py-0.5">
                                                                    <span>{{ $movirubro['codigo_rubro'] }} - {{ $movirubro['nombre_rubro'] }}</span>
                                                                    <span class="font-medium">${{ number_format($movirubro['valor_rubro'], 0, ',', '.') }}</span>
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    @else
                                                        <span class="text-gray-400">Sin rubros</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    {{-- ======================================== --}}
                    {{-- DETALLE DE PAGO DE FACTURAS --}}
                    {{-- ======================================== --}}
                    @if ($contrato_encontrado)
                        <div class="border-l-4 border-orange-500 bg-orange-50/50 dark:bg-orange-900/10 rounded-r-lg p-4 mb-6">
                            <div class="flex items-center justify-between mb-3">
                                <h3 class="text-sm font-semibold text-orange-700 dark:text-orange-400">Detalle de Facturas</h3>
                                <button type="button" wire:click="abrirDetalleModal" class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium text-white bg-orange-500 rounded-md hover:bg-orange-600 transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                    </svg>
                                    Agregar Factura
                                </button>
                            </div>

                            @if (count($detalles) > 0)
                                <div class="overflow-x-auto">
                                    <table class="w-full text-xs">
                                        <thead>
                                            <tr class="border-b border-gray-200 dark:border-gray-600">
                                                <th class="px-2 py-1 text-left">#</th>
                                                <th class="px-2 py-1 text-left">N° Factura</th>
                                                <th class="px-2 py-1 text-left">Fecha</th>
                                                <th class="px-2 py-1 text-right">Valor</th>
                                                <th class="px-2 py-1 text-left">Dependencia</th>
                                                <th class="px-2 py-1 text-left">Uso</th>
                                                <th class="px-2 py-1 text-left">Rubro</th>
                                                <th class="px-2 py-1 text-center">Acción</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-200 dark:divide-gray-600">
                                            @foreach ($detalles as $i => $detalle)
                                                <tr class="bg-white dark:bg-gray-800">
                                                    <td class="px-2 py-2">{{ $i + 1 }}</td>
                                                    <td class="px-2 py-2 font-medium">{{ $detalle['numfac'] }}</td>
                                                    <td class="px-2 py-2">{{ \Carbon\Carbon::parse($detalle['fechafac'])->format('d/m/Y') }}</td>
                                                    <td class="px-2 py-2 text-right font-medium">${{ number_format($detalle['valorfac'], 0, ',', '.') }}</td>
                                                    <td class="px-2 py-2">{{ $detalle['dependencia_nombre'] }}</td>
                                                    <td class="px-2 py-2">{{ $detalle['uso_nombre'] }}</td>
                                                    <td class="px-2 py-2 text-gray-500">{{ $detalle['movirubro_info'] }}</td>
                                                    <td class="px-2 py-2 text-center">
                                                        <button wire:click="removeDetalle({{ $i }})" class="text-red-500 hover:text-red-700 transition" title="Eliminar">
                                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                            </svg>
                                                        </button>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                        <tfoot>
                                            <tr class="font-semibold bg-gray-50 dark:bg-gray-700/50">
                                                <td colspan="3" class="px-2 py-2 text-right">TOTAL:</td>
                                                <td class="px-2 py-2 text-right">${{ number_format(collect($detalles)->sum('valorfac'), 0, ',', '.') }}</td>
                                                <td colspan="4"></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            @else
                                <div class="text-center py-4 text-gray-500 dark:text-gray-400 text-sm">
                                    No hay facturas agregadas. Haga clic en "Agregar Factura" para comenzar.
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
                <div class="flex justify-end gap-2 px-6 py-4 bg-gray-100 dark:bg-gray-900/20">
                    <x-secondary-button wire:click="closeModal">
                        Cancelar
                    </x-secondary-button>
                    @if ($editing && $pago_id)
                        <x-button wire:click="confirmarPago({{ $pago_id }})" class="bg-green-600 hover:bg-green-700">
                            Confirmar Pago
                        </x-button>
                    @endif
                    @if ($editing)
                        <x-button wire:click="update">
                            Actualizar
                        </x-button>
                    @else
                        <x-button wire:click="store">
                            Guardar
                        </x-button>
                    @endif
                </div>
            </div>
        </div>

        {{-- Modal Agregar Factura --}}
        <div wire:ignore.self wire:key="detalle-modal"
            x-data="{ show: @entangle('showDetalleModal') }"
            x-show="show"
            @keydown.escape.window="show = false"
            class="fixed inset-0 z-50 overflow-y-auto px-4 py-6 sm:px-0">
            <div class="fixed inset-0 bg-gray-500 opacity-75 dark:bg-gray-900"
                x-show="show"
                x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
            </div>
            <div x-show="show"
                class="mb-6 w-full max-w-2xl mx-auto bg-white rounded-lg overflow-hidden shadow-xl transition-all dark:bg-gray-800 relative"
                x-trap.inert.noscroll="show"
                x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">
                <div class="px-6 py-4">
                    <div class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">
                        Agregar Factura
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-label for="new_numfac" value="N° Factura *" />
                            <x-input id="new_numfac" type="text" wire:model="new_numfac" class="w-full" placeholder="Ej: FAC-001" />
                            <x-input-error for="new_numfac" />
                        </div>
                        <div>
                            <x-label for="new_fechafac" value="Fecha Factura *" />
                            <x-input id="new_fechafac" type="date" wire:model="new_fechafac" class="w-full" />
                            <x-input-error for="new_fechafac" />
                        </div>
                        <div>
                            <x-label for="new_valorfac" value="Valor Factura *" />
                            <x-input id="new_valorfac" type="number" step="0.01" wire:model="new_valorfac" class="w-full" />
                            <x-input-error for="new_valorfac" />
                        </div>
                        <div>
                            <x-label for="new_dependencia_id" value="Dependencia *" />
                            <select wire:model="new_dependencia_id" class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 focus:border-violet-500 focus:ring-violet-500">
                                <option value="">Seleccione...</option>
                                @foreach ($this->dependencias as $dep)
                                    <option value="{{ $dep->id }}">{{ $dep->name }}</option>
                                @endforeach
                            </select>
                            <x-input-error for="new_dependencia_id" />
                        </div>
                        <div class="sm:col-span-2">
                            <x-label for="new_movirubro_id" value="Rubro (de los registros) *" />
                            <select wire:model.live="new_movirubro_id" class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 focus:border-violet-500 focus:ring-violet-500">
                                <option value="">Seleccione un rubro...</option>
                                @foreach ($registros as $registro)
                                    @foreach ($registro['movirubros'] as $movirubro)
                                        <option value="{{ $movirubro['id'] }}">
                                            {{ $movirubro['codigo_rubro'] }} - {{ $movirubro['nombre_rubro'] }} (Saldo: ${{ number_format($movirubro['saldo_rubro'], 0, ',', '.') }})
                                        </option>
                                    @endforeach
                                @endforeach
                            </select>
                            <x-input-error for="new_movirubro_id" />
                        </div>
                        <div class="sm:col-span-2">
                            <x-label for="new_uso_id" value="Uso *" />
                            <select wire:model="new_uso_id" class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 focus:border-violet-500 focus:ring-violet-500" {{ count($usos_select) > 0 ? '' : 'disabled' }}>
                                <option value="">Seleccione un uso...</option>
                                @foreach ($usos_select as $uso)
                                    <option value="{{ $uso['id'] }}">{{ $uso['codigo_uso'] }} - {{ $uso['nombre_uso'] }}</option>
                                @endforeach
                            </select>
                            <x-input-error for="new_uso_id" />
                            @if (! $new_movirubro_id)
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Primero seleccione un rubro</p>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="flex justify-end gap-2 px-6 py-4 bg-gray-100 dark:bg-gray-900/20">
                    <x-secondary-button wire:click="cerrarDetalleModal">
                        Cancelar
                    </x-secondary-button>
                    <x-button wire:click="addDetalle" class="bg-orange-500 hover:bg-orange-600">
                        Agregar
                    </x-button>
                </div>
            </div>
        </div>

        {{-- Modal Eliminar --}}
        <div wire:ignore.self wire:key="delete-modal"
            x-data="{ show: @entangle('showDeleteModal') }"
            x-show="show"
            @keydown.escape.window="show = false"
            class="fixed inset-0 z-50 overflow-y-auto px-4 py-6 sm:px-0">
            <div class="fixed inset-0 bg-gray-500 opacity-75 dark:bg-gray-900"
                x-show="show"
                x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
            </div>
            <div x-show="show"
                class="mb-6 w-full max-w-lg mx-auto bg-white rounded-lg overflow-hidden shadow-xl transition-all dark:bg-gray-800 relative"
                x-trap.inert.noscroll="show"
                x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">
                <div class="px-6 py-4">
                    <div class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        Eliminar Pago
                    </div>
                    <div class="mt-4 text-gray-600 dark:text-gray-400">
                        ¿Está seguro de que desea eliminar este pago? Esta acción no se puede deshacer.
                    </div>
                </div>
                <div class="flex flex-row justify-end px-6 py-4 bg-gray-100 dark:bg-gray-900/20 text-right">
                    <x-secondary-button wire:click="closeModal" class="mr-2">
                        Cancelar
                    </x-secondary-button>
                    <x-danger-button wire:click="delete">
                        Eliminar
                    </x-danger-button>
                </div>
            </div>
        </div>
    </div>
</div>
