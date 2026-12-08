<?php

namespace App\Livewire\Entregas;

use App\Models\Area;
use App\Models\Asignacion;
use App\Models\Empleado;
use App\Models\Empresa;
use App\Models\Equipo;
use App\Models\Movimiento;
use App\Models\Ubicacion;
use App\Services\EmpresaActiva;
use App\Services\MovimientoService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;

class Index extends Component
{
    public string $tab = 'movimientos';

    public string $buscar = '';

    public string $tipoFiltro = '';

    public string $empresaFiltro = '';

    public string $firmaFiltro = '';

    public bool $showModal = false;

    public int $paso = 1;

    public string $tipo = 'entrega';

    public string $empresaId = '';

    public string $empleadoId = '';

    public string $areaId = '';

    public string $ubicacionId = '';

    public string $fecha = '';

    public string $observaciones = '';

    public array $equipoIds = [];

    public string $empresaDestinoId = '';

    public bool $incluirPerifericos = false;

    public array $condiciones = [];

    public array $notas = [];

    public bool $aceptaDefecto = false;

    public bool $showFirma = false;

    public ?int $firmandoId = null;

    public string $fechaFirma = '';

    public string $archivoFisico = '';

    public ?string $mensaje = null;

    public ?string $error = null;

    public function mount(): void
    {
        $this->empresaFiltro = (string) (app(EmpresaActiva::class)->id() ?? '');
        $this->fecha = today()->toDateString();
    }

    #[On('empresa-actualizada')]
    public function sincronizarEmpresa(): void
    {
        $this->empresaFiltro = (string) (app(EmpresaActiva::class)->id() ?? '');
    }

    public function updatedEmpresaFiltro(): void
    {
        app(EmpresaActiva::class)->establecer($this->empresaFiltro === '' ? null : (int) $this->empresaFiltro);
        $this->dispatch('empresa-actualizada');
    }

    public function updatedEmpresaId(): void
    {
        $this->reset(['empleadoId', 'areaId', 'ubicacionId', 'equipoIds', 'empresaDestinoId', 'condiciones', 'notas']);
    }

    public function updatedEmpleadoId(): void
    {
        $this->equipoIds = [];
        $this->condiciones = [];
        $this->notas = [];

        $empleado = Empleado::query()->find($this->empleadoId);

        if ($empleado) {
            $this->areaId = (string) ($empleado->area_id ?? '');
            $this->prepararCondiciones();
        }
    }

    public function abrirNueva(string $tipo): void
    {
        $this->reset([
            'empleadoId', 'areaId', 'ubicacionId', 'equipoIds', 'empresaDestinoId',
            'incluirPerifericos', 'condiciones', 'notas', 'aceptaDefecto', 'observaciones',
            'mensaje', 'error',
        ]);
        $this->resetValidation();

        $this->tipo = $tipo;
        $this->paso = 1;
        $this->fecha = today()->toDateString();
        $this->empresaId = $this->empresaFiltro ?: (string) (Empresa::query()->where('activo', true)->value('id') ?? '');
        $this->showModal = true;
    }

    public function iniciarDevolucionEmpleado(int $empleadoId): void
    {
        $empleado = Empleado::query()->findOrFail($empleadoId);

        $this->abrirNueva('devolucion');
        $this->empresaId = (string) $empleado->empresa_id;
        $this->empleadoId = (string) $empleado->id;
        $this->updatedEmpleadoId();
        $this->paso = 2;
    }

    public function cerrarModal(): void
    {
        $this->showModal = false;
        $this->resetValidation();
    }

    public function siguiente(): void
    {
        if ($this->paso === 1) {
            $this->validate($this->reglasBase(), $this->mensajesValidacion());

            if ($this->tipo === 'devolucion') {
                $this->prepararCondiciones();
            }

            $this->paso = 2;

            return;
        }

        $this->validate($this->reglasEquipos(), $this->mensajesValidacion());
        $this->paso = 3;
    }

