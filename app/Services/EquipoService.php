<?php

namespace App\Services;

use App\Models\Area;
use App\Models\Empleado;
use App\Models\Empresa;
use App\Models\Equipo;
use App\Models\EquipoCodigo;
use App\Models\HistorialEquipo;
use App\Models\MantenimientoProgramado;
use App\Models\ReglaMantenimiento;
use App\Models\TipoEquipo;
use App\Models\Ubicacion;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EquipoService
{
    public function __construct(private readonly CodeGenerator $codigos) {}

    public function crear(array $datos): Equipo
    {
        return DB::transaction(function () use ($datos) {
            $datos = $this->normalizar($datos);
            $empresa = Empresa::findOrFail($datos['empresa_id']);
            $tipo = TipoEquipo::findOrFail($datos['tipo_id']);

            $this->asegurarSerieUnica($datos['serie'] ?? null);

            $codigo = $this->resolverCodigo($datos['codigo'] ?? null, $empresa, $tipo);

            $equipo = new Equipo($datos);
            $equipo->codigo = $codigo;
            $equipo->estado = $this->estadoInicial($equipo->responsable_id);
            $equipo->save();

            EquipoCodigo::create([
                'equipo_id' => $equipo->id,
                'codigo' => $codigo,
                'vigente_desde' => $equipo->fecha_alta,
                'motivo' => 'alta',
            ]);

            $detalle = sprintf('Equipo registrado con el código %s.', $codigo);

            if ($equipo->responsable) {
                $detalle .= ' Asignado a '.$equipo->responsable->nombres.'.';
            }

            $this->registrarHistorial($equipo, 'alta', $detalle);
            $this->programarMantenimientoInicial($equipo);

            return $equipo->fresh($this->relaciones());
        });
    }

    public function actualizar(Equipo $equipo, array $datos): Equipo
    {
        return DB::transaction(function () use ($equipo, $datos) {
            if ($equipo->estaDescartado()) {
                throw ValidationException::withMessages([
                    'equipo' => 'El equipo está dado de baja y no puede editarse.',
                ]);
            }

            $datos['empresa_id'] = $equipo->empresa_id;
            $datos['tipo_id'] = $equipo->tipo_id;
            unset($datos['codigo']);

            $datos = $this->normalizar($datos);
            $this->asegurarSerieUnica($datos['serie'] ?? null, $equipo->id);

            $responsableAnterior = $equipo->responsable_id;
            $nombreAnterior = $equipo->responsable?->nombres;

            $equipo->fill($datos);

            if (! in_array($equipo->estado, ['en_mantenimiento', 'descartado'], true)) {
                $equipo->estado = $this->estadoInicial($equipo->responsable_id);
            }

            $equipo->save();
            $equipo->unsetRelation('responsable');
            $equipo->unsetRelation('tipo');

            $this->registrarCambios($equipo);
            $this->registrarCambioResponsable($equipo, $responsableAnterior, $nombreAnterior);
            $this->propagarHerencia($equipo);

            if ($equipo->wasChanged(['fecha_alta', 'lleva_mantenimiento', 'frecuencia_meses', 'modalidad'])) {
                $this->sincronizarMantenimiento($equipo);
            }

            return $equipo->fresh($this->relaciones());
        });
    }

    public function darDeBaja(Equipo $equipo, string $motivo): void
    {
        DB::transaction(function () use ($equipo, $motivo) {
            if ($equipo->estaDescartado()) {
                return;
            }

            $tienePerifericos = $equipo->perifericos()
                ->where('estado', '!=', 'descartado')
                ->exists();

            if ($tienePerifericos) {
                throw ValidationException::withMessages([
                    'baja' => 'Reasigna o da de baja primero los periféricos vinculados a este equipo.',
                ]);
            }

            $equipo->update([
                'estado' => 'descartado',
                'fecha_baja' => now()->toDateString(),
                'motivo_baja' => $motivo,
            ]);

            $equipo->mantenimientosProgramados()
                ->where('estado', 'pendiente')
                ->update([
                    'estado' => 'omitido',
                    'motivo_cambio' => 'Equipo dado de baja.',
                ]);

            $this->registrarHistorial($equipo, 'baja', 'Equipo dado de baja. Motivo: '.$motivo);
        });
    }

    public function registrarHistorial(
        Equipo $equipo,
        string $evento,
        string $detalle,
        ?Model $referencia = null,
        ?CarbonInterface $fecha = null
    ): HistorialEquipo {
        return HistorialEquipo::create([
            'equipo_id' => $equipo->id,
            'evento' => $evento,
            'detalle' => $detalle,
            'referencia_tipo' => $referencia ? $referencia::class : null,
            'referencia_id' => $referencia?->getKey(),
            'fecha_evento' => $fecha ?? now(),
        ]);
    }

    public function frecuenciaSugerida(TipoEquipo $tipo, string $modalidad): ?int
    {
        if (! $tipo->lleva_mantenimiento || $tipo->es_periferico) {
            return null;
        }

        $regla = ReglaMantenimiento::query()
            ->where('tipo_id', $tipo->id)
            ->where('modalidad', $modalidad)
            ->first();

        if ($regla) {
            return $regla->frecuencia_meses;
        }

        return ReglaMantenimiento::query()
            ->where('tipo_id', $tipo->id)
            ->where('modalidad', 'oficina')
            ->first()
            ?->frecuencia_meses;
    }

    public function sincronizarMantenimiento(Equipo $equipo): void
    {
        if ($equipo->esPeriferico() || ! $equipo->lleva_mantenimiento || ! $equipo->frecuencia_meses) {
            $equipo->mantenimientosProgramados()
                ->where('estado', 'pendiente')
                ->update([
                    'estado' => 'omitido',
                    'motivo_cambio' => 'Equipo sin mantenimiento programado.',
                ]);

            return;
        }

        $sugerida = $equipo->fecha_alta->copy()->addMonths($equipo->frecuencia_meses);
        $pendientes = $equipo->mantenimientosProgramados()
            ->where('estado', 'pendiente')
            ->orderBy('fecha_programada')
            ->get();

        $pendiente = $pendientes->shift();

        if (! $pendiente) {
            $this->crearProgramado($equipo, $sugerida);

            return;
        }

        $pendiente->update([
            'fecha_sugerida' => $sugerida,
            'fecha_programada' => $sugerida,
            'fecha_proxima' => $sugerida->copy()->addMonths($equipo->frecuencia_meses),
            'frecuencia_meses' => $equipo->frecuencia_meses,
            'ajustada_manual' => false,
        ]);

        foreach ($pendientes as $sobrante) {
            $sobrante->update([
                'estado' => 'omitido',
                'motivo_cambio' => 'Programación reemplazada por un nuevo cálculo.',
            ]);
        }
    }

    private function normalizar(array $datos): array
    {
        $empresa = Empresa::findOrFail($datos['empresa_id']);
        $tipo = TipoEquipo::findOrFail($datos['tipo_id']);

        foreach (['area_id', 'ubicacion_id', 'responsable_id', 'equipo_padre_id', 'frecuencia_meses'] as $campo) {
            if (($datos[$campo] ?? null) === '') {
                $datos[$campo] = null;
            }
        }

        $datos['modalidad'] = $datos['modalidad'] ?? 'oficina';
        $datos['condicion'] = $datos['condicion'] ?? 'bueno';
        $datos['descripcion_defecto'] = filled($datos['descripcion_defecto'] ?? null)
            ? trim((string) $datos['descripcion_defecto'])
            : null;

        if (! in_array($datos['modalidad'], ['oficina', 'remoto', 'almacen'], true)) {
            throw ValidationException::withMessages([
                'modalidad' => 'La modalidad debe ser oficina, remoto o almacén.',
            ]);
        }

        if (! in_array($datos['condicion'], ['bueno', 'con_defecto', 'inservible'], true)) {
            throw ValidationException::withMessages([
                'condicion' => 'La condición no es válida.',
            ]);
        }

        $padre = null;

        if (! empty($datos['equipo_padre_id'])) {
            $padre = Equipo::with('tipo')->findOrFail($datos['equipo_padre_id']);

            if ($padre->empresa_id !== $empresa->id) {
                throw ValidationException::withMessages([
                    'equipo_padre_id' => 'El equipo padre debe pertenecer a la misma empresa.',
                ]);
            }

            if (! $padre->esPrincipal()) {
                throw ValidationException::withMessages([
                    'equipo_padre_id' => 'Solo una PC o laptop puede ser equipo padre de un periférico.',
                ]);
            }

            if ($padre->estaDescartado()) {
                throw ValidationException::withMessages([
                    'equipo_padre_id' => 'No se puede vincular un periférico a un equipo dado de baja.',
                ]);
            }

            $datos['responsable_id'] = $padre->responsable_id;
            $datos['area_id'] = $padre->area_id;
            $datos['ubicacion_id'] = $padre->ubicacion_id;
        }

        if ($tipo->es_periferico) {
            if ($datos['responsable_id'] && ! $padre) {
                throw ValidationException::withMessages([
                    'equipo_padre_id' => 'Un periférico asignado a una persona debe vincularse a su PC o laptop.',
                ]);
            }

            $datos['lleva_mantenimiento'] = false;
            $datos['frecuencia_meses'] = null;
        } else {
            if ($padre) {
                throw ValidationException::withMessages([
                    'equipo_padre_id' => 'Solo los periféricos pueden tener un equipo padre.',
                ]);
            }

            $datos['lleva_mantenimiento'] = (bool) ($datos['lleva_mantenimiento'] ?? false)
                && $tipo->lleva_mantenimiento;

            if ($datos['lleva_mantenimiento']) {
                $frecuencia = (int) ($datos['frecuencia_meses'] ?? 0);

                if ($frecuencia < 1) {
                    $frecuencia = $this->frecuenciaSugerida($tipo, $datos['modalidad'] ?? 'oficina') ?? 6;
                }

                $datos['frecuencia_meses'] = $frecuencia;
            } else {
                $datos['frecuencia_meses'] = null;
            }
        }

        $empleado = null;

        if (! empty($datos['responsable_id'])) {
            $empleado = Empleado::find($datos['responsable_id']);

            if (! $empleado || $empleado->empresa_id !== $empresa->id) {
                throw ValidationException::withMessages([
                    'responsable_id' => 'El responsable debe pertenecer a la empresa del equipo.',
                ]);
            }

            if (empty($datos['area_id'])) {
                $datos['area_id'] = $empleado->area_id;
            }
        }

        if (! empty($datos['area_id'])) {
            $area = Area::find($datos['area_id']);

            if (! $area || $area->empresa_id !== $empresa->id) {
                throw ValidationException::withMessages([
                    'area_id' => 'El área debe pertenecer a la empresa del equipo.',
                ]);
            }
        }

        if (! empty($datos['ubicacion_id'])) {
            $ubicacion = Ubicacion::find($datos['ubicacion_id']);

            if (! $ubicacion || ($ubicacion->empresa_id && $ubicacion->empresa_id !== $empresa->id)) {
                throw ValidationException::withMessages([
                    'ubicacion_id' => 'La ubicación no corresponde a la empresa del equipo.',
                ]);
            }
        }

        if (($datos['condicion'] ?? 'bueno') !== 'bueno' && empty($datos['descripcion_defecto'])) {
            throw ValidationException::withMessages([
                'descripcion_defecto' => 'Describe el defecto cuando la condición no es buena.',
            ]);
        }

        if (empty($datos['fecha_alta'])) {
            $datos['fecha_alta'] = now()->toDateString();
        }

        $datos['serie'] = filled($datos['serie'] ?? null) ? trim((string) $datos['serie']) : null;
        $datos['marca'] = filled($datos['marca'] ?? null) ? trim((string) $datos['marca']) : null;
        $datos['modelo'] = filled($datos['modelo'] ?? null) ? trim((string) $datos['modelo']) : null;

        return $datos;
    }

    private function asegurarSerieUnica(?string $serie, ?int $ignorarId = null): void
    {
        if ($serie === null || $serie === '') {
            return;
        }

        $existe = Equipo::query()
            ->whereRaw('LOWER(serie) = ?', [mb_strtolower($serie)])
            ->when($ignorarId, fn ($query) => $query->whereKeyNot($ignorarId))
            ->exists();

        if ($existe) {
            throw ValidationException::withMessages([
                'serie' => 'La serie '.$serie.' ya está registrada.',
            ]);
        }
    }

    private function resolverCodigo(?string $codigo, Empresa $empresa, TipoEquipo $tipo): string
    {
        $codigo = strtoupper(trim((string) $codigo));

        if ($codigo === '') {
            return $this->codigos->generar($empresa, $tipo);
        }

        $patron = sprintf(
            '/^%s-%s-(\d{4,6})$/',
            preg_quote(strtoupper($empresa->siglas), '/'),
            preg_quote(strtoupper($tipo->prefijo), '/')
        );

        if (! preg_match($patron, $codigo, $coincidencias) || (int) $coincidencias[1] < 1) {
            throw ValidationException::withMessages([
                'codigo' => 'El código no corresponde al formato de la empresa y el tipo seleccionados.',
            ]);
        }

        if (Equipo::where('codigo', $codigo)->exists()) {
            throw ValidationException::withMessages([
                'codigo' => 'El código '.$codigo.' ya está registrado.',
            ]);
        }

        $this->codigos->asegurar($empresa, $tipo, (int) $coincidencias[1]);

        return $codigo;
    }

    private function estadoInicial(?int $responsableId): string
    {
        return $responsableId ? 'asignado' : 'en_almacen';
    }

    private function programarMantenimientoInicial(Equipo $equipo): void
    {
        if ($equipo->esPeriferico() || ! $equipo->lleva_mantenimiento || ! $equipo->frecuencia_meses) {
            return;
        }

        $this->crearProgramado(
            $equipo,
            $equipo->fecha_alta->copy()->addMonths($equipo->frecuencia_meses)
        );
    }

    private function crearProgramado(Equipo $equipo, $fecha): MantenimientoProgramado
    {
        return MantenimientoProgramado::create([
            'equipo_id' => $equipo->id,
            'fecha_sugerida' => $fecha,
            'fecha_programada' => $fecha,
            'fecha_proxima' => $fecha->copy()->addMonths($equipo->frecuencia_meses),
            'frecuencia_meses' => $equipo->frecuencia_meses,
            'ajustada_manual' => false,
            'estado' => 'pendiente',
        ]);
    }

    private function propagarHerencia(Equipo $equipo): void
    {
        if (! $equipo->esPrincipal() || ! $equipo->wasChanged(['responsable_id', 'area_id', 'ubicacion_id'])) {
            return;
        }

        $perifericos = $equipo->perifericos()
            ->where('estado', '!=', 'descartado')
            ->get();

        foreach ($perifericos as $periferico) {
            $periferico->update([
                'responsable_id' => $equipo->responsable_id,
                'area_id' => $equipo->area_id,
                'ubicacion_id' => $equipo->ubicacion_id,
                'estado' => $this->estadoInicial($equipo->responsable_id),
            ]);

            if ($periferico->wasChanged(['responsable_id', 'area_id', 'ubicacion_id', 'estado'])) {
                $this->registrarHistorial(
                    $periferico,
                    'edicion',
                    'Se actualizaron responsable, área o ubicación por herencia del equipo '.$equipo->codigo.'.'
                );
            }
        }
    }

    private function registrarCambios(Equipo $equipo): void
    {
        $etiquetas = [
            'marca' => 'marca',
            'modelo' => 'modelo',
            'caracteristicas' => 'características',
            'serie' => 'serie',
            'modalidad' => 'modalidad',
            'condicion' => 'condición',
            'descripcion_defecto' => 'descripción del defecto',
            'area_id' => 'área',
            'ubicacion_id' => 'ubicación',
            'equipo_padre_id' => 'equipo padre',
            'lleva_mantenimiento' => 'mantenimiento',
            'frecuencia_meses' => 'frecuencia de mantenimiento',
            'fecha_alta' => 'fecha de alta',
            'notas' => 'notas',
        ];

        $cambios = [];

        foreach ($etiquetas as $campo => $etiqueta) {
            if ($equipo->wasChanged($campo)) {
                $cambios[] = $etiqueta;
            }
        }

        if ($equipo->wasChanged('estado')) {
            $cambios[] = 'estado';
        }

        if ($cambios === []) {
            return;
        }

        $this->registrarHistorial(
            $equipo,
            'edicion',
            'Se actualizó: '.implode(', ', $cambios).'.'
        );
    }

    private function registrarCambioResponsable(Equipo $equipo, ?int $anteriorId, ?string $anteriorNombre): void
    {
        if (! $equipo->wasChanged('responsable_id')) {
            return;
        }

        $nuevoNombre = $equipo->responsable?->nombres;

        if ($anteriorId && $nuevoNombre) {
            $this->registrarHistorial(
                $equipo,
                'entrega',
                'Reasignado de '.($anteriorNombre ?? 'anterior responsable').' a '.$nuevoNombre.'.'
            );

            return;
        }

        if ($anteriorId && ! $nuevoNombre) {
            $this->registrarHistorial(
                $equipo,
                'devolucion',
                'Devuelto por '.($anteriorNombre ?? 'el responsable anterior').'.'
            );

            return;
        }

        if ($nuevoNombre) {
            $this->registrarHistorial($equipo, 'entrega', 'Asignado a '.$nuevoNombre.'.');
        }
    }

    private function relaciones(): array
    {
        return ['empresa', 'tipo', 'area', 'ubicacion', 'responsable', 'equipoPadre.tipo'];
    }
}
