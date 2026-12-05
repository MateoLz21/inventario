<?php

namespace App\Livewire\Catalogs;

use App\Models\TareaCatalogo;
use Illuminate\Validation\Rule;
use Livewire\Component;

class TareasCatalogo extends Component
{
    public string $buscar = '';

    public bool $showModal = false;

    public ?int $editandoId = null;

    public string $nombre = '';

    public ?string $mensaje = null;

    public ?string $error = null;

    public function abrirCrear(): void
    {
        $this->reset(['editandoId', 'nombre', 'mensaje', 'error']);
        $this->resetValidation();
        $this->showModal = true;
    }

    public function abrirEditar(int $id): void
    {
        $tarea = TareaCatalogo::query()->findOrFail($id);

        $this->reset(['mensaje', 'error']);
        $this->resetValidation();
        $this->editandoId = $tarea->id;
        $this->nombre = $tarea->nombre;
        $this->showModal = true;
    }

    public function cerrarModal(): void
    {
        $this->showModal = false;
        $this->resetValidation();
    }

    public function guardar(): void
    {
        $this->nombre = trim($this->nombre);

        $this->validate([
            'nombre' => ['required', 'string', 'max:120', Rule::unique('tareas_catalogo', 'nombre')->ignore($this->editandoId)],
        ], [
            'nombre.required' => 'Escribe el nombre de la tarea.',
            'nombre.unique' => 'Ya existe una tarea con ese nombre.',
        ]);

        if ($this->editandoId) {
            TareaCatalogo::query()->findOrFail($this->editandoId)->update(['nombre' => $this->nombre]);
            $this->mensaje = 'Tarea actualizada correctamente.';
        } else {
            TareaCatalogo::query()->create(['nombre' => $this->nombre, 'activo' => true]);
            $this->mensaje = 'Tarea creada correctamente.';
        }

        $this->showModal = false;
    }

    public function alternarActivo(int $id): void
    {
        $tarea = TareaCatalogo::query()->findOrFail($id);
        $tarea->update(['activo' => ! $tarea->activo]);
        $this->mensaje = $tarea->activo ? 'Tarea activada.' : 'Tarea desactivada.';
    }

    public function eliminar(int $id): void
    {
        TareaCatalogo::query()->findOrFail($id)->delete();
        $this->mensaje = 'Tarea eliminada.';
    }

    public function render()
    {
        $tareas = TareaCatalogo::query()
            ->when($this->buscar !== '', fn ($query) => $query->where('nombre', 'like', '%'.trim($this->buscar).'%'))
            ->orderBy('nombre')
            ->get();

        return view('livewire.catalogs.tareas', ['tareas' => $tareas])->layout('layouts.app', [
            'title' => 'Tareas de mantenimiento',
            'subtitle' => 'Catálogo de tareas que se marcan al registrar un mantenimiento',
        ]);
    }
}
