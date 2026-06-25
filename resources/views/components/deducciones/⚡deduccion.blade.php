<?php

use Livewire\Component;
use App\Models\Deduccion;
use App\Models\Tipodeduccion;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public $search = '';
    public $sortField = 'id';
    public $sortDirection = 'asc';

    public $deduccion_id;
    public $name;
    public $porcentaje;
    public $base_minima_uvt;
    public $is_active = true;
    public $aplicar_a = 'base';
    public $tipootro = 'comercial';
    public $tipodeduccion_id;

    public $confirmDeleteId = null;
    public $editing = false;
    public $showFormModal = false;
    public $showDeleteModal = false;

    #[Computed]
    public function deduccions()
    {
        return Deduccion::with('tipodeduccion')
            ->where('name', 'like', '%' . $this->search . '%')
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate(10);
    }

    #[Computed]
    public function tipodeduccions()
    {
        return Tipodeduccion::orderBy('name')->get();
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
            'name' => 'required|string|max:255',
            'porcentaje' => 'required|numeric|min:0|max:100',
            'base_minima_uvt' => 'required|numeric|min:0',
            'is_active' => 'boolean',
            'aplicar_a' => 'required|in:base,iva',
            'tipootro' => 'required|in:comercial,servicio',
            'tipodeduccion_id' => 'required|exists:tipodeduccions,id',
        ]);

        Deduccion::create($this->getFormData());

        session()->flash('message', 'Deducción creada exitosamente.');
        $this->showFormModal = false;
        $this->editing = false;
        $this->resetInputFields();
    }

    public function edit($id)
    {
        $deduccion = Deduccion::findOrFail($id);
        $this->deduccion_id = $deduccion->id;
        $this->name = $deduccion->name;
        $this->porcentaje = $deduccion->porcentaje;
        $this->base_minima_uvt = $deduccion->base_minima_uvt;
        $this->is_active = $deduccion->is_active;
        $this->aplicar_a = $deduccion->aplicar_a;
        $this->tipootro = $deduccion->tipootro;
        $this->tipodeduccion_id = $deduccion->tipodeduccion_id;

        $this->editing = true;
        $this->showFormModal = true;
    }

    public function update()
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'porcentaje' => 'required|numeric|min:0|max:100',
            'base_minima_uvt' => 'required|numeric|min:0',
            'is_active' => 'boolean',
            'aplicar_a' => 'required|in:base,iva',
            'tipootro' => 'required|in:comercial,servicio',
            'tipodeduccion_id' => 'required|exists:tipodeduccions,id',
        ]);

        $deduccion = Deduccion::findOrFail($this->deduccion_id);
        $deduccion->update($this->getFormData());

        session()->flash('message', 'Deducción actualizada exitosamente.');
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
        Deduccion::findOrFail($this->confirmDeleteId)->delete();
        session()->flash('message', 'Deducción eliminada exitosamente.');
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

    private function getFormData(): array
    {
        return [
            'name' => $this->name,
            'porcentaje' => $this->porcentaje,
            'base_minima_uvt' => $this->base_minima_uvt,
            'is_active' => $this->is_active,
            'aplicar_a' => $this->aplicar_a,
            'tipootro' => $this->tipootro,
            'tipodeduccion_id' => $this->tipodeduccion_id,
        ];
    }

    private function resetInputFields()
    {
        $this->deduccion_id = null;
        $this->name = null;
        $this->porcentaje = null;
        $this->base_minima_uvt = null;
        $this->is_active = true;
        $this->aplicar_a = 'base';
        $this->tipootro = 'comercial';
        $this->tipodeduccion_id = null;
    }
};
?>

