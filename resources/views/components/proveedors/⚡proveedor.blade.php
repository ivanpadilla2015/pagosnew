<?php

use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;
use App\Enums\RegimenSimplificadoEnum;
use App\Enums\TipoPersonaEnum;
use App\Enums\TipoCuentaEnum;
use App\Models\Proveedor;


new class extends Component
{
    use WithPagination;

    public $search = '';
    public $sortField = 'id';
    public $sortDirection = 'asc';

    public $proveedor_id;
    public $nombre;
    public $nit;
    public $digver;
    public $email;
    public $telefono;
    public $direccion;
    public $representante_legal;
    public $tipoper = '';
    public $regimensimpli = '';
    public $cuenta_bancaria;
    public $numero_cuenta;
    public $tipocuenta = '';

    public $confirmDeleteId = null;
    public $editing = false;
    public $showFormModal = false;
    public $showDeleteModal = false;

    #[Computed]
    public function proveedores()
    {
        return Proveedor::where('nombre', 'like', '%' . $this->search . '%')
            ->orWhere('nit', 'like', '%' . $this->search . '%')
            ->orWhere('email', 'like', '%' . $this->search . '%')
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate(10);
    }

    #[Computed]
    public function tipoPersonas()
    {
        return TipoPersonaEnum::cases();
    }

    #[Computed]
    public function regimenSimplificados()
    {
        return RegimenSimplificadoEnum::cases();
    }

    #[Computed]
    public function tipoCuentas()
    {
        return TipoCuentaEnum::cases();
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
            'nombre' => 'required|string|max:255',
            'nit' => 'required|string|max:255|unique:proveedors,nit',
            'digver' => 'nullable|string|max:10',
            'email' => 'required|email|max:255|unique:proveedors,email',
            'telefono' => 'nullable|string|max:30',
            'direccion' => 'nullable|string|max:255',
            'representante_legal' => 'nullable|string|max:255',
            'tipoper' => 'required|integer|in:1,2',
            'regimensimpli' => 'required|boolean',
            'cuenta_bancaria' => 'nullable|string|max:255',
            'numero_cuenta' => 'nullable|string|max:255',
            'tipocuenta' => 'required|integer|in:1,2',
        ]);

        Proveedor::create($this->getFormData());

        session()->flash('message', 'Proveedor creado exitosamente.');
        $this->showFormModal = false;
        $this->editing = false;
        $this->resetInputFields();
    }

    public function edit($id)
    {
        $proveedor = Proveedor::findOrFail($id);
        $this->proveedor_id = $proveedor->id;
        $this->nombre = $proveedor->nombre;
        $this->nit = $proveedor->nit;
        $this->digver = $proveedor->digver;
        $this->email = $proveedor->email;
        $this->telefono = $proveedor->telefono;
        $this->direccion = $proveedor->direccion;
        $this->representante_legal = $proveedor->representante_legal;
        $this->tipoper = $proveedor->tipoper->value;
        $this->regimensimpli = $proveedor->regimensimpli->value;
        $this->cuenta_bancaria = $proveedor->cuenta_bancaria;
        $this->numero_cuenta = $proveedor->numero_cuenta;
        $this->tipocuenta = $proveedor->tipocuenta->value;
        $this->editing = true;
        $this->showFormModal = true;
    }

    public function update()
    {
        $this->validate([
            'nombre' => 'required|string|max:255',
            'nit' => 'required|string|max:255|unique:proveedors,nit,' . $this->proveedor_id,
            'digver' => 'nullable|string|max:10',
            'email' => 'required|email|max:255|unique:proveedors,email,' . $this->proveedor_id,
            'telefono' => 'nullable|string|max:30',
            'direccion' => 'nullable|string|max:255',
            'representante_legal' => 'nullable|string|max:255',
            'tipoper' => 'required|integer|in:1,2',
            'regimensimpli' => 'required|boolean',
            'cuenta_bancaria' => 'nullable|string|max:255',
            'numero_cuenta' => 'nullable|string|max:255',
            'tipocuenta' => 'required|integer|in:1,2',
        ]);

        $proveedor = Proveedor::findOrFail($this->proveedor_id);
        $proveedor->update($this->getFormData());

        session()->flash('message', 'Proveedor actualizado exitosamente.');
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
        Proveedor::findOrFail($this->confirmDeleteId)->delete();
        session()->flash('message', 'Proveedor eliminado exitosamente.');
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
            'nombre' => $this->nombre,
            'nit' => $this->nit,
            'digver' => $this->digver,
            'email' => $this->email,
            'telefono' => $this->telefono,
            'direccion' => $this->direccion,
            'representante_legal' => $this->representante_legal,
            'tipoper' => $this->tipoper,
            'regimensimpli' => $this->regimensimpli,
            'cuenta_bancaria' => $this->cuenta_bancaria,
            'numero_cuenta' => $this->numero_cuenta,
            'tipocuenta' => $this->tipocuenta,
        ];
    }

    private function resetInputFields()
    {
        $this->proveedor_id = null;
        $this->nombre = '';
        $this->nit = '';
        $this->digver = '';
        $this->email = '';
        $this->telefono = '';
        $this->direccion = '';
        $this->representante_legal = '';
        $this->tipoper = '';
        $this->regimensimpli = '';
        $this->cuenta_bancaria = '';
        $this->numero_cuenta = '';
        $this->tipocuenta = '';
    }

};
?>

