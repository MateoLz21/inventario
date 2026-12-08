<?php

namespace App\Services;

use App\Models\Area;
use App\Models\Asignacion;
use App\Models\Empleado;
use App\Models\Empresa;
use App\Models\Equipo;
use App\Models\EquipoCodigo;
use App\Models\Movimiento;
use App\Models\MovimientoDetalle;
use App\Models\Ubicacion;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MovimientoService
{
    public const CONDICIONES = [
        'bueno' => 'Bueno',
        'con_defecto' => 'Con defecto',
        'inservible' => 'Inservible',
    ];

    public function __construct(
        private readonly CodeGenerator $codigos,
        private readonly EquipoService $equipos,
    ) {}

    public function entregar(array $datos): Movimiento
    {
        return DB::transaction(function () use ($datos) {
            $fecha = $this->fecha($datos['fecha'] ?? null);
            $empleado = $this->empleado($datos['empleado_id'] ?? null);
            $equipos = $this->equiposSeleccionados($datos['equipo_ids'] ?? [], 'equipo_ids');

            foreach ($equipos as $equipo) {
                if ($equipo->empresa_id !== $empleado->empresa_id) {
                    throw ValidationException::withMessages([
                        'equipo_ids' => 'El equipo '.$equipo->codigo.' pertenece a otra empresa.',
                    ]);
                }

                if ($equipo->estaDescartado()) {
                    throw ValidationException::withMessages([
                        'equipo_ids' => 'El equipo '.$equipo->codigo.' está dado de baja y no puede entregarse.',
                    ]);
                }

                if ($equipo->asignacionAbierta || $equipo->estado === 'asignado') {
                    $responsable = $equipo->asignacionAbierta?->empleado?->nombres
                        ?? $equipo->responsable?->nombres
                        ?? 'otro responsable';

                    throw ValidationException::withMessages([
                        'equipo_ids' => 'El equipo '.$equipo->codigo.' ya está asignado a '.$responsable.'.',
                    ]);
                }

                if ($equipo->estado === 'en_mantenimiento') {
                    throw ValidationException::withMessages([
                        'equipo_ids' => 'El equipo '.$equipo->codigo.' está en mantenimiento y no puede entregarse.',
                    ]);
                }
            }

            $areaId = $this->areaId($datos['area_id'] ?? null, $empleado, $empleado->empresa_id);
            $ubicacionId = $this->ubicacionId($datos['ubicacion_id'] ?? null, $empleado->empresa_id);

            $movimiento = new Movimiento([
                'folio' => $this->folio('entrega', $empleado->empresa, $fecha),
                'tipo' => 'entrega',
                'fecha' => $fecha,
                'empresa_id' => $empleado->empresa_id,
                'empleado_id' => $empleado->id,
                'area_id' => $areaId,
                'ubicacion_id' => $ubicacionId,
                'observaciones' => $this->texto($datos['observaciones'] ?? null),
                'acta_firmada' => false,
            ]);
            $movimiento->save();

            foreach ($equipos as $equipo) {
                MovimientoDetalle::create([
                    'movimiento_id' => $movimiento->id,
                    'equipo_id' => $equipo->id,
                    'condicion' => $equipo->condicion,
                    'observacion' => $equipo->descripcion_defecto,
                ]);

                $equipo->update([
                    'responsable_id' => $empleado->id,
                    'area_id' => $areaId ?? $equipo->area_id,
                    'ubicacion_id' => $ubicacionId ?? $equipo->ubicacion_id,
                    'estado' => 'asignado',
                ]);

                Asignacion::create([
                    'equipo_id' => $equipo->id,
                    'empleado_id' => $empleado->id,
                    'movimiento_entrega_id' => $movimiento->id,
                    'fecha_entrega' => $fecha,
                ]);

                $this->equipos->registrarHistorial(
                    $equipo,
                    'entrega',
                    'Entregado a '.$empleado->nombres.' con el acta '.$movimiento->folio.'.',
                    $movimiento,
                    Carbon::parse($fecha)
                );
            }

            return $this->cargar($movimiento);
        });
    }

    public function devolver(array $datos): Movimiento
    {
        return DB::transaction(function () use ($datos) {
            $fecha = $this->fecha($datos['fecha'] ?? null);
            $empleado = $this->empleado($datos['empleado_id'] ?? null);
            $equipos = $this->equiposSeleccionados($datos['equipo_ids'] ?? [], 'equipo_ids');
            $condiciones = is_array($datos['condiciones'] ?? null) ? $datos['condiciones'] : [];
            $notas = is_array($datos['notas'] ?? null) ? $datos['notas'] : [];

            $asignaciones = [];

            foreach ($equipos as $equipo) {
                $asignacion = $equipo->asignacionAbierta;

                if (! $asignacion || $asignacion->empleado_id !== $empleado->id) {
                    throw ValidationException::withMessages([
                        'equipo_ids' => 'El equipo '.$equipo->codigo.' no está entregado a '.$empleado->nombres.'.',
                    ]);
                }

                $condicion = $condiciones[$equipo->id] ?? $equipo->condicion;
                $this->validarCondicion($condicion, 'condiciones.'.$equipo->id);

                $asignaciones[$equipo->id] = [
                    'asignacion' => $asignacion,
                    'condicion' => $condicion,
                    'nota' => $this->texto($notas[$equipo->id] ?? null),
                ];
            }

            $areaId = $this->areaId($datos['area_id'] ?? null, $empleado, $empleado->empresa_id);
            $ubicacionId = $this->ubicacionId($datos['ubicacion_id'] ?? null, $empleado->empresa_id);

            $movimiento = new Movimiento([
                'folio' => $this->folio('devolucion', $empleado->empresa, $fecha),
                'tipo' => 'devolucion',
                'fecha' => $fecha,
                'empresa_id' => $empleado->empresa_id,
                'empleado_id' => $empleado->id,
                'area_id' => $areaId,
                'ubicacion_id' => $ubicacionId,
                'observaciones' => $this->texto($datos['observaciones'] ?? null),
                'acta_firmada' => false,
            ]);
            $movimiento->save();

            foreach ($equipos as $equipo) {
                $datosEquipo = $asignaciones[$equipo->id];
                $condicion = $datosEquipo['condicion'];
                $nota = $datosEquipo['nota'];

                $datosEquipo['asignacion']->update([
                    'movimiento_devolucion_id' => $movimiento->id,
                    'fecha_devolucion' => $fecha,
                    'acepta_defecto' => (bool) ($datos['acepta_defecto'] ?? false),
                    'nota_condicion' => $nota,
                ]);

                $equipo->update([
                    'responsable_id' => null,
                    'area_id' => $areaId,
                    'ubicacion_id' => $ubicacionId,
                    'estado' => 'en_almacen',
                    'condicion' => $condicion,
                    'descripcion_defecto' => $condicion === 'bueno'
                        ? null
                        : ($nota ?: $equipo->descripcion_defecto),
                ]);

                MovimientoDetalle::create([
                    'movimiento_id' => $movimiento->id,
                    'equipo_id' => $equipo->id,
                    'condicion' => $condicion,
                    'observacion' => $nota,
                ]);

                $this->equipos->registrarHistorial(
                    $equipo,
                    'devolucion',
                    'Devuelto por '.$empleado->nombres.'. Condición: '.self::CONDICIONES[$condicion].'. Acta '.$movimiento->folio.'.',
                    $movimiento,
                    Carbon::parse($fecha)
                );
            }

            return $this->cargar($movimiento);
        });
    }

    public function transferir(array $datos): Movimiento
    {
        return DB::transaction(function () use ($datos) {
            $fecha = $this->fecha($datos['fecha'] ?? null);
            $origen = Empresa::query()->find($datos['empresa_id'] ?? 0);
            $destino = Empresa::query()->find($datos['empresa_destino_id'] ?? 0);

            if (! $origen || ! $destino) {
                throw ValidationException::withMessages([
                    'empresa_destino_id' => 'Selecciona la empresa de origen y la empresa de destino.',
                ]);
            }

            if ($origen->id === $destino->id) {
                throw ValidationException::withMessages([
                    'empresa_destino_id' => 'La empresa de destino debe ser diferente a la de origen.',
                ]);
            }

            $equipos = $this->equiposSeleccionados($datos['equipo_ids'] ?? [], 'equipo_ids');

            if ((bool) ($datos['incluir_perifericos'] ?? false)) {
                $adicionales = collect();

                foreach ($equipos as $equipo) {
                    if (! $equipo->esPrincipal()) {
                        continue;
                    }

                    $adicionales = $adicionales->merge(
                        $equipo->perifericos()
                            ->where('empresa_id', $origen->id)
                            ->where('estado', '!=', 'descartado')
                            ->pluck('id')
                    );
                }

                $equipos = $this->equiposSeleccionados(
                    $equipos->pluck('id')->merge($adicionales)->unique()->all(),
                    'equipo_ids'
                );
            }

            foreach ($equipos as $equipo) {
                if ($equipo->empresa_id !== $origen->id) {
                    throw ValidationException::withMessages([
                        'equipo_ids' => 'El equipo '.$equipo->codigo.' no pertenece a la empresa de origen.',
                    ]);
                }

                if ($equipo->estaDescartado()) {
                    throw ValidationException::withMessages([
                        'equipo_ids' => 'El equipo '.$equipo->codigo.' está dado de baja y no puede transferirse.',
                    ]);
                }
            }

            $movimiento = new Movimiento([
                'folio' => $this->folio('transferencia', $origen, $fecha),
                'tipo' => 'transferencia',
                'fecha' => $fecha,
                'empresa_id' => $origen->id,
                'empresa_destino_id' => $destino->id,
                'observaciones' => $this->texto($datos['observaciones'] ?? null),
                'acta_firmada' => false,
            ]);
            $movimiento->save();

            $idsTransferidos = $equipos->pluck('id')->all();

            foreach ($equipos as $equipo) {
                $codigoAnterior = $equipo->codigo;
                $codigoNuevo = $this->codigos->generar($destino, $equipo->tipo);

                $asignacion = $equipo->asignacionAbierta;

                if ($asignacion) {
                    $asignacion->update([
                        'movimiento_devolucion_id' => $movimiento->id,
                        'fecha_devolucion' => $fecha,
                        'nota_condicion' => 'Cerrada por transferencia a '.$destino->nombre.'.',
                    ]);
                }

                $codigoVigente = $equipo->codigos()->whereNull('vigente_hasta')->first();

                if ($codigoVigente) {
                    $codigoVigente->update(['vigente_hasta' => $fecha]);
                }

                EquipoCodigo::create([
                    'equipo_id' => $equipo->id,
                    'codigo' => $codigoNuevo,
                    'vigente_desde' => $fecha,
                    'motivo' => 'transferencia',
                ]);

                $estado = $equipo->estado === 'asignado' ? 'en_almacen' : $equipo->estado;

                $equipo->update([
                    'codigo' => $codigoNuevo,
                    'empresa_id' => $destino->id,
                    'responsable_id' => null,
                    'area_id' => null,
                    'ubicacion_id' => null,
                    'estado' => $estado,
                ]);

                if ($equipo->esPrincipal()) {
                    $perifericosRestantes = $equipo->perifericos()
                        ->whereNotIn('id', $idsTransferidos)
                        ->get();

                    foreach ($perifericosRestantes as $periferico) {
                        $periferico->update(['equipo_padre_id' => null]);

                        $this->equipos->registrarHistorial(
                            $periferico,
                            'edicion',
                            'Se desvinculó del equipo '.$equipo->codigo.' por transferencia.',
                            $movimiento,
                            Carbon::parse($fecha)
                        );
                    }
                }

                if ($equipo->equipo_padre_id && ! in_array($equipo->equipo_padre_id, $idsTransferidos, true)) {
                    $equipo->update(['equipo_padre_id' => null]);
                }

                MovimientoDetalle::create([
                    'movimiento_id' => $movimiento->id,
                    'equipo_id' => $equipo->id,
                    'condicion' => $equipo->condicion,
                    'observacion' => $equipo->descripcion_defecto,
                    'codigo_anterior' => $codigoAnterior,
                    'codigo_nuevo' => $codigoNuevo,
                ]);

                $this->equipos->registrarHistorial(
                    $equipo,
                    'transferencia',
                    'Transferido de '.$origen->nombre.' a '.$destino->nombre.'. Código anterior: '.$codigoAnterior.'. Código nuevo: '.$codigoNuevo.'. Reimprimir etiqueta.',
                    $movimiento,
                    Carbon::parse($fecha)
                );
            }

            return $this->cargar($movimiento);
        });
    }

    public function firmar(Movimiento $movimiento, array $datos): Movimiento
    {
        $fechaFirma = $this->fecha($datos['fecha_firma'] ?? null);
        $archivo = $this->texto($datos['archivo_fisico'] ?? null);

        if (! $archivo) {
            throw ValidationException::withMessages([
                'archivo_fisico' => 'Indica dónde está guardada físicamente el acta firmada.',
            ]);
        }

        if (Carbon::parse($fechaFirma)->greaterThan(today())) {
            throw ValidationException::withMessages([
                'fecha_firma' => 'La fecha de firma no puede ser futura.',
            ]);
        }

        $movimiento->update([
            'acta_firmada' => true,
            'fecha_firma' => $fechaFirma,
            'archivo_fisico' => $archivo,
        ]);

        return $this->cargar($movimiento);
    }

    private function empleado(mixed $id): Empleado
    {
        $empleado = Empleado::query()->with('empresa')->find($id);

        if (! $empleado || ! $empleado->activo || ! $empleado->empresa) {
            throw ValidationException::withMessages([
                'empleado_id' => 'Selecciona un empleado activo con empresa asignada.',
            ]);
        }

        return $empleado;
    }

    private function equiposSeleccionados(mixed $ids, string $campo)
    {
        $ids = collect(is_array($ids) ? $ids : [])
            ->filter(fn ($id) => filled($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            throw ValidationException::withMessages([
                $campo => 'Selecciona al menos un equipo.',
            ]);
        }

        $equipos = Equipo::query()
            ->with(['tipo', 'empresa', 'responsable', 'asignacionAbierta.empleado'])
            ->whereIn('id', $ids)
            ->get()
            ->sortBy(fn (Equipo $equipo) => $ids->search($equipo->id))
            ->values();

        if ($equipos->count() !== $ids->count()) {
            throw ValidationException::withMessages([
                $campo => 'Uno de los equipos seleccionados ya no existe.',
            ]);
        }

        return $equipos;
    }

    private function areaId(mixed $id, Empleado $empleado, int $empresaId): ?int
    {
        if (blank($id)) {
            return $empleado->area_id;
        }

        $area = Area::query()->find($id);

        if (! $area || $area->empresa_id !== $empresaId) {
            throw ValidationException::withMessages([
                'area_id' => 'El área no corresponde a la empresa.',
            ]);
        }

        return $area->id;
    }

    private function ubicacionId(mixed $id, int $empresaId): ?int
    {
        if (blank($id)) {
            return null;
        }

        $ubicacion = Ubicacion::query()->find($id);

        if (! $ubicacion || ($ubicacion->empresa_id && $ubicacion->empresa_id !== $empresaId)) {
            throw ValidationException::withMessages([
                'ubicacion_id' => 'La ubicación no corresponde a la empresa.',
            ]);
        }

        return $ubicacion->id;
    }

    private function validarCondicion(mixed $condicion, string $campo): void
    {
        if (! is_string($condicion) || ! array_key_exists($condicion, self::CONDICIONES)) {
            throw ValidationException::withMessages([
                $campo => 'Selecciona una condición válida.',
            ]);
        }
    }

    private function folio(string $tipo, Empresa $empresa, string $fecha): string
    {
        $prefijos = [
            'entrega' => 'ENT',
            'devolucion' => 'DEV',
            'traslado' => 'TRA',
            'transferencia' => 'TRF',
        ];

        $prefijo = $prefijos[$tipo].'-'.strtoupper($empresa->siglas).'-'.substr($fecha, 0, 4).'-';

        $ultimo = DB::table('movimientos')
            ->where('folio', 'like', $prefijo.'%')
            ->lockForUpdate()
            ->orderByDesc('folio')
            ->value('folio');

        $numero = $ultimo ? ((int) substr($ultimo, strlen($prefijo))) + 1 : 1;

        return $prefijo.str_pad((string) $numero, 4, '0', STR_PAD_LEFT);
    }

    private function fecha(mixed $fecha): string
    {
        return Carbon::parse($fecha ?: today())->toDateString();
    }

    private function texto(mixed $texto): ?string
    {
        return filled($texto) ? trim((string) $texto) : null;
    }

    private function cargar(Movimiento $movimiento): Movimiento
    {
        return $movimiento->fresh([
            'empresa',
            'empresaDestino',
            'empleado',
            'area',
            'ubicacion',
            'detalles.equipo.tipo',
        ]);
    }
}