<div>
    <div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-9xl mx-auto">
        <div class="sm:flex sm:justify-between sm:items-center mb-8">
            <div class="mb-4 sm:mb-0">
                <h1 class="text-2xl md:text-3xl text-gray-800 dark:text-gray-100 font-bold">Deducciones</h1>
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
                        placeholder="Buscar por nombre..."
                    />
                </div>
                <x-button wire:click="create">
                    <svg class="w-4 h-4 fill-current shrink-0" viewBox="0 0 16 16">
                        <path d="M15 7H9V1c0-.6-.4-1-1-1S7 .4 7 1v6H1c-.6 0-1 .4-1 1s.4 1 1 1h6v6c0 .6.4 1 1 1s1-.4 1-1V9h6c.6 0 1-.4 1-1s-.4-1-1-1z" />
                    </svg>
                    <span class="ml-2">Nueva Deducción</span>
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
                            <th wire:click="sortBy('name')" class="cursor-pointer px-6 py-4 text-left">
                                Nombre
                                @if ($sortField === 'name')
                                    <span class="ml-1">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </th>
                            <th class="px-6 py-4 text-left">Tipo Deducción</th>
                            <th wire:click="sortBy('porcentaje')" class="cursor-pointer px-6 py-4 text-left">
                                Porcentaje
                                @if ($sortField === 'porcentaje')
                                    <span class="ml-1">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </th>
                            <th class="px-6 py-4 text-left">Base Mínima UVT</th>
                            <th class="px-6 py-4 text-left">Aplicar A</th>
                            <th class="px-6 py-4 text-left">Tipo</th>
                            <th class="px-6 py-4 text-center">Estado</th>
                            <th class="px-6 py-4 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse ($this->deduccions as $deduccion)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                <td class="px-6 py-4 whitespace-nowrap">{{ $deduccion->id }}</td>
                                <td class="px-6 py-4 whitespace-nowrap font-medium text-gray-900 dark:text-gray-100">
                                    {{ $deduccion->name }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    {{ $deduccion->tipodeduccion->name ?? '-' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    {{ $deduccion->porcentaje }}%
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    {{ number_format($deduccion->base_minima_uvt, 2, ',', '.') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $deduccion->aplicar_a === 'base' ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400' : 'bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400' }}">
                                        {{ $deduccion->aplicar_a === 'base' ? 'Base' : 'IVA' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $deduccion->tipootro === 'comercial' ? 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400' : 'bg-teal-100 text-teal-700 dark:bg-teal-900/30 dark:text-teal-400' }}">
                                        {{ $deduccion->tipootro === 'comercial' ? 'Comercial' : 'Servicio' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    @if ($deduccion->is_active)
                                        <span class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-700 dark:bg-green-900/30 dark:text-green-400">
                                            Activo
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-700 dark:bg-red-900/30 dark:text-red-400">
                                            Inactivo
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <button wire:click="edit({{ $deduccion->id }})" class="text-indigo-500 hover:text-indigo-700 dark:hover:text-indigo-400">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        </button>
                                        <button wire:click="confirmDelete({{ $deduccion->id }})" class="text-red-500 hover:text-red-700 dark:hover:text-red-400">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                    No se encontraron Deducciones.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                {{ $this->deduccions->links() }}
            </div>
        </div>

        {{-- Modal Form --}}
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
                class="mb-6 w-full max-w-2xl mx-auto bg-white rounded-lg overflow-hidden shadow-xl transition-all dark:bg-gray-800 relative"
                x-trap.inert.noscroll="show"
                x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">
                <div class="px-6 py-4">
                    <div class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ $editing ? 'Editar Deducción' : 'Crear Deducción' }}
                    </div>
                    <div class="mt-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div class="col-span-2">
                                <x-label for="name" value="Nombre" />
                                <x-input id="name" type="text" wire:model="name" class="w-full" />
                                <x-input-error for="name" />
                            </div>
                            <div>
                                <x-label for="tipodeduccion_id" value="Tipo de Deducción" />
                                <select id="tipodeduccion_id" wire:model="tipodeduccion_id" class="w-full border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 rounded-md shadow-sm focus:border-violet-500 focus:ring-violet-500 text-sm">
                                    <option value="">Seleccione...</option>
                                    @foreach ($this->tipodeduccions as $tipo)
                                        <option value="{{ $tipo->id }}">{{ $tipo->name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error for="tipodeduccion_id" />
                            </div>
                            <div>
                                <x-label for="porcentaje" value="Porcentaje (%)" />
                                <x-input id="porcentaje" type="number" step="0.01" wire:model="porcentaje" class="w-full" />
                                <x-input-error for="porcentaje" />
                            </div>
                            <div>
                                <x-label for="base_minima_uvt" value="Base Mínima UVT" />
                                <x-input id="base_minima_uvt" type="number" step="0.01" wire:model="base_minima_uvt" class="w-full" />
                                <x-input-error for="base_minima_uvt" />
                            </div>
                            <div class="flex items-center gap-2">
                                <input type="checkbox" id="is_active" wire:model="is_active" class="rounded border-gray-300 text-violet-500 focus:ring-violet-500" />
                                <x-label for="is_active" value="Activo" />
                            </div>
                            <div>
                                <x-label for="aplicar_a" value="Aplicar A" />
                                <div class="flex gap-4 mt-1">
                                    <label class="flex items-center gap-1.5">
                                        <input type="radio" wire:model="aplicar_a" value="base" class="text-violet-500 focus:ring-violet-500" />
                                        <span class="text-sm text-gray-700 dark:text-gray-300">Base</span>
                                    </label>
                                    <label class="flex items-center gap-1.5">
                                        <input type="radio" wire:model="aplicar_a" value="iva" class="text-violet-500 focus:ring-violet-500" />
                                        <span class="text-sm text-gray-700 dark:text-gray-300">IVA</span>
                                    </label>
                                </div>
                                <x-input-error for="aplicar_a" />
                            </div>
                            <div>
                                <x-label for="tipootro" value="Tipo (Comercial / Servicio)" />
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

        {{-- Modal Delete --}}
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
                        Eliminar Deducción
                    </div>
                    <div class="mt-4 text-gray-600 dark:text-gray-400">
                        ¿Está seguro de que desea eliminar esta Deducción? Esta acción no se puede deshacer.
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
