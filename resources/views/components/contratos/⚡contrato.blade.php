<?php

use Livewire\Component;
use App\Models\Contrato;
use App\Models\Proveedor;
use App\Models\Tipocontrato;
use App\Models\Contrainter;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public $search = '';
    public $sortField = 'id';
    public $sortDirection = 'asc';

    public $contrato_id;
    public $numcontrato;
    public $fechacontrato;
    public $fecha_inicio_contrato;
    public $fecha_fin_contrato;
    public $objetocontrato;
    public $num_mes = 0;
    public $numero_poliza;
    public $valor_poliza_asegurado;
    public $fecha_poliza_inicio;
    public $fecha_poliza_fin;
    public $sape_acreedor;
    public $orden_erp_sap;
    public $expediente_orfeo;
    public $proveedor_id;
    public $tipocontrato_id;
    public $contrainter_id;
    public $tipootro = 'comercial';

    public $confirmDeleteId = null;
    public $editing = false;
    public $showFormModal = false;
    public $showDeleteModal = false;

    #[Computed]
    public function contratos()
    {
        return Contrato::with(['proveedor', 'tipocontrato', 'contrainter'])
            ->where('numcontrato', 'like', '%' . $this->search . '%')
            ->orWhere('objetocontrato', 'like', '%' . $this->search . '%')
            ->orWhereHas('proveedor', fn ($q) => $q->where('nombre', 'like', '%' . $this->search . '%'))
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate(10);
    }

    #[Computed]
    public function proveedores()
    {
        return Proveedor::orderBy('nombre')->get();
    }

    #[Computed]
    public function tipocontratos()
    {
        return Tipocontrato::orderBy('nombretipo')->get();
    }

    #[Computed]
    public function contrainters()
    {
        return Contrainter::orderBy('detalle')->get();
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

    public function store()
    {
        $this->validate([
            'numcontrato' => 'required|string|max:50|unique:contratos,numcontrato',
            'fechacontrato' => 'required|date',
            'fecha_inicio_contrato' => 'required|date',
            'fecha_fin_contrato' => 'required|date|after_or_equal:fecha_inicio_contrato',
            'objetocontrato' => 'required|string',
            'num_mes' => 'nullable|integer|min:0',
            'numero_poliza' => 'nullable|string|max:50',
            'valor_poliza_asegurado' => 'nullable|numeric|min:0',
            'fecha_poliza_inicio' => 'nullable|date',
            'fecha_poliza_fin' => 'nullable|date|after_or_equal:fecha_poliza_inicio',
            'sape_acreedor' => 'nullable|string|max:20',
            'orden_erp_sap' => 'nullable|string',
            'expediente_orfeo' => 'nullable|string',
            'proveedor_id' => 'required|exists:proveedors,id',
            'tipocontrato_id' => 'required|exists:tipocontratos,id',
            'contrainter_id' => 'required|exists:contrainters,id',
            'tipootro' => 'required|in:comercial,servicio',
        ]);

        $data = $this->getFormData();
        $data['user_id'] = auth()->id();

        Contrato::create($data);

        session()->flash('message', 'Contrato creado exitosamente.');
        $this->showFormModal = false;
        $this->editing = false;
        $this->resetInputFields();
    }

    public function edit($id)
    {
        $contrato = Contrato::findOrFail($id);
        $this->contrato_id = $contrato->id;
        $this->numcontrato = $contrato->numcontrato;
        $this->fechacontrato = $contrato->fechacontrato?->format('Y-m-d');
        $this->fecha_inicio_contrato = $contrato->fecha_inicio_contrato?->format('Y-m-d');
        $this->fecha_fin_contrato = $contrato->fecha_fin_contrato?->format('Y-m-d');
        $this->objetocontrato = $contrato->objetocontrato;
        $this->num_mes = $contrato->num_mes;
        $this->numero_poliza = $contrato->numero_poliza;
        $this->valor_poliza_asegurado = $contrato->valor_poliza_asegurado;
        $this->fecha_poliza_inicio = $contrato->fecha_poliza_inicio?->format('Y-m-d');
        $this->fecha_poliza_fin = $contrato->fecha_poliza_fin?->format('Y-m-d');
        $this->sape_acreedor = $contrato->sape_acreedor;
        $this->orden_erp_sap = $contrato->orden_erp_sap;
        $this->expediente_orfeo = $contrato->expediente_orfeo;
        $this->proveedor_id = $contrato->proveedor_id;
        $this->tipocontrato_id = $contrato->tipocontrato_id;
        $this->contrainter_id = $contrato->contrainter_id;
        $this->tipootro = $contrato->tipootro;

        $this->editing = true;
        $this->showFormModal = true;
    }

    public function update()
    {
        $this->validate([
            'numcontrato' => 'required|string|max:50|unique:contratos,numcontrato,' . $this->contrato_id,
            'fechacontrato' => 'required|date',
            'fecha_inicio_contrato' => 'required|date',
            'fecha_fin_contrato' => 'required|date|after_or_equal:fecha_inicio_contrato',
            'objetocontrato' => 'required|string',
            'num_mes' => 'nullable|integer|min:0',
            'numero_poliza' => 'nullable|string|max:50',
            'valor_poliza_asegurado' => 'nullable|numeric|min:0',
            'fecha_poliza_inicio' => 'nullable|date',
            'fecha_poliza_fin' => 'nullable|date|after_or_equal:fecha_poliza_inicio',
            'sape_acreedor' => 'nullable|string|max:20',
            'orden_erp_sap' => 'nullable|string',
            'expediente_orfeo' => 'nullable|string',
            'proveedor_id' => 'required|exists:proveedors,id',
            'tipocontrato_id' => 'required|exists:tipocontratos,id',
            'contrainter_id' => 'required|exists:contrainters,id',
            'tipootro' => 'required|in:comercial,servicio',
        ]);

        $contrato = Contrato::findOrFail($this->contrato_id);
        $contrato->update($this->getFormData());

        session()->flash('message', 'Contrato actualizado exitosamente.');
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
        Contrato::findOrFail($this->confirmDeleteId)->delete();
        session()->flash('message', 'Contrato eliminado exitosamente.');
        $this->confirmDeleteId = null;
        $this->showDeleteModal = false;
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
        if (!$value) {
            $this->editing = false;
        }
    }

    public function updatedShowDeleteModal($value)
    {
        if (!$value) {
            $this->confirmDeleteId = null;
        }
    }

    private function getFormData(): array
    {
        return [
            'numcontrato' => $this->numcontrato,
            'fechacontrato' => $this->fechacontrato,
            'fecha_inicio_contrato' => $this->fecha_inicio_contrato,
            'fecha_fin_contrato' => $this->fecha_fin_contrato,
            'objetocontrato' => $this->objetocontrato,
            'num_mes' => $this->num_mes ?? 0,
            'numero_poliza' => $this->numero_poliza,
            'valor_poliza_asegurado' => $this->valor_poliza_asegurado,
            'fecha_poliza_inicio' => $this->fecha_poliza_inicio,
            'fecha_poliza_fin' => $this->fecha_poliza_fin,
            'sape_acreedor' => $this->sape_acreedor,
            'orden_erp_sap' => $this->orden_erp_sap,
            'expediente_orfeo' => $this->expediente_orfeo,
            'proveedor_id' => $this->proveedor_id,
            'tipocontrato_id' => $this->tipocontrato_id,
            'contrainter_id' => $this->contrainter_id,
            'tipootro' => $this->tipootro,
        ];
    }

    private function resetInputFields()
    {
        $this->contrato_id = null;
        $this->numcontrato = null;
        $this->fechacontrato = null;
        $this->fecha_inicio_contrato = null;
        $this->fecha_fin_contrato = null;
        $this->objetocontrato = null;
        $this->num_mes = null;
        $this->numero_poliza = null;
        $this->valor_poliza_asegurado = null;
        $this->fecha_poliza_inicio = null;
        $this->fecha_poliza_fin = null;
        $this->sape_acreedor = null;
        $this->orden_erp_sap = null;
        $this->expediente_orfeo = null;
        $this->proveedor_id = null;
        $this->tipocontrato_id = null;
        $this->contrainter_id = null;
        $this->tipootro = 'comercial';
    }
};
?>

