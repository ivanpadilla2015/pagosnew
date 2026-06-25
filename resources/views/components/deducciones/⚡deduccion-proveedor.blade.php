<?php

use Livewire\Component;
use App\Models\Proveedor;
use App\Models\Deduccion;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public $search = '';
    public $sortField = 'id';
    public $sortDirection = 'asc';

    public $proveedor_id;
    public $selectedDeducciones = [];

    public $showFormModal = false;
    public $showDeduccionesModal = false;

    #[Computed]
    public function proveedores()
    {
        return Proveedor::withCount('deducciones')
            ->where('nombre', 'like', '%' . $this->search . '%')
            ->orWhere('nit', 'like', '%' . $this->search . '%')
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate(10);
    }

    #[Computed]
    public function deducciones()
    {
        return Deduccion::where('is_active', true)->orderBy('name')->get();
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

    public function abrirDeducciones($proveedorId)
    {
        $proveedor = Proveedor::findOrFail($proveedorId);
        $this->proveedor_id = $proveedor->id;
        $this->selectedDeducciones = $proveedor->deducciones->pluck('id')->toArray();
        $this->showDeduccionesModal = true;
    }

    public function toggleDeduccion($deduccionId)
    {
        $index = array_search($deduccionId, $this->selectedDeducciones);
        if ($index !== false) {
            unset($this->selectedDeducciones[$index]);
            $this->selectedDeducciones = array_values($this->selectedDeducciones);
        } else {
            $this->selectedDeducciones[] = $deduccionId;
        }
    }

    public function guardarDeducciones()
    {
        $proveedor = Proveedor::findOrFail($this->proveedor_id);
        $proveedor->deducciones()->sync($this->selectedDeducciones);

        session()->flash('message', 'Deducciones actualizadas para el proveedor.');
        $this->showDeduccionesModal = false;
        $this->resetInputFields();
    }

    public function closeModal()
    {
        $this->showFormModal = false;
        $this->showDeduccionesModal = false;
        $this->resetInputFields();
    }

    public function updatedShowFormModal($value)
    {
        if (! $value) {
            $this->resetInputFields();
        }
    }

    public function updatedShowDeduccionesModal($value)
    {
        if (! $value) {
            $this->resetInputFields();
        }
    }

    private function resetInputFields()
    {
        $this->proveedor_id = null;
        $this->selectedDeducciones = [];
    }
};
?>

<div>
    <div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-9xl mx-auto">
        <div class="sm:flex sm:justify-between sm:items-center mb-8">
            <div class="mb-4 sm:mb-0">
                <h1 class="text-2xl md:text-3xl text-gray-800 dark:text-gray-100 font-bold">Asignar Deducciones a Proveedores</h1>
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
                        placeholder="Buscar por nombre o NIT..."
                    />
                </div>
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
                            <th wire:click="sortBy('nombre')" class="cursor-pointer px-6 py-4 text-left">
                                Nombre
                                @if ($sortField === 'nombre')
                                    <span class="ml-1">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </th>
                            <th class="px-6 py-4 text-left">NIT</th>
                            <th class="px-6 py-4 text-center">Deducciones Asignadas</th>
                            <th class="px-6 py-4 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse ($this->proveedores as $proveedor)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                <td class="px-6 py-4 whitespace-nowrap">{{ $proveedor->id }}</td>
                                <td class="px-6 py-4 whitespace-nowrap font-medium text-gray-900 dark:text-gray-100">
                                    {{ $proveedor->nombre }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    {{ $proveedor->nit }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $proveedor->deducciones_count > 0 ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400' : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400' }}">
                                        {{ $proveedor->deducciones_count }} deducción(es)
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    <button wire:click="abrirDeducciones({{ $proveedor->id }})" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-white bg-violet-500 rounded-md hover:bg-violet-600 transition">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                        </svg>
                                        Gestionar
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                    No se encontraron Proveedores.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                {{ $this->proveedores->links() }}
            </div>
        </div>

        {{-- Modal Gestionar Deducciones --}}
        <div wire:ignore.self wire:key="deducciones-modal"
            x-data="{ show: @entangle('showDeduccionesModal') }"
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
                        Gestionar Deducciones del Proveedor
                    </div>
                    <div class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Seleccione las deducciones que aplican a este proveedor.
                    </div>
                    <div class="mt-4">
                        @if (count($this->deducciones) > 0)
                            <div class="space-y-2">
                                @foreach ($this->deducciones as $deduccion)
                                    <label class="flex items-center gap-3 p-3 rounded-lg border {{ in_array($deduccion->id, $selectedDeducciones) ? 'border-violet-300 bg-violet-50 dark:border-violet-600 dark:bg-violet-900/20' : 'border-gray-200 dark:border-gray-600' }} cursor-pointer transition">
                                        <input
                                            type="checkbox"
                                            wire:click="toggleDeduccion({{ $deduccion->id }})"
                                            {{ in_array($deduccion->id, $selectedDeducciones) ? 'checked' : '' }}
                                            class="rounded border-gray-300 text-violet-500 focus:ring-violet-500"
                                        />
                                        <div class="flex-1">
                                            <div class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $deduccion->name }}</div>
                                            <div class="text-xs text-gray-500 dark:text-gray-400">
                                                {{ $deduccion->porcentaje }}% - {{ $deduccion->aplicar_a === 'base' ? 'Base' : 'IVA' }}
                                                @if ($deduccion->tipodeduccion)
                                                    - {{ $deduccion->tipodeduccion->name }}
                                                @endif
                                            </div>
                                        </div>
                                        @if (in_array($deduccion->id, $selectedDeducciones))
                                            <svg class="w-5 h-5 text-violet-500" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                            </svg>
                                        @endif
                                    </label>
                                @endforeach
                            </div>
                        @else
                            <div class="text-center py-4 text-gray-500 dark:text-gray-400 text-sm">
                                No hay deducciones activas disponibles.
                            </div>
                        @endif
                    </div>
                </div>
                <div class="flex flex-row justify-end px-6 py-4 bg-gray-100 dark:bg-gray-900/20 text-right">
                    <x-secondary-button wire:click="closeModal" class="mr-2">
                        Cancelar
                    </x-secondary-button>
                    <x-button wire:click="guardarDeducciones">
                        Guardar
                    </x-button>
                </div>
            </div>
        </div>
    </div>
</div>
