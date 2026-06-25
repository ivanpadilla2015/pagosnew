<?php

/**
 * ========================================================================
 * COMPONENTE LIVEWIRE: pago-factura
 * ========================================================================
 *
 * Propósito: Gestión completa de pagos de facturas asociados a contratos.
 *
 * Flujo principal:
 *   1. El usuario busca y selecciona un contrato por número.
 *   2. El sistema muestra los datos del contrato (proveedor, registros, rubros, saldo).
 *   3. El usuario llena los datos del pago (fecha, informe).
 *   4. El usuario agrega detalles de facturas (una o más) desde un modal secundario.
 *   5. Al guardar, se crea el pago como "borrador" y se incrementa el consecutivo del contrato.
 *   6. El pago puede confirmarse (bloquea edición) o eliminarse.
 *
 * Modelos involucrados:
 *   - Pago              → Registro principal del pago.
 *   - Contrato          → Contrato al que pertenece el pago.
 *   - Pagodeta          → Detalle de cada factura dentro del pago.
 *   - Pagodetarubro     → Snapshot del saldo de un rubro al momento del pago.
 *   - Pagodetaregistro  → Snapshot de los datos de un registro al momento del pago.
 *   - Factura           → Factura asociada al contrato (se crea o se reutiliza).
 *   - Dependencia       → Dependencia que genera la factura.
 *   - uso               → Uso/actividad a la que se imputa la factura.
 *   - Movirubro         → Movimiento de rubro del registro del contrato.
 *   - Registro          → Registro del contrato (primer registro, adición, reducción).
 *
 * Estados del pago:
 *   - "borrador"    → editable, puede agregar más facturas o confirmar.
 *   - "confirmado"  → bloqueado, solo lectura.
 *
 * Restricción de edición:
 *   - Solo se puede editar, confirmar o eliminar el ÚLTIMO pago del contrato.
 *   - Esto evita inconsistencias en los saldos de movirubros, ya que se
 *     trabajan con saldos acumulativos y editar un pago anterior rompería
 *     la secuencia de deducciones.
 *
 * Afectación de saldos (movirubros):
 *   - Al guardar un pago, cada detalle (factura por rubro) descuenta su valor
 *     del campo saldo_rubro en la tabla movirubros.
 *   - Antes de descontar, se guarda un snapshot en pagodetarubros con:
 *       * saldo_anterior → saldo del rubro antes de la deducción.
 *       * saldo_rubro    → saldo del rubro después de la deducción.
 *   - Esto permite consultar el pago con la información real al momento de
 *     su creación, sin depender de saldos actuales.
 *
 * Snapshot de registros (pagodetaregistros):
 *   - Al guardar un pago, se guarda un snapshot de cada registro asociado
 *     a los movirubros usados en los detalles.
 *   - Contiene: número, valor, fecha, estado, plazo, tipo, dependencia.
 *   - Esto permite consultar el pago con los datos del registro al momento
 *     de su creación.
 *
 * Validación de saldo al agregar detalle:
 *   - Al agregar un detalle de factura, se valida que el valor no exceda
 *     el saldo disponible del rubro seleccionado.
 *   - Saldo disponible = saldo_DB + detalles_viejos - detalles_actuales.
 *   - Esto aplica tanto para pagos nuevos como para edición de pagos.
 */