<div>
    <div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-9xl mx-auto">
        <div class="sm:flex sm:justify-between sm:items-center mb-8">
            <div class="mb-4 sm:mb-0">
                <h1 class="text-2xl md:text-3xl text-gray-800 dark:text-gray-100 font-bold">Contratos</h1>
            </div>
        </div>

        @if (session()->has('message'))
            <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700 dark:bg-green-900/30 dark:text-green-400">
                {{ session('message') }}
            </div>
        @endif

        <div class="bg-white dark:bg-gray-800 rounded-sm border border-gray-200 dark:border-gray-700">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 px-6 py-5 border-b border-gray-200 dark:border-gray-700">
                <div class="w-full sm:max-w-xs">
                    <x-input
                        type="text"
                        wire:model.live="search"
                        placeholder="Buscar por número, objeto o proveedor..."
                    />
                </div>
                <x-button wire:click="create">
                    <svg class="w-4 h-4 fill-current shrink-0" viewBox="0 0 16 16">
                        <path d="M15 7H9V1c0-.6-.4-1-1-1S7 .4 7 1v6H1c-.6 0-1 .4-1 1s.4 1 1 1h6v6c0 .6.4 1 1 1s1-.4 1-1V9h6c.6 0 1-.4 1-1s-.4-1-1-1z" />
                    </svg>
                    <span class="ml-2">Nuevo Contrato</span>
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
                            <th wire:click="sortBy('numcontrato')" class="cursor-pointer px-6 py-4 text-left">
                                N° Contrato
                                @if ($sortField === 'numcontrato')
                                    <span class="ml-1">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </th>
                            <th class="px-6 py-4 text-left">Proveedor</th>
                            <th class="px-6 py-4 text-left">Modalidad </th>
                            <th wire:click="sortBy('fechacontrato')" class="cursor-pointer px-6 py-4 text-left">
                                Fecha
                                @if ($sortField === 'fechacontrato')
                                    <span class="ml-1">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </th>
                            <th class="px-6 py-4 text-left">Vigencia</th>
                            <th class="px-6 py-4 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse ($this->contratos as $contrato)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                <td class="px-6 py-4 whitespace-nowrap">{{ $contrato->id }}</td>
                                <td class="px-6 py-4 whitespace-nowrap font-medium text-gray-900 dark:text-gray-100">
                                    {{ $contrato->numcontrato }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $contrato->proveedor->nombre ?? '-' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $contrato->tipocontrato->nombretipo ?? '-' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $contrato->fechacontrato?->format('d/m/Y') }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-xs">
                                    <span class="text-gray-500 dark:text-gray-400">
                                        {{ $contrato->fecha_inicio_contrato?->format('d/m/Y') }} - {{ $contrato->fecha_fin_contrato?->format('d/m/Y') }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <button wire:click="edit({{ $contrato->id }})" class="text-indigo-500 hover:text-indigo-700 dark:hover:text-indigo-400">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        </button>
                                        <button wire:click="confirmDelete({{ $contrato->id }})" class="text-red-500 hover:text-red-700 dark:hover:text-red-400">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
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
                class="mb-6 w-full max-w-4xl mx-auto bg-white rounded-lg overflow-hidden shadow-xl transition-all dark:bg-gray-800 relative"
                x-trap.inert.noscroll="show"
                x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">
                <div class="px-6 py-4">
                    <div class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ $editing ? 'Editar Contrato' : 'Crear Contrato' }}
                    </div>
                    <div class="mt-4 space-y-6">

                        {{-- Sección: Información General --}}
                        <div>
                            <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Información General</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="numcontrato" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">N° Contrato <span class="text-red-500">*</span></label>
                                    <x-input id="numcontrato" type="text" wire:model="numcontrato" class="w-full" />
                                    <x-input-error for="numcontrato" />
                                </div>
                                <div>
                                    <label for="fechacontrato" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Fecha Contrato <span class="text-red-500">*</span></label>
                                    <x-input id="fechacontrato" type="date" wire:model="fechacontrato" class="w-full" />
                                    <x-input-error for="fechacontrato" />
                                </div>
                                <div>
                                    <label for="fecha_inicio_contrato" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Fecha Inicio <span class="text-red-500">*</span></label>
                                    <x-input id="fecha_inicio_contrato" type="date" wire:model="fecha_inicio_contrato" class="w-full" />
                                    <x-input-error for="fecha_inicio_contrato" />
                                </div>
                                <div>
                                    <label for="fecha_fin_contrato" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Fecha Fin <span class="text-red-500">*</span></label>
                                    <x-input id="fecha_fin_contrato" type="date" wire:model="fecha_fin_contrato" class="w-full" />
                                    <x-input-error for="fecha_fin_contrato" />
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="objetocontrato" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Objeto del Contrato <span class="text-red-500">*</span></label>
                                    <textarea id="objetocontrato" wire:model="objetocontrato" class="w-full form-textarea rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 focus:border-violet-500 focus:ring-violet-500" rows="3"></textarea>
                                    <x-input-error for="objetocontrato" />
                                </div>
                                <div>
                                    <label for="proveedor_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Proveedor <span class="text-red-500">*</span></label>
                                    <select id="proveedor_id" wire:model="proveedor_id" class="w-full form-select rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 focus:border-violet-500 focus:ring-violet-500">
                                        <option value="">Seleccione...</option>
                                        @foreach ($this->proveedores as $proveedor)
                                            <option value="{{ $proveedor->id }}">{{ $proveedor->nombre }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error for="proveedor_id" />
                                </div>
                                <div>
                                    <label for="tipocontrato_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Modalidad Contrato <span class="text-red-500">*</span></label>
                                    <select id="tipocontrato_id" wire:model="tipocontrato_id" class="w-full form-select rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 focus:border-violet-500 focus:ring-violet-500">
                                        <option value="">Seleccione...</option>
                                        @foreach ($this->tipocontratos as $tipo)
                                            <option value="{{ $tipo->id }}">{{ $tipo->nombretipo }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error for="tipocontrato_id" />
                                </div>
                                <div>
                                    <label for="contrainter_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Contrainter <span class="text-red-500">*</span></label>
                                    <select id="contrainter_id" wire:model="contrainter_id" class="w-full form-select rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 focus:border-violet-500 focus:ring-violet-500">
                                        <option value="">Seleccione...</option>
                                        @foreach ($this->contrainters as $ci)
                                            <option value="{{ $ci->id }}">{{ $ci->detalle }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error for="contrainter_id" />
                                </div>
                                <div>
                                    <x-label for="num_mes" value="Mes Inicio Pagos" />
                                    <x-input id="num_mes" type="number" min="0" wire:model="num_mes" class="w-full" placeholder="Número de mes" />
                                    <x-input-error for="num_mes" />
                                </div>
                            </div>
                        </div>

                        {{-- Sección: Información de Póliza y SAP/Orfeo --}}
                        <div class="border-l-4 border-violet-500 bg-violet-50/50 dark:bg-violet-900/10 rounded-r-lg p-4">
                            <h3 class="text-sm font-semibold text-violet-700 dark:text-violet-400 mb-3 flex items-center gap-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                Información de Póliza y SAP/Orfeo
                            </h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <x-label for="numero_poliza" value="N° Póliza" />
                                    <x-input id="numero_poliza" type="text" wire:model="numero_poliza" class="w-full" />
                                    <x-input-error for="numero_poliza" />
                                </div>
                                <div>
                                    <x-label for="valor_poliza_asegurado" value="Valor Póliza Asegurado" />
                                    <x-input id="valor_poliza_asegurado" type="number" step="0.01" min="0" wire:model="valor_poliza_asegurado" class="w-full" />
                                    <x-input-error for="valor_poliza_asegurado" />
                                </div>
                                <div>
                                    <x-label for="fecha_poliza_inicio" value="Inicio Póliza" />
                                    <x-input id="fecha_poliza_inicio" type="date" wire:model="fecha_poliza_inicio" class="w-full" />
                                    <x-input-error for="fecha_poliza_inicio" />
                                </div>
                                <div>
                                    <x-label for="fecha_poliza_fin" value="Fin Póliza" />
                                    <x-input id="fecha_poliza_fin" type="date" wire:model="fecha_poliza_fin" class="w-full" />
                                    <x-input-error for="fecha_poliza_fin" />
                                </div>
                                <div>
                                    <x-label for="sape_acreedor" value="SAPE Acreedor" />
                                    <x-input id="sape_acreedor" type="text" wire:model="sape_acreedor" class="w-full" />
                                    <x-input-error for="sape_acreedor" />
                                </div>
                                <div>
                                    <x-label for="orden_erp_sap" value="Orden ERP SAP" />
                                    <x-input id="orden_erp_sap" type="text" wire:model="orden_erp_sap" class="w-full" />
                                    <x-input-error for="orden_erp_sap" />
                                </div>
                                <div class="sm:col-span-2">
                                    <x-label for="expediente_orfeo" value="Expediente ORFEO" />
                                    <x-input id="expediente_orfeo" type="text" wire:model="expediente_orfeo" class="w-full" />
                                    <x-input-error for="expediente_orfeo" />
                                </div>
                                <div>
                                    <x-label for="aplicar_a" value="Tipo de Contrato" />
                                    <div class="flex gap-4 mt-1">
                                        <label class="flex items-center gap-1.5">
                                            <input type="radio" wire:model="tipootro" value="comercial" class="text-violet-500 focus:ring-violet-500" />
                                            <span class="text-sm text-gray-700 dark:text-gray-300">Comercial</span>
                                        </label>
                                        <label class="flex items-center gap-1.5">
                                            <input type="radio" wire:model="tipootro" value="servicio" class="text-violet-500 focus:ring-violet-500" />
                                            <span class="text-sm text-gray-700 dark:text-gray-300">Servicio</span>
                                        </label>
                                    </div>
                                    <x-input-error for="tipootro" />
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
                <div class="flex flex-row justify-end px-6 py-4 bg-gray-100 dark:bg-gray-900/20 text-right">
                    <x-secondary-button wire:click="closeModal" class="mr-2">
                        Cancelar
                    </x-secondary-button>
                    <x-button wire:click="{{ $editing ? 'update' : 'store' }}">
                        {{ $editing ? 'Actualizar' : 'Guardar' }}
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
                        Eliminar Contrato
                    </div>
                    <div class="mt-4 text-gray-600 dark:text-gray-400">
                        ¿Está seguro de que desea eliminar este contrato? Esta acción no se puede deshacer.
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
