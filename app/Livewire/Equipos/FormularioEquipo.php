<?php

namespace App\Livewire\Equipos;

use App\Models\Area;
use App\Models\Empleado;
use App\Models\Empresa;
use App\Models\Equipo;
use App\Models\TipoEquipo;
use App\Models\Ubicacion;
use App\Services\EmpresaActiva;
use App\Services\EquipoService;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class FormularioEquipo extends Component
{
    public ?int $equipoId = null;

    public bool $editando = false;

    public string $codigo = '';

    public string $empresaId = '';

    public string $tipoId = '';

    public string $marca = '';

    public string $modelo = '';

    public string $serie = '';

    public string $caracteristicas = '';

    public string $modalidad = 'oficina';

    public string $condicion = 'bueno';

    public string $descripcionDefecto = '';

    public string $areaId = '';

    public string $ubicacionId = '';

    public string $responsableId = '';

    public string $equipoPadreId = '';

    public bool $llevaMantenimiento = false;

    public string $frecuenciaMeses = '';

    public string $fechaAlta = '';

    public string $notas = '';

    public string $estado = '';

    public ?string $error = null;

    public function mount(?Equipo $equipo = null): void
    {
        if ($equipo && $equipo->exists) {
            $this->cargar($equipo);

            return;
        }

        $this->fechaAlta = now()->toDateString();
        $this->empresaId = (string) (
            app(EmpresaActiva::class)->id()
            ?? Empresa::query()->where('activo', true)->value('id')
            ?? ''
        );
    }

    public function updatedEmpresaId(): void
    {
        $this->reset(['areaId', 'ubicacionId', 'responsableId', 'equipoPadreId']);
    }

    public function updatedTipoId(): void
    {
        $this->equipoPadreId = '';

        $tipo = $this->tipoSeleccionado();

        if (! $tipo) {
            $this->llevaMantenimiento = false;
            $this->frecuenciaMeses = '';

            return;
        }

        if ($tipo->es_periferico) {
            $this->llevaMantenimiento = false;
            $this->frecuenciaMeses = '';

            return;
        }

        $this->llevaMantenimiento = $tipo->lleva_mantenimiento;

        if ($this->llevaMantenimiento) {
            $this->frecuenciaMeses = '';
            $this->sugerirFrecuencia();
        } else {
            $this->frecuenciaMeses = '';
        }
    }

    public function updatedModalidad(): void
    {
        if ($this->llevaMantenimiento) {
            $this->sugerirFrecuencia();
        }
    }

    public function updatedLlevaMantenimiento(): void
    {
        if ($this->llevaMantenimiento) {
            $this->sugerirFrecuencia();

            return;
        }

        $this->frecuenciaMeses = '';
    }

    public function updatedResponsableId(): void
    {
        if ($this->esPeriferico()) {
            return;
        }

        $empleado = $this->responsableId === '' ? null : Empleado::find($this->responsableId);

        if ($empleado) {
            $this->areaId = (string) $empleado->area_id;
        }
    }

    public function updatedEquipoPadreId(): void
    {
        $padre = $this->equipoPadreId === '' ? null : Equipo::with('tipo')->find($this->equipoPadreId);

        if (! $padre) {
            $this->responsableId = '';
            $this->areaId = '';
            $this->ubicacionId = '';

            return;
        }

        $this->responsableId = (string) ($padre->responsable_id ?? '');
        $this->areaId = (string) ($padre->area_id ?? '');
        $this->ubicacionId = (string) ($padre->ubicacion_id ?? '');
    }

    public function guardar(): void
    {
        $this->preparar();

        $this->validate([
            'empresaId' => ['required', 'integer', 'exists:empresas,id'],
            'tipoId' => ['required', 'integer', 'exists:tipos_equipo,id'],
            'marca' => ['nullable', 'string', 'max:80'],
            'modelo' => ['nullable', 'string', 'max:80'],
            'serie' => ['nullable', 'string', 'max:80'],
            'caracteristicas' => ['nullable', 'string', 'max:2000'],
            'modalidad' => ['required', 'in:oficina,remoto,almacen'],
            'condicion' => ['required', 'in:bueno,con_defecto,inservible'],
            'descripcionDefecto' => ['nullable', 'string', 'max:255', 'required_if:condicion,con_defecto,inservible'],
            'areaId' => [
                'nullable', 'integer',
                Rule::exists('areas', 'id')->where(fn ($query) => $query->where('empresa_id', (int) $this->empresaId)),
            ],
            'ubicacionId' => [
                'nullable', 'integer',
                Rule::exists('ubicaciones', 'id')->where(fn ($query) => $query
                    ->whereNull('empresa_id')
                    ->orWhere('empresa_id', (int) $this->empresaId)),
            ],
            'responsableId' => [
                'nullable', 'integer',
                Rule::exists('empleados', 'id')->where(fn ($query) => $query->where('empresa_id', (int) $this->empresaId)),
            ],
            'equipoPadreId' => ['nullable', 'integer', 'exists:equipos,id'],
            'llevaMantenimiento' => ['boolean'],
            'frecuenciaMeses' => ['nullable', 'integer', 'min:1', 'max:60', Rule::requiredIf($this->llevaMantenimiento)],
            'fechaAlta' => ['required', 'date_format:Y-m-d'],
            'notas' => ['nullable', 'string', 'max:2000'],
        ], [
            'empresaId.required' => 'Selecciona la empresa.',
            'tipoId.required' => 'Selecciona el tipo de equipo.',
            'modalidad.required' => 'Selecciona la modalidad.',
            'descripcionDefecto.required_if' => 'Describe el defecto del equipo.',
            'areaId.exists' => 'El área no pertenece a la empresa seleccionada.',
            'ubicacionId.exists' => 'La ubicación no corresponde a la empresa seleccionada.',
            'responsableId.exists' => 'El responsable debe pertenecer a la empresa seleccionada.',
            'frecuenciaMeses.required' => 'Indica cada cuántos meses se hará el mantenimiento.',
            'frecuenciaMeses.min' => 'La frecuencia mínima es 1 mes.',
            'frecuenciaMeses.max' => 'La frecuencia máxima es 60 meses.',
            'fechaAlta.required' => 'Indica la fecha de alta.',
            'fechaAlta.date_format' => 'La fecha de alta no tiene un formato válido.',
        ]);

        $datos = [
            'empresa_id' => (int) $this->empresaId,
            'tipo_id' => (int) $this->tipoId,
            'marca' => $this->marca ?: null,
            'modelo' => $this->modelo ?: null,
            'serie' => $this->serie ?: null,
            'caracteristicas' => $this->caracteristicas ?: null,
            'modalidad' => $this->modalidad,
            'condicion' => $this->condicion,
            'descripcion_defecto' => $this->condicion === 'bueno' ? null : ($this->descripcionDefecto ?: null),
            'area_id' => $this->areaId === '' ? null : (int) $this->areaId,
            'ubicacion_id' => $this->ubicacionId === '' ? null : (int) $this->ubicacionId,
            'responsable_id' => $this->responsableId === '' ? null : (int) $this->responsableId,
            'equipo_padre_id' => $this->equipoPadreId === '' ? null : (int) $this->equipoPadreId,
            'lleva_mantenimiento' => $this->llevaMantenimiento,
            'frecuencia_meses' => $this->llevaMantenimiento && $this->frecuenciaMeses !== ''
                ? (int) $this->frecuenciaMeses
                : null,
            'fecha_alta' => $this->fechaAlta,
            'notas' => $this->notas ?: null,
        ];

        try {
            $servicio = app(EquipoService::class);

            $equipo = $this->editando
                ? $servicio->actualizar(Equipo::findOrFail($this->equipoId), $datos)
                : $servicio->crear($datos);
        } catch (ValidationException $excepcion) {
            $this->setErrorBag($this->mapearErrores($excepcion->errors()));
            $this->error = collect($excepcion->errors())->flatten()->first()
                ?: 'Revisa los datos marcados para guardar el equipo.';

            return;
        }

        session()->flash('mensaje', $this->editando
            ? 'Equipo actualizado correctamente.'
            : 'Equipo registrado con el código '.$equipo->codigo.'.');

        $this->redirectRoute('equipos.show', $equipo, navigate: true);
    }

    public function render()
    {
        $tipo = $this->tipoSeleccionado();
        $empresaId = $this->empresaId === '' ? null : (int) $this->empresaId;
        $equipo = $this->equipoId ? Equipo::with(['empresa', 'tipo'])->find($this->equipoId) : null;

        return view('livewire.equipos.formulario-equipo', [
            'empresa' => $empresaId ? Empresa::find($empresaId) : null,
            'equipo' => $equipo,
            'tipoSeleccionado' => $tipo,
            'esPeriferico' => (bool) $tipo?->es_periferico,
            'empresas' => Empresa::query()->where('activo', true)->orderBy('nombre')->get(),
            'tipos' => TipoEquipo::query()->orderBy('nombre')->get(),
            'areas' => Area::query()
                ->when($empresaId, fn ($q) => $q->where('empresa_id', $empresaId))
                ->orderBy('nombre')
                ->get(),
            'ubicaciones' => Ubicacion::query()
                ->when($empresaId, fn ($q) => $q->where(fn ($sub) => $sub->whereNull('empresa_id')->orWhere('empresa_id', $empresaId)))
                ->orderBy('nombre')
                ->get(),
            'responsables' => Empleado::query()
                ->when($empresaId, fn ($q) => $q->where('empresa_id', $empresaId))
                ->where('activo', true)
                ->orderBy('nombres')
                ->get(),
            'padres' => Equipo::query()
                ->with('tipo')
                ->whereHas('tipo', fn ($q) => $q->whereIn('prefijo', ['PC', 'LAP']))
                ->when($empresaId, fn ($q) => $q->where('empresa_id', $empresaId))
                ->when($this->equipoId, fn ($q) => $q->whereKeyNot($this->equipoId))
                ->where('estado', '!=', 'descartado')
                ->orderBy('codigo')
                ->get(),
        ])->layout('layouts.app', [
            'title' => $this->editando ? 'Editar equipo' : 'Nuevo equipo',
            'subtitle' => $this->editando
                ? 'Actualiza los datos del equipo y su programación de mantenimiento'
                : 'Registra un equipo con código automático y responsable',
        ]);
    }

    private function mapearErrores(array $errores): array
    {
        $campos = [
            'empresa_id' => 'empresaId',
            'tipo_id' => 'tipoId',
            'equipo_padre_id' => 'equipoPadreId',
            'responsable_id' => 'responsableId',
            'area_id' => 'areaId',
            'ubicacion_id' => 'ubicacionId',
            'descripcion_defecto' => 'descripcionDefecto',
            'frecuencia_meses' => 'frecuenciaMeses',
            'fecha_alta' => 'fechaAlta',
        ];

        $mapeados = [];

        foreach ($errores as $campo => $mensajes) {
            $mapeados[$campos[$campo] ?? $campo] = $mensajes;
        }

        return $mapeados;
    }

    private function cargar(Equipo $equipo): void
    {
        $equipo->loadMissing(['empresa', 'tipo']);

        $this->equipoId = $equipo->id;
        $this->editando = true;
        $this->codigo = $equipo->codigo;
        $this->empresaId = (string) $equipo->empresa_id;
        $this->tipoId = (string) $equipo->tipo_id;
        $this->marca = $equipo->marca ?? '';
        $this->modelo = $equipo->modelo ?? '';
        $this->serie = $equipo->serie ?? '';
        $this->caracteristicas = $equipo->caracteristicas ?? '';
        $this->modalidad = $equipo->modalidad;
        $this->condicion = $equipo->condicion;
        $this->descripcionDefecto = $equipo->descripcion_defecto ?? '';
        $this->areaId = (string) ($equipo->area_id ?? '');
        $this->ubicacionId = (string) ($equipo->ubicacion_id ?? '');
        $this->responsableId = (string) ($equipo->responsable_id ?? '');
        $this->equipoPadreId = (string) ($equipo->equipo_padre_id ?? '');
        $this->llevaMantenimiento = $equipo->lleva_mantenimiento;
        $this->frecuenciaMeses = (string) ($equipo->frecuencia_meses ?? '');
        $this->fechaAlta = $equipo->fecha_alta?->toDateString() ?? now()->toDateString();
        $this->notas = $equipo->notas ?? '';
        $this->estado = $equipo->estado;
    }

    private function preparar(): void
    {
        $this->marca = trim($this->marca);
        $this->modelo = trim($this->modelo);
        $this->serie = trim($this->serie);
        $this->caracteristicas = trim($this->caracteristicas);
        $this->descripcionDefecto = trim($this->descripcionDefecto);
        $this->notas = trim($this->notas);
        $this->error = null;
    }

    private function tipoSeleccionado(): ?TipoEquipo
    {
        return $this->tipoId === '' ? null : TipoEquipo::find($this->tipoId);
    }

    private function esPeriferico(): bool
    {
        return (bool) $this->tipoSeleccionado()?->es_periferico;
    }

    private function sugerirFrecuencia(): void
    {
        $tipo = $this->tipoSeleccionado();

        if (! $tipo) {
            return;
        }

        $frecuencia = app(EquipoService::class)->frecuenciaSugerida($tipo, $this->modalidad);

        if ($frecuencia) {
            $this->frecuenciaMeses = (string) $frecuencia;
        }
    }
}
