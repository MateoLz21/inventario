<?php

namespace App\Livewire\Catalogs;

use App\Models\Area;
use App\Models\Empresa;
use App\Services\EmpresaActiva;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;

class Areas extends Component
{
    public string $buscar = '';

    public string $empresaFiltro = '';

    public bool $showModal = false;

    public ?int $editandoId = null;

    public string $empresaId = '';

    public string $nombre = '';

    public ?string $mensaje = null;

    public ?string $error = null;

    public function mount(): void
    {
        $this->empresaFiltro = (string) (app(EmpresaActiva::class)->id() ?? '');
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

    public function abrirCrear(): void
    {
        $this->reset(['editandoId', 'nombre', 'mensaje', 'error']);
        $this->resetValidation();
        $this->empresaId = $this->empresaFiltro ?: (string) (Empresa::query()->value('id') ?? '');
        $this->showModal = true;
    }

    public function abrirEditar(int $id): void
    {
        $area = Area::query()->findOrFail($id);

        $this->reset(['mensaje', 'error']);
        $this->resetValidation();
        $this->editandoId = $area->id;
        $this->empresaId = (string) $area->empresa_id;
        $this->nombre = $area->nombre;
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
            'empresaId' => ['required', 'integer', 'exists:empresas,id'],
            'nombre' => [
                'required', 'string', 'max:120',
                Rule::unique('areas', 'nombre')
                    ->where(fn ($query) => $query->where('empresa_id', (int) $this->empresaId))
                    ->ignore($this->editandoId),
            ],
        ], [
            'empresaId.required' => 'Selecciona la empresa.',
            'empresaId.exists' => 'La empresa seleccionada no existe.',
            'nombre.required' => 'Escribe el nombre del área.',
            'nombre.unique' => 'Esa área ya existe en la empresa seleccionada.',
        ]);

        if ($this->editandoId) {
            Area::query()->findOrFail($this->editandoId)->update([
                'empresa_id' => (int) $this->empresaId,
                'nombre' => $this->nombre,
            ]);
            $this->mensaje = 'Área actualizada correctamente.';
        } else {
            Area::query()->create([
                'empresa_id' => (int) $this->empresaId,
                'nombre' => $this->nombre,
                'activo' => true,
            ]);
            $this->mensaje = 'Área creada correctamente.';
        }

        $this->showModal = false;
    }

    public function alternarActivo(int $id): void
    {
        $area = Area::query()->findOrFail($id);
        $area->update(['activo' => ! $area->activo]);
        $this->mensaje = $area->activo ? 'Área activada.' : 'Área desactivada.';
    }

    public function eliminar(int $id): void
    {
        $area = Area::query()->withCount(['empleados', 'equipos'])->findOrFail($id);

        if ($area->empleados_count > 0 || $area->equipos_count > 0) {
            $this->error = 'No se puede eliminar: el área tiene empleados o equipos asociados. Desactívala en su lugar.';

            return;
        }

        $area->delete();
        $this->mensaje = 'Área eliminada.';
    }

    public function render()
    {
        $areas = Area::query()
            ->with('empresa')
            ->withCount('empleados')
            ->when($this->empresaFiltro !== '', fn ($query) => $query->where('empresa_id', (int) $this->empresaFiltro))
            ->when($this->buscar !== '', fn ($query) => $query->where('nombre', 'like', '%'.trim($this->buscar).'%'))
            ->orderBy('empresa_id')
            ->orderBy('nombre')
            ->get();

        return view('livewire.catalogs.areas', [
            'areas' => $areas,
            'empresas' => Empresa::query()->where('activo', true)->orderBy('nombre')->get(),
        ])->layout('layouts.app', [
            'title' => 'Áreas',
            'subtitle' => 'Organiza los equipos por área dentro de cada empresa',
        ]);
    }
}