    public function atras(): void
    {
        $this->paso = max(1, $this->paso - 1);
    }

    public function guardar(): void
    {
        if ($this->paso < 3) {
            $this->siguiente();

            return;
        }

        $this->validate(
            array_merge($this->reglasBase(), $this->reglasEquipos()),
            $this->mensajesValidacion()
        );

        $servicio = app(MovimientoService::class);

        $movimiento = match ($this->tipo) {
            'entrega' => $servicio->entregar([
                'empleado_id' => (int) $this->empleadoId,
                'equipo_ids' => $this->equipoIds,
                'area_id' => $this->areaId ?: null,
                'ubicacion_id' => $this->ubicacionId ?: null,
                'fecha' => $this->fecha,
                'observaciones' => $this->observaciones,
            ]),
            'devolucion' => $servicio->devolver([
                'empleado_id' => (int) $this->empleadoId,
                'equipo_ids' => $this->equipoIds,
                'condiciones' => $this->condiciones,
                'notas' => $this->notas,
                'acepta_defecto' => $this->aceptaDefecto,
                'area_id' => $this->areaId ?: null,
                'ubicacion_id' => $this->ubicacionId ?: null,
                'fecha' => $this->fecha,
                'observaciones' => $this->observaciones,
            ]),
            'transferencia' => $servicio->transferir([
                'empresa_id' => (int) $this->empresaId,
                'empresa_destino_id' => (int) $this->empresaDestinoId,
                'equipo_ids' => $this->equipoIds,
                'incluir_perifericos' => $this->incluirPerifericos,
                'fecha' => $this->fecha,
                'observaciones' => $this->observaciones,
            ]),
        };

        $this->showModal = false;
        $this->resetValidation();
        $this->tab = 'movimientos';
        $this->mensaje = $movimiento->etiquetaTipo().' registrada con el folio '.$movimiento->folio.'.';

        if ($this->tipo === 'transferencia') {
            $this->mensaje .= ' Imprime las nuevas etiquetas de los equipos transferidos.';
        }
    }

    public function abrirFirma(int $movimientoId): void
    {
        $movimiento = Movimiento::query()->findOrFail($movimientoId);

        $this->reset(['fechaFirma', 'archivoFisico', 'error']);
        $this->resetValidation();
        $this->firmandoId = $movimiento->id;
        $this->fechaFirma = today()->toDateString();
        $this->archivoFisico = $movimiento->archivo_fisico ?? '';
        $this->showFirma = true;
    }

    public function cerrarFirma(): void
    {
        $this->showFirma = false;
        $this->firmandoId = null;
        $this->resetValidation();
    }

    public function guardarFirma(): void
    {
        $this->validate([
            'fechaFirma' => ['required', 'date', 'before_or_equal:today'],
            'archivoFisico' => ['required', 'string', 'max:150'],
        ], [
            'fechaFirma.required' => 'Indica la fecha de firma del acta.',
            'fechaFirma.before_or_equal' => 'La fecha de firma no puede ser futura.',
            'archivoFisico.required' => 'Indica dónde está guardada físicamente el acta firmada.',
            'archivoFisico.max' => 'La ubicación física no debe superar 150 caracteres.',
        ]);

        $movimiento = Movimiento::query()->findOrFail($this->firmandoId);

        app(MovimientoService::class)->firmar($movimiento, [
            'fecha_firma' => $this->fechaFirma,
            'archivo_fisico' => $this->archivoFisico,
        ]);

        $this->showFirma = false;
        $this->firmandoId = null;
        $this->mensaje = 'Acta del movimiento '.$movimiento->folio.' registrada como firmada.';
    }

