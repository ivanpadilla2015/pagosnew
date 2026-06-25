<?php

use Livewire\Component;
use App\Models\Dependencia;
use App\Models\Regional;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public $search = '';
    public $sortField = 'id';
    public $sortDirection = 'asc';

    public $dependencia_id;
    public $name;
    public $regional_id;
    public $lugar;
    public $estapilla;
    public $porcentaje;
    public $base_minima_uvt;

    public $confirmDeleteId = null;
    public $editing = false;
    public $showFormModal = false;
    public $showDeleteModal = false;

    #[Computed]
    public function dependencias()
    {
        return Dependencia::with('regional')
            ->where('name', 'like', '%' . $this->search . '%')
            ->orWhere('lugar', 'like', '%' . $this->search . '%')
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate(10);
    }

    #[Computed]
    public function regionals()
    {
        return Regional::orderBy('name')->get();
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
            'regional_id' => 'nullable|exists:regionals,id',
            'lugar' => 'nullable|string|max:255',
            'estapilla' => 'nullable|string|max:255',
            'porcentaje' => 'nullable|numeric|min:0|max:100',
            'base_minima_uvt' => 'nullable|numeric|min:0',
        ]);

        Dependencia::create($this->getFormData());

        session()->flash('message', 'Dependencia creada exitosamente.');
        $this->showFormModal = false;
        $this->editing = false;
        $this->resetInputFields();
    }

    public function edit($id)
    {
        $dependencia = Dependencia::findOrFail($id);
        $this->dependencia_id = $dependencia->id;
        $this->name = $dependencia->name;
        $this->regional_id = $dependencia->regional_id;
        $this->lugar = $dependencia->lugar;
        $this->estapilla = $dependencia->estapilla;
        $this->porcentaje = $dependencia->porcentaje;
        $this->base_minima_uvt = $dependencia->base_minima_uvt;

        $this->editing = true;
        $this->showFormModal = true;
    }

    public function update()
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'regional_id' => 'nullable|exists:regionals,id',
            'lugar' => 'nullable|string|max:255',
            'estapilla' => 'nullable|string|max:255',
            'porcentaje' => 'nullable|numeric|min:0|max:100',
            'base_minima_uvt' => 'nullable|numeric|min:0',
        ]);

        $dependencia = Dependencia::findOrFail($this->dependencia_id);
        $dependencia->update($this->getFormData());

        session()->flash('message', 'Dependencia actualizada exitosamente.');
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
        Dependencia::findOrFail($this->confirmDeleteId)->delete();
        session()->flash('message', 'Dependencia eliminada exitosamente.');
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
            'regional_id' => $this->regional_id,
            'lugar' => $this->lugar,
            'estapilla' => $this->estapilla,
            'porcentaje' => $this->porcentaje,
            'base_minima_uvt' => $this->base_minima_uvt,
        ];
    }

    private function resetInputFields()
    {
        $this->dependencia_id = null;
        $this->name = null;
        $this->regional_id = null;
        $this->lugar = null;
        $this->estapilla = null;
        $this->porcentaje = null;
        $this->base_minima_uvt = null;
    }
};
?>

<div>
    <div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-9xl mx-auto">
        <div class="sm:flex sm:justify-between sm:items-center mb-8">
            <div class="mb-4 sm:mb-0">
                <h1 class="text-2xl md:text-3xl text-gray-800 dark:text-gray-100 font-bold">Dependencias</h1>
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
                        placeholder="Buscar por nombre o lugar..."
                    />
                </div>
                <x-button wire:click="create">
                    <svg class="w-4 h-4 fill-current shrink-0" viewBox="0 0 16 16">
                        <path d="M15 7H9V1c0-.6-.4-1-1-1S7 .4 7 1v6H1c-.6 0-1 .4-1 1s.4 1 1 1h6v6c0 .6.4 1 1 1s1-.4 1-1V9h6c.6 0 1-.4 1-1s-.4-1-1-1z" />
                    </svg>
                    <span class="ml-2">Nueva Dependencia</span>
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
                            <th class="px-6 py-4 text-left">Regional</th>
                            <th wire:click="sortBy('lugar')" class="cursor-pointer px-6 py-4 text-left">
                                Lugar
                                @if ($sortField === 'lugar')
                                    <span class="ml-1">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </th>
                            <th class="px-6 py-4 text-left">Estapilla</th>
                            <th class="px-6 py-4 text-right">Porcentaje</th>
                            <th class="px-6 py-4 text-right">Base Mín. UVT</th>
                            <th class="px-6 py-4 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse ($this->dependencias as $dependencia)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                <td class="px-6 py-4 whitespace-nowrap">{{ $dependencia->id }}</td>
                                <td class="px-6 py-4 whitespace-nowrap font-medium text-gray-900 dark:text-gray-100">
                                    {{ $dependencia->name }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-gray-600 dark:text-gray-300">
                                    {{ $dependencia->regional->name ?? '-' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-gray-600 dark:text-gray-300">
                                    {{ $dependencia->lugar ?? '-' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-gray-600 dark:text-gray-300">
                                    {{ $dependencia->estapilla ?? '-' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    {{ $dependencia->porcentaje ? $dependencia->porcentaje.'%' : '-' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    {{ $dependencia->base_minima_uvt ? number_format($dependencia->base_minima_uvt, 2, ',', '.') : '-' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <button wire:click="edit({{ $dependencia->id }})" class="text-indigo-500 hover:text-indigo-700 dark:hover:text-indigo-400">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        </button>
                                        <button wire:click="confirmDelete({{ $dependencia->id }})" class="text-red-500 hover:text-red-700 dark:hover:text-red-400">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                    No se encontraron Dependencias.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                {{ $this->dependencias->links() }}
            </div>
        </div>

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
                        {{ $editing ? 'Editar Dependencia' : 'Crear Dependencia' }}
                    </div>
                    <div class="mt-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div class="col-span-2">
                                <x-label for="name" value="Nombre" />
                                <x-input id="name" type="text" wire:model="name" class="w-full" />
                                <x-input-error for="name" />
                            </div>
                            <div>
                                <x-label for="regional_id" value="Regional" />
                                <select id="regional_id" wire:model="regional_id" class="w-full border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 rounded-md shadow-sm focus:border-violet-500 focus:ring-violet-500 text-sm">
                                    <option value="">Seleccione...</option>
                                    @foreach ($this->regionals as $regional)
                                        <option value="{{ $regional->id }}">{{ $regional->name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error for="regional_id" />
                            </div>
                            <div>
                                <x-label for="lugar" value="Lugar" />
                                <x-input id="lugar" type="text" wire:model="lugar" class="w-full" />
                                <x-input-error for="lugar" />
                            </div>
                            <div>
                                <x-label for="estapilla" value="Estapilla" />
                                <x-input id="estapilla" type="text" wire:model="estapilla" class="w-full" />
                                <x-input-error for="estapilla" />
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
                        Eliminar Dependencia
                    </div>
                    <div class="mt-4 text-gray-600 dark:text-gray-400">
                        ¿Está seguro de que desea eliminar esta Dependencia? Esta acción no se puede deshacer.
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