use Livewire\Component;
use App\Models\Pago;
use App\Models\Contrato;
use App\Models\Registro;
use App\Models\Pagodeta;
use App\Models\Pagodetarubro;
use App\Models\Pagodetaregistro;
use App\Models\Factura;
use App\Models\Dependencia;
use App\Models\uso;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    // =====================================================================
    // PROPIEDADES DE ESTADO - BÚSQUEDA Y ORDENAMIENTO
    // =====================================================================

    /** @var string Texto de búsqueda para filtrar pagos por contrato o número de pago */
    public $search = '';

    /** @var string Campo por el cual se ordena la tabla de pagos */
    public $sortField = 'id';

    /** @var string Dirección del ordenamiento: 'asc' o 'desc' */
    public $sortDirection = 'desc';

    // =====================================================================
    // PROPIEDADES DE ESTADO - MODALES
    // =====================================================================

    /** @var int|null ID del pago que se está editando o creando */
    public $pago_id;

    /** @var bool Controla la visibilidad del modal de formulario (crear/editar pago) */
    public $showFormModal = false;

    /** @var bool Controla la visibilidad del modal de confirmación de eliminación */
    public $showDeleteModal = false;

    /** @var int|null ID del pago a eliminar (para confirmación) */
    public $confirmDeleteId = null;

    /** @var bool Indica si el formulario está en modo edición (true) o creación (false) */
    public $editing = false;

    // =====================================================================
    // PROPIEDADES DE ESTADO - CAMPOS DEL FORMULARIO DE PAGO
    // =====================================================================

    /** @var string Número consecutivo automático del pago (se genera al seleccionar contrato) */
    public $num_pago;

    /** @var string Fecha del pago en formato Y-m-d (se prellena con la fecha actual) */
    public $fecha_pago;

    /** @var float Total del pago (se calcula automáticamente sumando los valores de los detalles) */
    public $total_pago = 0;

    /** @var int Número de informe al que pertenece el pago (se toma del contrato) */
    public $informe_pert;

    /** @var int|null ID del contrato seleccionado */
    public $contrato_id;

    // =====================================================================
    // PROPIEDADES DE ESTADO - BÚSQUEDA DE CONTRATO
    // =====================================================================

    /** @var string Texto ingresado por el usuario para buscar el contrato */
    public $numcontrato = '';

    /** @var bool Indica si se encontró y seleccionó un contrato */
    public $contrato_encontrado = false;

    /** @var array Resultados de la búsqueda de contrato (hasta 10 coincidencias) */
    public $resultados_busqueda = [];

    // =====================================================================
    // PROPIEDADES DE ESTADO - DATOS DEL CONTRATO SELECCIONADO
    // =====================================================================

    /** @var array|null Datos completos del contrato seleccionado (proveedor, registros, etc.) */
    public $contrato_data = null;

    /** @var array Lista de registros del contrato con sus movimientos de rubro */
    public $registros = [];

    /** @var float Valor total del contrato (primer registro + adiciones) */
    public $valor_total_contrato = 0;

    /** @var float Saldo disponible del contrato (valor total - reducciones) */
    public $saldo_contrato = 0;

    /** @var bool Indica si el campo "informe_pert" está en modo edición */
    public $editando_informe = false;

    // =====================================================================
    // PROPIEDADES DE ESTADO - DETALLE DE FACTURAS (pagodeta)
    // =====================================================================

    /**
     * @var array Lista de detalles de facturas agregados al pago.
     * Cada elemento contiene:
     *   - numfac            => Número de factura
     *   - fechafac          => Fecha de la factura (Y-m-d)
     *   - valorfac          => Valor de la factura
     *   - dependencia_id    => ID de la dependencia
     *   - dependencia_nombre=> Nombre de la dependencia (para mostrar)
     *   - uso_id            => ID del uso
     *   - uso_nombre        => Nombre del uso (para mostrar)
     *   - movirubro_id      => ID del movimiento de rubro
     *   - movirubro_info    => Nombre del rubro (para mostrar)
     *   - saldo_rubro       => Saldo del rubro al momento de agregar
     */
    public $detalles = [];

    /** @var string N° de factura (campo del modal de detalle) */
    public $new_numfac = '';

    /** @var string Fecha de la factura (campo del modal de detalle) */
    public $new_fechafac = '';

    /** @var float Valor de la factura (campo del modal de detalle) */
    public $new_valorfac = 0;

    /** @var float Base gravable de la factura (campo del modal de detalle) */
    public $new_basefac = 0;

    /** @var float Valor del IVA de la factura (campo del modal de detalle) */
    public $new_ivafac = 0;

    /** @var string ID de la dependencia seleccionada (campo del modal de detalle) */
    public $new_dependencia_id = '';

    /** @var string ID del uso seleccionado (campo del modal de detalle) */
    public $new_uso_id = '';

    /** @var string ID del movimiento de rubro seleccionado (campo del modal de detalle) */
    public $new_movirubro_id = '';

    /** @var bool Controla la visibilidad del modal para agregar factura */
    public $showDetalleModal = false;

    /** @var array Lista de usos disponibles para el rubro seleccionado (se carga dinámicamente) */
    public $usos_select = [];

    // =====================================================================
    // PROPIEDADES DE ESTADO - VALIDACIÓN DE SALDO Y RESTRICCIÓN EDICIÓN
    // =====================================================================

    /**
     * Suma de valores de detalles viejos (cargados del DB al editar) por cada movirubro.
     * Se usa para calcular el saldo disponible al agregar un nuevo detalle.
     *
     * Ejemplo: [movirubro_id => 600000, ...]
     *
     * Al editar un pago:
     *   - El DB saldo_rubro ya tiene los viejos deducidos.
     *   - old_detalles_por_movirubro contiene lo que se restó.
     *   - Fórmula: disponible = DB_saldo + old_detalles[mov] - committed
     *
     * Al crear un pago nuevo:
     *   - old_detalles_por_movirubro está vacío (0).
     *   - Fórmula: disponible = DB_saldo - committed
     */
    public $old_detalles_por_movirubro = [];

    /** @var bool Indica si el pago seleccionado es el último del contrato (para habilitar edición) */
    public $es_ultimo_pago = false;

    // =====================================================================
    // MÉTODOS COMPUTADOS (se recalculan automáticamente)
    // =====================================================================

    /**
     * Obtiene todas las dependencias ordenadas por nombre.
     * Se usa en el select del modal de agregar factura.
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    #[Computed]
    public function dependencias()
    {
        $regionalId = auth()->user()->regional_id;

        return Dependencia::where('regional_id', $regionalId)
            ->orderBy('name')
            ->get();
    }

    /**
     * Calcula la clase CSS para el color del saldo del contrato.
     *
     * - "gray"  → Si el valor total es 0 o menor (sin contrato).
     * - "green" → Si el saldo es mayor al 50% del total (suficiente).
     * - "red"   → Si el saldo es 50% o menos del total (poco saldo).
     *
     * @return string Nombre de la clase de color
     */
    #[Computed]
    public function saldoColorClass(): string
    {
        if ($this->valor_total_contrato <= 0) {
            return 'gray';
        }

        $porcentaje = ($this->saldo_contrato / $this->valor_total_contrato) * 100;

        return $porcentaje > 50 ? 'green' : 'red';
    }

    /**
     * Calcula el porcentaje de saldo disponible respecto al valor total del contrato.
     *
     * @return float Porcentaje (0 - 100+)
     */
    #[Computed]
    public function saldoPorcentaje(): float
    {
        if ($this->valor_total_contrato <= 0) {
            return 0;
        }

        return round(($this->saldo_contrato / $this->valor_total_contrato) * 100, 1);
    }

    /**
     * Obtiene la lista paginada de pagos con búsqueda y ordenamiento.
     * Busca por número de contrato o número de pago.
     *
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    #[Computed]
    public function pagos()
    {
        return Pago::with(['contrato.proveedor'])
            ->whereHas('contrato', fn ($q) => $q->where('numcontrato', 'like', '%' . $this->search . '%'))
            ->orWhere('num_pago', 'like', '%' . $this->search . '%')
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate(10);
    }

    // =====================================================================
    // MÉTODOS DE VERIFICACIÓN DE ÚLTIMO PAGO
    // =====================================================================

    /**
     * Verifica si un pago es el último pago del contrato al que pertenece.
     *
     * Restricción de edición: Solo se puede editar, confirmar o eliminar
     * el último pago de un contrato. Esto evita inconsistencias en los
     * saldos de movirubros, ya que se trabajan con saldos acumulativos
     * y editar un pago anterior rompería la secuencia de deducciones.
     *
     * @param int $pagoId ID del pago a verificar
     * @return bool true si es el último pago del contrato
     */
    private function esUltimoPagoDelContrato(int $pagoId): bool
    {
        $pago = Pago::find($pagoId);
        if (! $pago) {
            return false;
        }

        $ultimoPago = Pago::where('contrato_id', $pago->contrato_id)
            ->orderByDesc('id')
            ->first();

        return $ultimoPago && $ultimoPago->id === $pagoId;
    }

    // =====================================================================
    // MÉTODOS DE ORDENAMIENTO Y BÚSQUEDA DE LA TABLA PRINCIPAL
    // =====================================================================

    /**
     * Alterna el ordenamiento de la tabla por el campo indicado.
     * Si ya está ordenado por ese campo, cambia la dirección (asc/desc).
     * Si es un campo nuevo, ordena ascendente por defecto.
     *
     * @param string $field Nombre del campo por el cual ordenar
     */
    public function sortBy($field)
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    /**
     * Resetea la paginación cuando el usuario cambia el texto de búsqueda.
     * Se ejecuta automáticamente al modificar $search.
     */
    public function updatingSearch()
    {
        $this->resetPage();
    }

    // =====================================================================
    // MÉTODOS DEL MODAL DE FORMULARIO (CREAR / EDITAR PAGO)
    // =====================================================================

    /**
     * Abre el modal para crear un nuevo pago.
     * Resetea todos los campos del formulario y establece la fecha actual.
     */
    public function create()
    {
        $this->resetInputFields();
        $this->fecha_pago = now()->format('Y-m-d');
        $this->editing = false;
        $this->showFormModal = true;
    }

    // =====================================================================
    // MÉTODOS DE BÚSQUEDA Y SELECCIÓN DE CONTRATO
    // =====================================================================

    /**
     * Busca contratos por número (parcial, mínimo 2 caracteres).
     * Muestra hasta 10 resultados en un dropdown.
     * Si el texto tiene menos de 2 caracteres, limpia los resultados.
     */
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

    /**
     * Selecciona un contrato de los resultados de búsqueda.
     *
     * Realiza las siguientes acciones:
     *   1. Carga el contrato con todas sus relaciones (proveedor, registros, rubros).
     *   2. Genera el número de pago consecutivo (cansecu_pagos + 1).
     *   3. Establece el número de informe (cansecu_infor o 1 por defecto).
     *   4. Transforma los registros a un formato simplificado para la vista.
     *   5. Calcula el valor total y saldo del contrato.
     *   6. Limpia los errores de validación del contrato.
     *
     * @param int $contratoId ID del contrato seleccionado
     */
    public function seleccionarContrato($contratoId)
    {
        $contrato = Contrato::with(['proveedor', 'registros.tiporegistro', 'registros.movirubros.rubro'])->find($contratoId);

        if ($contrato) {
            $this->contrato_id = $contrato->id;
            $this->numcontrato = $contrato->numcontrato;
            $this->contrato_encontrado = true;
            $this->resultados_busqueda = [];
            $this->contrato_data = $contrato->toArray();

            // Limpiar errores de validación al seleccionar contrato
            $this->resetErrorBag(['contrato_id', 'numcontrato']);

            // Generar número de pago consecutivo
            $nuevoConsecutivo = ($contrato->cansecu_pagos ?? 0) + 1;
            $this->num_pago = (string) $nuevoConsecutivo;

            // Establecer informe_pert desde cansecu_infor (o 1 si es 0)
            $this->informe_pert = ($contrato->cansecu_infor ?? 0) > 0 ? $contrato->cansecu_infor : 1;

            // Transformar registros a formato simplificado para la vista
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

    /**
     * Calcula el valor total y saldo disponible de un contrato.
     *
     * Fórmula:
     *   - Valor Total  = Primer Registro + Suma de Adiciones (desde registros)
     *   - Saldo        = Suma de todos los saldo_rubro de movirubros del contrato
     *
     * El saldo se calcula desde movirubros porque es ahí donde se descuentan
     * los pagos realizados. Si se calculara desde registros, no se reflejarían
     * las deducciones de pagos anteriores.
     *
     * Tipos de registro (para valor_total):
     *   - tiporegistro_id = 1 → Primer Registro (valor base)
     *   - tiporegistro_id = 2 → Adición (sumar)
     *   - tiporegistro_id = 3 → Reducción (restar)
     *
     * @param Contrato $contrato Instancia del contrato con registros y movirubros cargados
     */
    private function calcularValoresContrato(Contrato $contrato): void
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

        $this->valor_total_contrato = $valorInicial + $adiciones;

        // =================================================================
        // SALDO REAL: Suma de saldo_rubro de todos los movirubros del contrato.
        // Este saldo se actualiza al hacer pagos (guardarDetalleFacturas),
        // por lo que refleja el saldo real disponible.
        // =================================================================
        $this->saldo_contrato = 0;
        foreach ($contrato->registros as $registro) {
            foreach ($registro->movirubros as $movirubro) {
                $this->saldo_contrato += $movirubro->saldo_rubro;
            }
        }
    }

    // =====================================================================
    // MÉTODOS DE GUARDADO (STORE / UPDATE)
    // =====================================================================

    /**
     * Guarda un nuevo pago en la base de datos.
     *
     * Flujo:
     *   1. Valida que contrato_id, num_pago y fecha_pago sean válidos.
     *   2. Verifica que haya al menos un detalle de factura.
     *   3. Crea el registro Pago con status "borrador".
     *   4. Guarda los detalles de facturas (Pagodeta) y crea/reutiliza Factura.
     *   5. Incrementa el consecutivo de pagos (cansecu_pagos) en el contrato.
     *   6. Cierra el modal y muestra mensaje de éxito.
     */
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
            foreach ($validator->errors()->getMessages() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }
            return;
        }

        // Verificar que haya al menos un detalle de factura
        $totalDetalles = collect($this->detalles)->sum('valorfac');
        if ($totalDetalles <= 0) {
            $this->addError('detalles', 'Debe agregar al menos un detalle de factura.');
            return;
        }

        // Crear el pago como borrador
        $pago = Pago::create([
            'num_pago' => $this->num_pago,
            'fecha_pago' => $this->fecha_pago,
            'total_pago' => $totalDetalles,
            'informe_pert' => $this->informe_pert,
            'contrato_id' => $this->contrato_id,
            'user_id' => auth()->id(),
            'status' => 'borrador',
        ]);

        // Guardar detalles de facturas (crea Factura + Pagodeta por cada detalle)
        $this->guardarDetalleFacturas($pago);

        // Incrementar consecutivo de pagos en el contrato
        $contrato = Contrato::findOrFail($this->contrato_id);
        $contrato->update([
            'cansecu_pagos' => $this->num_pago,
        ]);

        session()->flash('message', 'Pago guardado como borrador. Puede agregar más facturas o confirmar el pago.');
        $this->showFormModal = false;
        $this->editing = false;
        $this->resetInputFields();
    }

    /**
     * Abre el modal de edición con los datos de un pago existente.
     *
     * Restricción: Solo permite editar si es el último pago del contrato.
     *
     * Carga:
     *   - Datos del pago (número, fecha, total, informe).
     *   - Datos del contrato (número, proveedor, registros, rubros).
     *   - Detalles de facturas existentes (pagodetas).
     *   - Valores del contrato (total y saldo).
     *   - Valores viejos de detalles por movirubro (para validación de saldo).
     *
     * No permite editar pagos confirmados ni pagos que no sean el último del contrato.
     *
     * @param int $id ID del pago a editar
     */
    public function edit($id)
    {
        // Verificar que sea el último pago del contrato
        if (! $this->esUltimoPagoDelContrato($id)) {
            session()->flash('error', 'Solo puede editar el último pago del contrato. Existe un pago posterior.');
            return;
        }

        $pago = Pago::with(['contrato.proveedor', 'contrato.registros.tiporegistro', 'contrato.registros.movirubros.rubro', 'pagodetas'])->findOrFail($id);

        // Bloquear edición de pagos confirmados
        if ($pago->isConfirmado()) {
            session()->flash('error', 'No se puede editar un pago confirmado.');
            return;
        }

        // Cargar datos del pago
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

        // =================================================================
        // Transformar registros a formato simplificado para la vista
        // (incluye movirubros con rubros para los selects)
        // =================================================================
        $this->registros = $pago->contrato->registros->map(function ($registro) {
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

        // Cargar detalles de facturas existentes
        $this->detalles = $pago->pagodetas->map(fn ($d) => [
            'id' => $d->id,
            'numfac' => $d->numfac,
            'fechafac' => $d->fechafac?->format('Y-m-d'),
            'valorfac' => $d->valorfac,
            'basefac' => $d->basefac,
            'ivafac' => $d->ivafac,
            'dependencia_id' => $d->dependencia_id,
            'dependencia_nombre' => $d->dependencia->name ?? '',
            'uso_id' => $d->uso_id,
            'uso_nombre' => $d->uso->nombre_uso ?? '',
            'movirubro_id' => $d->movirubro_id,
            'movirubro_info' => $d->movirubro->rubro->nombre_rubro ?? '',
            'saldo_rubro' => $d->movirubro->saldo_rubro ?? 0,
        ])->toArray();

        // =================================================================
        // Cargar valores viejos de detalles por movirubro
        // Se usa para calcular el saldo disponible al agregar nuevos detalles.
        //
        // Ejemplo: si el pago tiene 2 detalles para movirubro 5
        // con valores 300000 y 200000:
        //   old_detalles_por_movirubro[5] = 500000
        //
        // Al agregar un nuevo detalle para movirubro 5:
        //   disponible = DB_saldo + 500000 - committed_en_array
        // =================================================================
        $this->old_detalles_por_movirubro = [];
        foreach ($this->detalles as $d) {
            $mid = $d['movirubro_id'];
            $this->old_detalles_por_movirubro[$mid] = ($this->old_detalles_por_movirubro[$mid] ?? 0) + $d['valorfac'];
        }

        // Calcular valores del contrato
        $this->calcularValoresContrato($pago->contrato);

        $this->editing = true;
        $this->showFormModal = true;
    }

    /**
     * Actualiza un pago existente en la base de datos.
     *
     * Restricción: Solo permite actualizar si es el último pago del contrato.
     *
     * Flujo:
     *   1. Valida los campos del formulario.
     *   2. Verifica que no esté confirmado y que sea el último pago del contrato.
     *   3. Verifica que haya al menos un detalle de factura.
     *   4. RESTAURA los saldos de movirubros de los detalles viejos.
     *   5. Elimina los detalles viejos, pagodetarubros y pagodetaregistros.
     *   6. Actualiza el registro Pago.
     *   7. Guarda los nuevos detalles, snapshots y afecta saldos.
     *   8. Cierra el modal y muestra mensaje de éxito.
     */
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
            foreach ($validator->errors()->getMessages() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }
            return;
        }

        $pago = Pago::findOrFail($this->pago_id);

        // Bloquear actualización de pagos confirmados
        if ($pago->isConfirmado()) {
            session()->flash('error', 'No se puede actualizar un pago confirmado.');
            return;
        }

        // Verificar que sea el último pago del contrato
        if (! $this->esUltimoPagoDelContrato($this->pago_id)) {
            session()->flash('error', 'Solo puede editar el último pago del contrato. Existe un pago posterior.');
            return;
        }

        // Verificar que haya al menos un detalle
        $totalDetalles = collect($this->detalles)->sum('valorfac');
        if ($totalDetalles <= 0) {
            $this->addError('detalles', 'Debe agregar al menos un detalle de factura.');
            return;
        }

        // =================================================================
        // PASO 1: RESTAURAR saldos de movirubros de los detalles viejos
        // =================================================================
        foreach ($pago->pagodetas as $old) {
            \App\Models\Movirubro::where('id', $old->movirubro_id)
                ->increment('saldo_rubro', $old->valorfac);
        }

        // =================================================================
        // PASO 2: ELIMINAR registros viejos (detalles, rubros, registros)
        // =================================================================
        $pago->pagodetas()->delete();
        $pago->pagodetarubros()->delete();
        $pago->pagodetaregistros()->delete();

        // =================================================================
        // PASO 3: ACTUALIZAR el pago
        // =================================================================
        $pago->update([
            'num_pago' => $this->num_pago,
            'fecha_pago' => $this->fecha_pago,
            'total_pago' => $totalDetalles,
            'informe_pert' => $this->informe_pert,
            'contrato_id' => $this->contrato_id,
        ]);

        // =================================================================
        // PASO 4: GUARDAR nuevos detalles + snapshots + afectar saldos
        // =================================================================
        $this->guardarDetalleFacturas($pago);

        session()->flash('message', 'Pago actualizado exitosamente.');
        $this->showFormModal = false;
        $this->editing = false;
        $this->resetInputFields();
    }

    // =====================================================================
    // MÉTODOS DE CONFIRMACIÓN Y ELIMINACIÓN
    // =====================================================================

    /**
     * Confirma un pago, cambiando su estado de "borrador" a "confirmado".
     * Un pago confirmado ya no se puede editar ni eliminar.
     *
     * Restricción: Solo se puede confirmar el último pago del contrato.
     *
     * @param int $id ID del pago a confirmar
     */
    public function confirmarPago($id)
    {
        // Verificar que sea el último pago del contrato
        if (! $this->esUltimoPagoDelContrato($id)) {
            session()->flash('error', 'Solo puede confirmar el último pago del contrato. Existe un pago posterior.');
            return;
        }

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

    /**
     * Abre el modal de confirmación para eliminar un pago.
     *
     * @param int $id ID del pago a eliminar
     */
    public function confirmDelete($id)
    {
        $this->confirmDeleteId = $id;
        $this->showDeleteModal = true;
    }

    /**
     * Elimina un pago y todos sus registros relacionados.
     *
     * Restricción: Solo se puede eliminar el último pago del contrato.
     *
     * Flujo:
     *   1. Verifica que sea el último pago del contrato.
     *   2. RESTAURA los saldos de movirubros de los detalles.
     *   3. Elimina en orden:
     *      a. Detalles de facturas (pagodetas)
     *      b. Detalles de registros (pagodetaregistros)
     *      c. Detalles de rubros (pagodetarubros)
     *      d. El pago principal
     */
    public function delete()
    {
        $pago = Pago::findOrFail($this->confirmDeleteId);

        // Verificar que sea el último pago del contrato
        if (! $this->esUltimoPagoDelContrato($this->confirmDeleteId)) {
            session()->flash('error', 'Solo puede eliminar el último pago del contrato. Existe un pago posterior.');
            return;
        }

        // =================================================================
        // RESTAURAR saldos de movirubros antes de eliminar
        // =================================================================
        foreach ($pago->pagodetas as $pagodeta) {
            \App\Models\Movirubro::where('id', $pagodeta->movirubro_id)
                ->increment('saldo_rubro', $pagodeta->valorfac);
        }

        // Eliminar todos los registros relacionados
        $pago->pagodetas()->delete();
        $pago->pagodetaregistros()->delete();
        $pago->pagodetarubros()->delete();
        $pago->delete();

        session()->flash('message', 'Pago eliminado exitosamente.');
        $this->confirmDeleteId = null;
        $this->showDeleteModal = false;
    }

    // =====================================================================
    // MÉTODOS DE CAMPO INFORME
    // =====================================================================

    /**
     * Alterna el modo edición del campo "informe_pert".
     * Permite al usuario modificar el número de informe al que pertenece el pago.
     */
    public function toggleEditarInforme()
    {
        $this->editando_informe = ! $this->editando_informe;
    }

    // =====================================================================
    // MÉTODOS DE MODALES
    // =====================================================================

    /**
     * Cierra todos los modales abiertos y resetea el estado de edición.
     */
    public function closeModal()
    {
        $this->showFormModal = false;
        $this->showDeleteModal = false;
        $this->editing = false;
        $this->resetInputFields();
    }

    /**
     * Hook que se ejecuta cuando cambia $showFormModal.
     * Si se cierra el modal, resetea el estado de edición.
     *
     * @param bool $value Nuevo valor de showFormModal
     */
    public function updatedShowFormModal($value)
    {
        if (! $value) {
            $this->editing = false;
        }
    }

    /**
     * Hook que se ejecuta cuando cambia $showDeleteModal.
     * Si se cierra el modal, limpia el ID de confirmación.
     *
     * @param bool $value Nuevo valor de showDeleteModal
     */
    public function updatedShowDeleteModal($value)
    {
        if (! $value) {
            $this->confirmDeleteId = null;
        }
    }

    // =====================================================================
    // HOOKS DE LIMPIEZA DE ERRORES DE VALIDACIÓN
    // =====================================================================

    /**
     * Limpia el error de validación de "fecha_pago" cuando el usuario lo modifica.
     */
    public function updatedFechaPago()
    {
        $this->resetErrorBag('fecha_pago');
    }

    /**
     * Limpia el error de validación de "new_numfac" cuando el usuario lo modifica.
     */
    public function updatedNewNumfac()
    {
        $this->resetErrorBag('new_numfac');
    }

    /**
     * Limpia el error de validación de "new_fechafac" cuando el usuario lo modifica.
     */
    public function updatedNewFechafac()
    {
        $this->resetErrorBag('new_fechafac');
    }

    /**
     * Limpia el error de validación de "new_valorfac" cuando el usuario lo modifica.
     */
    public function updatedNewValorfac()
    {
        $this->resetErrorBag('new_valorfac');
    }

    /**
     * Limpia el error de validación de "new_basefac" cuando el usuario lo modifica.
     */
    public function updatedNewBasefac()
    {
        $this->resetErrorBag('new_basefac');
    }

    /**
     * Limpia el error de validación de "new_ivafac" cuando el usuario lo modifica.
     */
    public function updatedNewIvafac()
    {
        $this->resetErrorBag('new_ivafac');
    }

    /**
     * Limpia el error de validación de "new_dependencia_id" cuando el usuario lo modifica.
     */
    public function updatedNewDependenciaId()
    {
        $this->resetErrorBag('new_dependencia_id');
    }

    /**
     * Limpia el error de validación de "new_uso_id" cuando el usuario lo modifica.
     */
    public function updatedNewUsoId()
    {
        $this->resetErrorBag('new_uso_id');
    }

    // =====================================================================
    // MÉTODOS DE DETALLE DE FACTURAS
    // =====================================================================

    /**
     * Hook que se ejecuta cuando cambia el rubro seleccionado (new_movirubro_id).
     *
     * Realiza:
     *   1. Limpia el uso seleccionado (new_uso_id) porque cambió el rubro.
     *   2. Recarga los usos disponibles para el nuevo rubro.
     *   3. Limpia el error de validación del rubro.
     */
    public function updatedNewMovirubroId()
    {
        $this->new_uso_id = '';
        $this->cargarUsos();
        $this->resetErrorBag('new_movirubro_id');
    }

    /**
     * Carga los usos disponibles según el rubro seleccionado.
     *
     * Relación: Movirubro → Rubro → Usos
     * Si no hay rubro seleccionado o no existe, limpia la lista de usos.
     */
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

    /**
     * Agrega un nuevo detalle de factura al pago.
     *
     * Flujo:
     *   1. Valida todos los campos del modal (número, fecha, valor, dependencia, uso, rubro).
     *   2. Si hay errores, los agrega al bag de errores de Livewire.
     *   3. Valida que el valor de la factura no exceda el saldo disponible del rubro.
     *      - Saldo disponible = saldo_DB + detalles_viejos - detalles_actuales_en_array.
     *   4. Carga las relaciones (movirubro, dependencia, uso) para mostrar nombres.
     *   5. Agrega el detalle al array $detalles con IDs y nombres para la vista.
     *   6. Limpia los campos del modal.
     *   7. Recalcula el total del pago.
     */
    public function addDetalle()
    {
        $validator = \Validator::make([
            'new_numfac' => $this->new_numfac,
            'new_fechafac' => $this->new_fechafac,
            'new_valorfac' => $this->new_valorfac,
            'new_basefac' => $this->new_basefac,
            'new_ivafac' => $this->new_ivafac,
            'new_dependencia_id' => $this->new_dependencia_id,
            'new_uso_id' => $this->new_uso_id,
            'new_movirubro_id' => $this->new_movirubro_id,
        ], [
            'new_numfac' => 'required|string|max:255',
            'new_fechafac' => 'required|date',
            'new_valorfac' => 'required|numeric|min:0.01',
            'new_basefac' => 'required|numeric|min:0',
            'new_ivafac' => 'required|numeric|min:0',
            'new_dependencia_id' => 'required|exists:dependencias,id',
            'new_uso_id' => 'required|exists:usos,id',
            'new_movirubro_id' => 'required|exists:movirubros,id',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->getMessages() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }
            return;
        }

        // Cargar relaciones para mostrar nombres en la tabla
        $movirubro = \App\Models\Movirubro::with(['rubro'])->find($this->new_movirubro_id);
        $dependencia = Dependencia::find($this->new_dependencia_id);
        $uso = uso::find($this->new_uso_id);

        // =================================================================
        // VALIDACIÓN DE SALDO DISPONIBLE
        // =================================================================
        // Saldo disponible = saldo_DB + old_detalles - committed_en_array
        //
        // Para pago nuevo: old_detalles = 0, saldo_DB es el original
        // Para edición:    old_detalles = suma de viejos, saldo_DB ya los tiene deducidos
        // =================================================================
        $saldoDb = $movirubro->saldo_rubro ?? 0;
        $oldValue = $this->old_detalles_por_movirubro[$this->new_movirubro_id] ?? 0;
        $committed = collect($this->detalles)
            ->where('movirubro_id', $this->new_movirubro_id)
            ->sum('valorfac');
        $disponible = $saldoDb + $oldValue - $committed;

        if ($this->new_valorfac > $disponible) {
            $this->addError('new_valorfac', "El valor \${$this->new_valorfac} excede el saldo disponible del rubro (\${$disponible}).");
            return;
        }

        // Agregar detalle al array
        $this->detalles[] = [
            'numfac' => $this->new_numfac,
            'fechafac' => $this->new_fechafac,
            'valorfac' => $this->new_valorfac,
            'basefac' => $this->new_basefac,
            'ivafac' => $this->new_ivafac,
            'dependencia_id' => $this->new_dependencia_id,
            'dependencia_nombre' => $dependencia->name ?? '',
            'uso_id' => $this->new_uso_id,
            'uso_nombre' => $uso->nombre_uso ?? '',
            'movirubro_id' => $this->new_movirubro_id,
            'movirubro_info' => $movirubro->rubro->nombre_rubro ?? '',
            'saldo_rubro' => $movirubro->saldo_rubro ?? 0,
        ];

        // Limpiar campos del modal y recalcular total
        $this->reset(['new_numfac', 'new_fechafac', 'new_valorfac', 'new_basefac', 'new_ivafac', 'new_dependencia_id', 'new_uso_id', 'new_movirubro_id']);
        $this->recalcularTotal();
    }

    /**
     * Elimina un detalle de factura del array por su índice.
     * Recalcula el total después de eliminar.
     *
     * @param int $index Índice del detalle a eliminar en el array $detalles
     */
    public function removeDetalle($index)
    {
        unset($this->detalles[$index]);
        $this->detalles = array_values($this->detalles);
        $this->recalcularTotal();
    }

    /**
     * Recalcula el total del pago sumando los valores de todos los detalles.
     * Se ejecuta automáticamente al agregar o eliminar un detalle.
     */
    private function recalcularTotal(): void
    {
        $this->total_pago = collect($this->detalles)->sum('valorfac');
    }

    /**
     * Guarda los detalles de facturas en la base de datos.
     *
     * Por cada detalle:
     *   1. Genera un código de factura único: {numfac}_{proveedor_id}_{año}.
     *   2. Busca o crea la Factura (firstOrCreate) para evitar duplicados.
     *   3. Crea el registro Pagodeta con todos los datos del detalle.
     *   4. CREA el snapshot Pagodetarubro con saldo_anterior y nuevo saldo.
     *   5. DESCUENTA el valor de la factura del saldo_rubro en movirubros.
     *
     * Después de procesar todos los detalles:
     *   6. Crea los snapshots Pagodetaregistro para cada registro referenciado.
     *
     * @param Pago $pago Instancia del pago al que pertenecen los detalles
     */
    private function guardarDetalleFacturas(Pago $pago): void
    {
        foreach ($this->detalles as $detalle) {
            // Generar código de factura única
            $codigoFactura = $detalle['numfac'] . '_' . $this->contrato_data['proveedor_id'] . '_' . date('Y');

            // Buscar o crear factura (evita duplicados por numfac)
            $factura = Factura::firstOrCreate(
                ['numfac' => $codigoFactura],
                [
                    'fechafac' => $detalle['fechafac'],
                    'status' => true,
                    'contrato_id' => $this->contrato_id,
                    'pago_id' => $pago->id,
                ]
            );

            // Crear detalle del pago
            Pagodeta::create([
                'numfac' => $detalle['numfac'],
                'fechafac' => $detalle['fechafac'],
                'valorfac' => $detalle['valorfac'],
                'basefac' => $detalle['basefac'],
                'ivafac' => $detalle['ivafac'],
                'informe_pert' => $this->informe_pert,
                'contrato_id' => $this->contrato_id,
                'dependencia_id' => $detalle['dependencia_id'],
                'uso_id' => $detalle['uso_id'],
                'movirubro_id' => $detalle['movirubro_id'],
                'pago_id' => $pago->id,
            ]);

            // =================================================================
            // SNAPSHOT: Pagodetarubro
            // Guarda el estado del saldo antes y después de la deducción.
            // =================================================================
            $movirubro = \App\Models\Movirubro::findOrFail($detalle['movirubro_id']);
            $saldoAnterior = $movirubro->saldo_rubro;
            $nuevoSaldo = $saldoAnterior - $detalle['valorfac'];

            Pagodetarubro::create([
                'valor_rubro' => $detalle['valorfac'],
                'saldo_anterior' => $saldoAnterior,
                'saldo_rubro' => $nuevoSaldo,
                'rubro_id' => $movirubro->rubro_id,
                'movirubro_id' => $movirubro->id,
                'registro_id' => $movirubro->registro_id,
                'pago_id' => $pago->id,
            ]);

            // =================================================================
            // AFECTAR SALDO: Actualizar saldo_rubro en movirubros
            // =================================================================
            $movirubro->update(['saldo_rubro' => $nuevoSaldo]);
        }

        // =================================================================
        // SNAPSHOT: Pagodetaregistros
        // Guarda los datos de cada registro asociado a los movirubros usados.
        // =================================================================
        $this->guardarPagodetaregistros($pago);
    }

    /**
     * Crea snapshots de los registros asociados a los movirubros usados en el pago.
     *
     * Por cada registro único referenciado:
     *   1. Carga el registro con sus movirubros.
     *   2. Toma la dependencia_afectacion del primer movirubro.
     *   3. Crea el registro Pagodetaregistro con todos los datos del registro.
     *
     * @param Pago $pago Instancia del pago
     */
    private function guardarPagodetaregistros(Pago $pago): void
    {
        // Obtener IDs únicos de registros referenciados por los movirubros
        $registrosIds = collect($this->detalles)
            ->map(fn ($d) => \App\Models\Movirubro::find($d['movirubro_id'])->registro_id)
            ->unique();

        foreach ($registrosIds as $regId) {
            $registro = Registro::with('movirubros')->find($regId);
            $primerMovirubro = $registro->movirubros->first();

            Pagodetaregistro::create([
                'numero_reg' => $registro->numero_reg,
                'valor_reg' => $registro->valor_reg,
                'dependencia_afectacion' => $primerMovirubro?->dependencia_afectacion,
                'fecha_reg' => $registro->fecha_reg,
                'estado' => $registro->estado,
                'newplazoejecucion' => $registro->newplazoejecucion,
                'pago_id' => $pago->id,
                'tiporegistro_id' => $registro->tiporegistro_id,
                'registro_id' => $registro->id,
            ]);
        }
    }

    // =====================================================================
    // MÉTODOS DE MODAL DE DETALLE
    // =====================================================================

    /**
     * Abre el modal para agregar una nueva factura.
     * Limpia los campos del modal antes de mostrarlo.
     */
    public function abrirDetalleModal()
    {
        $this->reset(['new_numfac', 'new_fechafac', 'new_valorfac', 'new_basefac', 'new_ivafac', 'new_dependencia_id', 'new_uso_id', 'new_movirubro_id']);
        $this->showDetalleModal = true;
    }

    /**
     * Cierra el modal de agregar factura.
     */
    public function cerrarDetalleModal()
    {
        $this->showDetalleModal = false;
    }

    // =====================================================================
    // MÉTODO DE RESET GENERAL
    // =====================================================================

    /**
     * Resetea todos los campos del formulario a sus valores por defecto.
     * Se llama al crear, editar, guardar, actualizar o cerrar modales.
     *
     * Reset:
     *   - Todos las propiedades públicas (mediante $this->reset())
     *   - Campos de búsqueda de contrato
     *   - Datos del contrato seleccionado
     *   - Detalles de facturas
     *   - Estado de edición de informe
     *   - Valores viejos de detalles por movirubro (validación de saldo)
     *   - Estado de última edición
     */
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
        $this->old_detalles_por_movirubro = [];
        $this->es_ultimo_pago = false;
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

        {{-- Tabla de listado de pagos --}}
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
                                        @if ($pago->status !== 'confirmado' && $this->esUltimoPagoDelContrato($pago->id))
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
                                        @elseif ($pago->status !== 'confirmado' && !$this->esUltimoPagoDelContrato($pago->id))
                                            <span class="inline-flex items-center px-2 py-1 text-xs font-medium text-orange-600 bg-orange-50 rounded dark:bg-orange-900/20 dark:text-orange-400" title="No es el último pago del contrato, no se puede editar">
                                                <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m0 0v2m0-2h2m-2 0H10m4-6V9a4 4 0 00-8 0v2"/>
                                                </svg>
                                                No editable
                                            </span>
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

        {{-- Modal Formulario (Crear / Editar Pago) --}}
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

                    {{-- Sección: Selección de Contrato --}}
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

                    {{-- Sección: Valores destacados del contrato --}}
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

                    {{-- Sección: Datos del pago --}}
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

                    {{-- Sección: Registros del contrato --}}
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

                    {{-- Sección: Detalle de Facturas --}}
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

                            @if ($errors->has('detalles'))
                                <div class="mb-3 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700 dark:bg-red-900/30 dark:text-red-400">
                                    {{ $errors->first('detalles') }}
                                </div>
                            @endif

                            @if (count($detalles) > 0)
                                <div class="overflow-x-auto">
                                    <table class="w-full text-xs">
                                        <thead>
                                            <tr class="border-b border-gray-200 dark:border-gray-600">
                                                <th class="px-2 py-1 text-left">#</th>
                                                <th class="px-2 py-1 text-left">N° Factura</th>
                                                <th class="px-2 py-1 text-left">Fecha</th>
                                                <th class="px-2 py-1 text-right">Valor</th>
                                                <th class="px-2 py-1 text-right">Base</th>
                                                <th class="px-2 py-1 text-right">IVA</th>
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
                                                    <td class="px-2 py-2 text-right">${{ number_format($detalle['basefac'], 0, ',', '.') }}</td>
                                                    <td class="px-2 py-2 text-right">${{ number_format($detalle['ivafac'], 0, ',', '.') }}</td>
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
                                                <td class="px-2 py-2 text-right">${{ number_format(collect($detalles)->sum('basefac'), 0, ',', '.') }}</td>
                                                <td class="px-2 py-2 text-right">${{ number_format(collect($detalles)->sum('ivafac'), 0, ',', '.') }}</td>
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
                            <x-label for="new_basefac" value="Base Gravable *" />
                            <x-input id="new_basefac" type="number" step="0.01" wire:model="new_basefac" class="w-full" />
                            <x-input-error for="new_basefac" />
                        </div>
                        <div>
                            <x-label for="new_ivafac" value="IVA *" />
                            <x-input id="new_ivafac" type="number" step="0.01" wire:model="new_ivafac" class="w-full" />
                            <x-input-error for="new_ivafac" />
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