    public function render()
    {
        $empresaId = $this->empresaFiltro === '' ? null : (int) $this->empresaFiltro;

        $movimientos = Movimiento::query()
            ->with(['empresa', 'empresaDestino', 'empleado', 'detalles.equipo.tipo'])
            ->when($empresaId, fn ($query) => $query->where('empresa_id', $empresaId))
            ->when($this->tipoFiltro !== '', fn ($query) => $query->where('tipo', $this->tipoFiltro))
            ->when($this->firmaFiltro === 'pendientes', fn ($query) => $query->where('acta_firmada', false))
            ->when($this->firmaFiltro === 'firmadas', fn ($query) => $query->where('acta_firmada', true))
            ->when($this->buscar !== '', function ($query) {
                $texto = '%'.trim($this->buscar).'%';

                $query->where(fn ($sub) => $sub
                    ->where('folio', 'like', $texto)
                    ->orWhereHas('empleado', fn ($empleado) => $empleado->where('nombres', 'like', $texto))
                    ->orWhereHas('detalles.equipo', fn ($equipo) => $equipo->where('codigo', 'like', $texto)));
            })
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        $asignaciones = Asignacion::query()
            ->abiertas()
            ->with(['equipo.tipo', 'empleado.empresa', 'empleado.area', 'movimientoEntrega'])
            ->when($empresaId, fn ($query) => $query->whereHas('equipo', fn ($equipo) => $equipo->where('empresa_id', $empresaId)))
            ->when($this->buscar !== '', function ($query) {
                $texto = '%'.trim($this->buscar).'%';

                $query->where(fn ($sub) => $sub
                    ->whereHas('empleado', fn ($empleado) => $empleado->where('nombres', 'like', $texto))
                    ->orWhereHas('equipo', fn ($equipo) => $equipo->where('codigo', 'like', $texto)));
            })
            ->orderBy('fecha_entrega')
            ->get()
            ->groupBy('empleado_id');

        $abiertas = Asignacion::query()
            ->abiertas()
            ->when($empresaId, fn ($query) => $query->whereHas('equipo', fn ($equipo) => $equipo->where('empresa_id', $empresaId)));

        $sinFirmar = Movimiento::query()
            ->where('acta_firmada', false)
            ->when($empresaId, fn ($query) => $query->where('empresa_id', $empresaId));

        $empleadosFormulario = Empleado::query()
            ->with('area')
            ->where('empresa_id', (int) $this->empresaId)
            ->where('activo', true)
            ->when($this->tipo === 'devolucion', fn ($query) => $query->whereHas('asignacionesAbiertas'))
            ->orderBy('nombres')
            ->get();

        $asignacionesDevolucion = $this->tipo === 'devolucion' && $this->empleadoId !== ''
            ? Asignacion::query()
                ->abiertas()
                ->with(['equipo.tipo', 'movimientoEntrega'])
                ->where('empleado_id', (int) $this->empleadoId)
                ->orderBy('fecha_entrega')
                ->get()
            : collect();

        $equiposFormulario = match ($this->tipo) {
            'devolucion' => $asignacionesDevolucion->pluck('equipo')->filter()->values(),
            'transferencia' => Equipo::query()
                ->with(['tipo', 'responsable', 'asignacionAbierta.empleado'])
                ->where('empresa_id', (int) $this->empresaId)
                ->where('estado', '!=', 'descartado')
                ->orderBy('codigo')
                ->get(),
            default => Equipo::query()
                ->with(['tipo', 'area', 'ubicacion'])
                ->where('empresa_id', (int) $this->empresaId)
                ->where('estado', 'en_almacen')
                ->whereDoesntHave('asignacionAbierta')
                ->orderBy('codigo')
                ->get(),
        };

        return view('livewire.entregas.index', [
            'movimientos' => $movimientos,
            'asignaciones' => $asignaciones,
            'empresas' => Empresa::query()->where('activo', true)->orderBy('nombre')->get(),
            'empleadosFormulario' => $empleadosFormulario,
            'areasFormulario' => Area::query()
                ->where('empresa_id', (int) $this->empresaId)
                ->orderBy('nombre')
                ->get(),
            'ubicacionesFormulario' => Ubicacion::query()
                ->where(fn ($query) => $query->whereNull('empresa_id')->orWhere('empresa_id', (int) $this->empresaId))
                ->orderBy('nombre')
                ->get(),
            'equiposFormulario' => $equiposFormulario,
            'asignacionesDevolucion' => $asignacionesDevolucion,
            'totalAbiertas' => (clone $abiertas)->count(),
            'totalVencidas' => (clone $abiertas)->whereDate('fecha_entrega', '<', today()->subDays(30))->count(),
            'totalSinFirmar' => (clone $sinFirmar)->count(),
            'firmando' => $this->firmandoId ? Movimiento::query()->find($this->firmandoId) : null,
        ])->layout('layouts.app', [
            'title' => 'Entregas',
            'subtitle' => 'Entregas, devoluciones, transferencias y actas',
        ]);
    }

