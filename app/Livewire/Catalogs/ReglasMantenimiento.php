<?php

namespace App\Livewire\Catalogs;

use App\Models\ReglaMantenimiento;
use App\Models\TipoEquipo;
use Livewire\Component;

class ReglasMantenimiento extends Component
{
    public string $tipoFiltro = '';

    public bool $showModal = false;

    public ?int $editandoId = null;

    public string $tipoId = '';

    public string $modalidad = 'oficina';

    public string $frecuenciaMeses = '3';

    public ?string $mensaje = null;

    public ?string $error = null;

    public function abrirCrear(): void
    {
        $this->reset(['editandoId', 'mensaje', 'error']);
        $this->modalidad = 'oficina';
        $this->frecuenciaMeses = '3';
        $this->tipoId = $this->tipoFiltro ?: (string) (TipoEquipo::query()->where('lleva_mantenimiento', true)->value('id') ?? '');
        $this->resetValidation();
        $this->showModal = true;
    }

    public function abrirEditar(int $id): void
    {
        $regla = ReglaMantenimiento::query()->findOrFail($id);

        $this->reset(['mensaje', 'error']);
        $this->resetValidation();
        $this->editandoId = $regla->id;
        $this->tipoId = (string) $regla->tipo_id;
        $this->modalidad = $regla->modalidad;
        $this->frecuenciaMeses = (string) $regla->frecuencia_meses;
        $this->showModal = true;
    }

    public function cerrarModal(): void
    {
        $this->showModal = false;
        $this->resetValidation();
    }

    public function guardar(): void
    {
        $this->validate([
            'tipoId' => ['required', 'integer', 'exists:tipos_equipo,id'],
            'modalidad' => ['required', 'in:oficina,remoto,almacen'],
            'frecuenciaMeses' => ['required', 'integer', 'min:1', 'max:60'],
        ], [
            'tipoId.required' => 'Selecciona el tipo de equipo.',
            'tipoId.exists' => 'El tipo de equipo no existe.',
            'modalidad.required' => 'Selecciona la modalidad.',
            'frecuenciaMeses.required' => 'Indica la frecuencia en meses.',
            'frecuenciaMeses.min' => 'La frecuencia mínima es 1 mes.',
            'frecuenciaMeses.max' => 'La frecuencia máxima es 60 meses.',
        ]);

        $duplicada = ReglaMantenimiento::query()
            ->where('tipo_id', (int) $this->tipoId)
            ->where('modalidad', $this->modalidad)
            ->when($this->editandoId, fn ($query) => $query->whereKeyNot($this->editandoId))
            ->exists();

        if ($duplicada) {
            $this->addError('modalidad', 'Ese tipo ya tiene una regla para la modalidad seleccionada.');

            return;
        }

        $datos = [
            'tipo_id' => (int) $this->tipoId,
            'modalidad' => $this->modalidad,
            'frecuencia_meses' => (int) $this->frecuenciaMeses,
        ];

        if ($this->editandoId) {
            ReglaMantenimiento::query()->findOrFail($this->editandoId)->update($datos);
            $this->mensaje = 'Regla de mantenimiento actualizada.';
        } else {
            ReglaMantenimiento::query()->create($datos);
            $this->mensaje = 'Regla de mantenimiento creada.';
        }

        $this->showModal = false;
    }

    public function eliminar(int $id): void
    {
        ReglaMantenimiento::query()->findOrFail($id)->delete();
        $this->mensaje = 'Regla eliminada.';
    }

    public function render()
    {
        $reglas = ReglaMantenimiento::query()
            ->with('tipo')
            ->when($this->tipoFiltro !== '', fn ($query) => $query->where('tipo_id', (int) $this->tipoFiltro))
            ->orderBy('tipo_id')
            ->orderByRaw("CASE modalidad WHEN 'oficina' THEN 1 WHEN 'remoto' THEN 2 WHEN 'almacen' THEN 3 ELSE 4 END")
            ->get();

        return view('livewire.catalogs.reglas-mantenimiento', [
            'reglas' => $reglas,
            'tipos' => TipoEquipo::query()->where('lleva_mantenimiento', true)->orderBy('nombre')->get(),
            'modalidades' => [
                'oficina' => 'Oficina',
                'remoto' => 'Remoto',
                'almacen' => 'Almacén',
            ],
        ])->layout('layouts.app', [
            'title' => 'Reglas de mantenimiento',
            'subtitle' => 'Frecuencia por tipo de equipo y modalidad de trabajo',
        ]);
    }
}