<div>
    <div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-9xl mx-auto">
        <div class="sm:flex sm:justify-between sm:items-center mb-8">
            <div class="mb-4 sm:mb-0">
                <h1 class="text-2xl md:text-3xl text-gray-800 dark:text-gray-100 font-bold">Proveedores</h1>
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
                        placeholder="Buscar por nombre, NIT o email..."
                    />
                </div>
                <x-button wire:click="create">
                    <svg class="w-4 h-4 fill-current shrink-0" viewBox="0 0 16 16">
                        <path d="M15 7H9V1c0-.6-.4-1-1-1S7 .4 7 1v6H1c-.6 0-1 .4-1 1s.4 1 1 1h6v6c0 .6.4 1 1 1s1-.4 1-1V9h6c.6 0 1-.4 1-1s-.4-1-1-1z" />
                    </svg>
                    <span class="ml-2">Nuevo Proveedor</span>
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
                            <th wire:click="sortBy('nombre')" class="cursor-pointer px-6 py-4 text-left">
                                Nombre
                                @if ($sortField === 'nombre')
                                    <span class="ml-1">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </th>
                            <th wire:click="sortBy('nit')" class="cursor-pointer px-6 py-4 text-left">
                                NIT
                                @if ($sortField === 'nit')
                                    <span class="ml-1">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </th>
                            <th class="px-6 py-4 text-left">Email</th>
                            <th class="px-6 py-4 text-left">Teléfono</th>
                            <th class="px-6 py-4 text-left">Tipo</th>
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
                                <td class="px-6 py-4 whitespace-nowrap">{{ $proveedor->nit }}-{{ $proveedor->digver }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $proveedor->email }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $proveedor->telefono }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex rounded-full bg-violet-100 px-2.5 py-0.5 text-xs font-medium text-violet-700 dark:bg-violet-900/30 dark:text-violet-400">
                                        {{ $proveedor->tipoper->label() }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <button wire:click="edit({{ $proveedor->id }})" class="text-indigo-500 hover:text-indigo-700 dark:hover:text-indigo-400">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        </button>
                                        <button wire:click="confirmDelete({{ $proveedor->id }})" class="text-red-500 hover:text-red-700 dark:hover:text-red-400">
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
                                    No se encontraron proveedores.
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
                        {{ $editing ? 'Editar Proveedor' : 'Crear Proveedor' }}
                    </div>
                    <div class="mt-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <x-label for="nombre" value="Nombre" />
                                <x-input id="nombre" type="text" wire:model="nombre" class="w-full" />
                                <x-input-error for="nombre" />
                            </div>
                            <div>
                                <x-label for="nit" value="NIT" />
                                <x-input id="nit" type="text" wire:model="nit" class="w-full" />
                                <x-input-error for="nit" />
                            </div>
                            <div>
                                <x-label for="digver" value="Dígito Verificación" />
                                <x-input id="digver" type="text" wire:model="digver" class="w-full" />
                                <x-input-error for="digver" />
                            </div>
                            <div>
                                <x-label for="email" value="Email" />
                                <x-input id="email" type="email" wire:model="email" class="w-full" />
                                <x-input-error for="email" />
                            </div>
                            <div>
                                <x-label for="telefono" value="Teléfono" />
                                <x-input id="telefono" type="text" wire:model="telefono" class="w-full" />
                                <x-input-error for="telefono" />
                            </div>
                            <div>
                                <x-label for="direccion" value="Dirección" />
                                <x-input id="direccion" type="text" wire:model="direccion" class="w-full" />
                                <x-input-error for="direccion" />
                            </div>
                            <div>
                                <x-label for="representante_legal" value="Representante Legal" />
                                <x-input id="representante_legal" type="text" wire:model="representante_legal" class="w-full" />
                                <x-input-error for="representante_legal" />
                            </div>
                            <div>
                                <x-label for="tipoper" value="Tipo de Persona" />
                                <select id="tipoper" wire:model="tipoper" class="form-input w-full">
                                    <option value="">Seleccione...</option>
                                    @foreach ($this->tipoPersonas as $tipoPersona)
                                        <option value="{{ $tipoPersona->value }}">{{ $tipoPersona->label() }}</option>
                                    @endforeach
                                </select>
                                <x-input-error for="tipoper" />
                            </div>
                            <div>
                                <x-label for="regimensimpli" value="Régimen Simplificado" />
                                <select id="regimensimpli" wire:model="regimensimpli" class="form-input w-full">
                                    <option value="">Seleccione...</option>
                                    @foreach ($this->regimenSimplificados as $regimenSimplificado)
                                        <option value="{{ $regimenSimplificado->value }}">{{ $regimenSimplificado->label() }}</option>
                                    @endforeach
                                </select>
                                <x-input-error for="regimensimpli" />
                            </div>
                            <div>
                                <x-label for="cuenta_bancaria" value="Cuenta Bancaria" />
                                <x-input id="cuenta_bancaria" type="text" wire:model="cuenta_bancaria" class="w-full" />
                                <x-input-error for="cuenta_bancaria" />
                            </div>
                            <div>
                                <x-label for="numero_cuenta" value="Número de Cuenta" />
                                <x-input id="numero_cuenta" type="text" wire:model="numero_cuenta" class="w-full" />
                                <x-input-error for="numero_cuenta" />
                            </div>
                            <div>
                                <x-label for="tipocuenta" value="Tipo de Cuenta" />
                                <select id="tipocuenta" wire:model="tipocuenta" class="form-input w-full">
                                    <option value="">Seleccione...</option>
                                    @foreach ($this->tipoCuentas as $tipoCuenta)
                                        <option value="{{ $tipoCuenta->value }}">{{ $tipoCuenta->label() }}</option>
                                    @endforeach
                                </select>
                                <x-input-error for="tipocuenta" />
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
                        Eliminar Proveedor
                    </div>
                    <div class="mt-4 text-gray-600 dark:text-gray-400">
                        ¿Está seguro de que desea eliminar este proveedor? Esta acción no se puede deshacer.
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