    private function prepararCondiciones(): void
    {
        if ($this->empleadoId === '') {
            return;
        }

        $asignaciones = Asignacion::query()
            ->abiertas()
            ->with('equipo')
            ->where('empleado_id', (int) $this->empleadoId)
            ->get();

        $this->condiciones = $asignaciones
            ->mapWithKeys(fn (Asignacion $asignacion) => [$asignacion->equipo_id => $asignacion->equipo?->condicion ?? 'bueno'])
            ->all();
        $this->notas = [];
    }

    private function reglasBase(): array
    {
        $reglas = [
            'empresaId' => ['required', 'integer', Rule::exists('empresas', 'id')->where('activo', true)],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ];

        if ($this->tipo === 'transferencia') {
            $reglas['empresaDestinoId'] = [
                'required', 'integer',
                Rule::exists('empresas', 'id')
                    ->where('activo', true)
                    ->where(fn ($query) => $query->where('id', '!=', (int) $this->empresaId)),
            ];
        } else {
            $reglas['empleadoId'] = [
                'required', 'integer',
                Rule::exists('empleados', 'id')
                    ->where('empresa_id', (int) $this->empresaId)
                    ->where('activo', true),
            ];
            $reglas['areaId'] = [
                'nullable', 'integer',
                Rule::exists('areas', 'id')->where('empresa_id', (int) $this->empresaId),
            ];
            $reglas['ubicacionId'] = [
                'nullable', 'integer',
                Rule::exists('ubicaciones', 'id')->where(fn ($query) => $query
                    ->whereNull('empresa_id')
                    ->orWhere('empresa_id', (int) $this->empresaId)),
            ];
        }

        return $reglas;
    }

    private function reglasEquipos(): array
    {
        $reglas = [
            'equipoIds' => ['required', 'array', 'min:1'],
            'equipoIds.*' => ['integer'],
        ];

        if ($this->tipo === 'devolucion') {
            $reglas['condiciones'] = ['required', 'array'];
            $reglas['condiciones.*'] = ['required', Rule::in(array_keys(MovimientoService::CONDICIONES))];
            $reglas['notas.*'] = ['nullable', 'string', 'max:500'];
        }

        return $reglas;
    }

    private function mensajesValidacion(): array
    {
        return [
            'empresaId.required' => 'Selecciona la empresa.',
            'empresaId.exists' => 'La empresa seleccionada no está activa.',
            'empresaDestinoId.required' => 'Selecciona la empresa de destino.',
            'empresaDestinoId.exists' => 'La empresa de destino no es válida.',
            'empleadoId.required' => 'Selecciona el empleado.',
            'empleadoId.exists' => 'El empleado no pertenece a la empresa activa.',
            'fecha.required' => 'Indica la fecha del movimiento.',
            'fecha.before_or_equal' => 'La fecha no puede ser futura.',
            'equipoIds.required' => 'Selecciona al menos un equipo.',
            'equipoIds.min' => 'Selecciona al menos un equipo.',
            'condiciones.*.required' => 'Selecciona la condición de cada equipo.',
        ];
    }
}
