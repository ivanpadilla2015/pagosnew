<?php

use Livewire\Component;
use App\Models\Contrainter;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public $search = '';
    public $sortField = 'id';
    public $sortDirection = 'asc';

    public $contrainter_id;
    public $detalle;
    public $concargo_a;
    public $plazoejecucion;

    public $confirmDeleteId = null;
    public $editing = false;
    public $showFormModal = false;
    public $showDeleteModal = false;

    #[Computed]
    public function contrainters()
    {
        return Contrainter::where('detalle', 'like', '%' . $this->search . '%')
            ->orWhere('concargo_a', 'like', '%' . $this->search . '%')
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

    public function store()
    {
        $this->validate([
            'detalle' => 'required|string|max:255',
            'concargo_a' => 'required|string|max:255',
            'plazoejecucion' => 'nullable|date',
        ]);

        contrainter::create($this->getFormData());

        session()->flash('message', 'Contrainter creado exitosamente.');
        $this->showFormModal = false;
        $this->editing = false;
        $this->resetInputFields();
    }

    public function edit($id)
    {
        $contrainter = contrainter::findOrFail($id);
        $this->contrainter_id = $contrainter->id;
        $this->detalle = $contrainter->detalle;
        $this->concargo_a = $contrainter->concargo_a;
        $this->plazoejecucion = $contrainter->plazoejecucion?->format('Y-m-d');

        $this->editing = true;
        $this->showFormModal = true;
    }

    public function update()
    {
        $this->validate([
            'detalle' => 'required|string|max:255',
            'concargo_a' => 'required|string|max:255',
            'plazoejecucion' => 'nullable|date',
        ]);

        $contrainter = contrainter::findOrFail($this->contrainter_id);
        $contrainter->update($this->getFormData());

        session()->flash('message', 'Contrainter actualizado exitosamente.');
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
        contrainter::findOrFail($this->confirmDeleteId)->delete();
        session()->flash('message', 'Contrainter eliminado exitosamente.');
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
            'detalle' => $this->detalle,
            'concargo_a' => $this->concargo_a,
            'plazoejecucion' => $this->plazoejecucion,
        ];
    }

    private function resetInputFields()
    {
        $this->contrainter_id = null;
        $this->detalle = null;
        $this->concargo_a = null;
        $this->plazoejecucion = null;
    }


};
?>

<div>
    
    <div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-9xl mx-auto">
        <div class="sm:flex sm:justify-between sm:items-center mb-8">
            <div class="mb-4 sm:mb-0">
                <h1 class="text-2xl md:text-3xl text-gray-800 dark:text-gray-100 font-bold">Contrainters</h1>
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
                        placeholder="Buscar por detalle o concargo a..."
                    />
                </div>
                <x-button wire:click="create">
                    <svg class="w-4 h-4 fill-current shrink-0" viewBox="0 0 16 16">
                        <path d="M15 7H9V1c0-.6-.4-1-1-1S7 .4 7 1v6H1c-.6 0-1 .4-1 1s.4 1 1 1h6v6c0 .6.4 1 1 1s1-.4 1-1V9h6c.6 0 1-.4 1-1s-.4-1-1-1z" />
                    </svg>
                    <span class="ml-2">Nuevo Contrainter</span>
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
                            <th wire:click="sortBy('detalle')" class="cursor-pointer px-6 py-4 text-left">
                                Detalle
                                @if ($sortField === 'detalle')
                                    <span class="ml-1">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </th>
                            <th class="px-6 py-4 text-left">Concargo a</th>
                            <th class="px-6 py-4 text-left">Plazo Ejecución</th>
                            <th class="px-6 py-4 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse ($this->contrainters as $contrainter)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                <td class="px-6 py-4 whitespace-nowrap">{{ $contrainter->id }}</td>
                                <td class="px-6 py-4 whitespace-nowrap font-medium text-gray-900 dark:text-gray-100">
                                    {{ $contrainter->detalle }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $contrainter->concargo_a }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $contrainter->plazoejecucion?->format('d/m/Y') }}</td>
                                
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <button wire:click="edit({{ $contrainter->id }})" class="text-indigo-500 hover:text-indigo-700 dark:hover:text-indigo-400">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        </button>
                                        <button wire:click="confirmDelete({{ $contrainter->id }})" class="text-red-500 hover:text-red-700 dark:hover:text-red-400">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                    No se encontraron contrainters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                {{ $this->contrainters->links() }}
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
                        {{ $editing ? 'Editar Contrainter' : 'Crear Contrainter' }}
                    </div>
                    <div class="mt-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <x-label for="detalle" value="Detalle" />
                                <x-input id="detalle" type="text" wire:model="detalle" class="w-full" />
                                <x-input-error for="detalle" />
                            </div>
                            <div>
                                <x-label for="concargo_a" value="Concargo a" />
                                <x-input id="concargo_a" type="text" wire:model="concargo_a" class="w-full" />
                                <x-input-error for="concargo_a" />
                            </div>
                            <div>
                                <x-label for="plazoejecucion" value="Plazo Ejecución" />
                                <x-input id="plazoejecucion" type="date" wire:model="plazoejecucion" class="w-full" />
                                <x-input-error for="plazoejecucion" />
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
                        Eliminar Contrainter
                    </div>
                    <div class="mt-4 text-gray-600 dark:text-gray-400">
                        ¿Está seguro de que desea eliminar este contrainter? Esta acción no se puede deshacer.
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
