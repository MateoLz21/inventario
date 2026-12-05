<?php

namespace App\Livewire\Catalogs;

use App\Models\Empresa;
use App\Models\Ubicacion;
use App\Services\EmpresaActiva;
use Livewire\Attributes\On;
use Livewire\Component;

class Ubicaciones extends Component
{
    public string $buscar = '';

    public string $empresaFiltro = '';

    public bool $showModal = false;

    public ?int $editandoId = null;

    public string $empresaId = '';

    public string $nombre = '';

    public string $tipo = 'oficina';

    public string $direccion = '';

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
        $this->reset(['editandoId', 'nombre', 'direccion', 'mensaje', 'error']);
        $this->tipo = 'oficina';
        $this->empresaId = $this->empresaFiltro;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function abrirEditar(int $id): void
    {
        $ubicacion = Ubicacion::query()->findOrFail($id);

        $this->reset(['mensaje', 'error']);
        $this->resetValidation();
        $this->editandoId = $ubicacion->id;
        $this->empresaId = (string) ($ubicacion->empresa_id ?? '');
        $this->nombre = $ubicacion->nombre;
        $this->tipo = $ubicacion->tipo;
        $this->direccion = $ubicacion->direccion ?? '';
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
        $this->direccion = trim($this->direccion);

        $this->validate([
            'empresaId' => ['nullable', 'integer', 'exists:empresas,id'],
            'nombre' => ['required', 'string', 'max:120'],
            'tipo' => ['required', 'in:oficina,almacen,remoto,datacenter,otro'],
            'direccion' => ['nullable', 'string', 'max:200'],
        ], [
            'empresaId.exists' => 'La empresa seleccionada no existe.',
            'nombre.required' => 'Escribe el nombre de la ubicación.',
            'tipo.required' => 'Selecciona el tipo de ubicación.',
        ]);

        $duplicado = Ubicacion::query()
            ->where('nombre', $this->nombre)
            ->when(
                $this->empresaId === '',
                fn ($query) => $query->whereNull('empresa_id'),
                fn ($query) => $query->where('empresa_id', (int) $this->empresaId)
            )
            ->when($this->editandoId, fn ($query) => $query->whereKeyNot($this->editandoId))
            ->exists();

        if ($duplicado) {
            $this->addError('nombre', 'Ya existe una ubicación con ese nombre en el mismo ámbito.');

            return;
        }

        $datos = [
            'empresa_id' => $this->empresaId === '' ? null : (int) $this->empresaId,
            'nombre' => $this->nombre,
            'tipo' => $this->tipo,
            'direccion' => $this->direccion ?: null,
        ];

        if ($this->editandoId) {
            Ubicacion::query()->findOrFail($this->editandoId)->update($datos);
            $this->mensaje = 'Ubicación actualizada correctamente.';
        } else {
            Ubicacion::query()->create([...$datos, 'activo' => true]);
            $this->mensaje = 'Ubicación creada correctamente.';
        }

        $this->showModal = false;
    }

    public function alternarActivo(int $id): void
    {
        $ubicacion = Ubicacion::query()->findOrFail($id);
        $ubicacion->update(['activo' => ! $ubicacion->activo]);
        $this->mensaje = $ubicacion->activo ? 'Ubicación activada.' : 'Ubicación desactivada.';
    }

    public function eliminar(int $id): void
    {
        $ubicacion = Ubicacion::query()->withCount('equipos')->findOrFail($id);

        if ($ubicacion->equipos_count > 0) {
            $this->error = 'No se puede eliminar: la ubicación tiene equipos asociados. Desactívala en su lugar.';

            return;
        }

        $ubicacion->delete();
        $this->mensaje = 'Ubicación eliminada.';
    }

    public function render()
    {
        $ubicaciones = Ubicacion::query()
            ->with('empresa')
            ->when($this->empresaFiltro !== '', fn ($query) => $query->where(function ($sub) {
                $sub->whereNull('empresa_id')->orWhere('empresa_id', (int) $this->empresaFiltro);
            }))
            ->when($this->buscar !== '', function ($query) {
                $texto = '%'.trim($this->buscar).'%';
                $query->where(fn ($sub) => $sub->where('nombre', 'like', $texto)->orWhere('direccion', 'like', $texto));
            })
            ->orderBy('nombre')
            ->get();

        return view('livewire.catalogs.ubicaciones', [
            'ubicaciones' => $ubicaciones,
            'empresas' => Empresa::query()->where('activo', true)->orderBy('nombre')->get(),
            'tipos' => [
                'oficina' => 'Oficina',
                'almacen' => 'Almacén',
                'remoto' => 'Remoto',
                'datacenter' => 'Datacenter',
                'otro' => 'Otro',
            ],
        ])->layout('layouts.app', [
            'title' => 'Ubicaciones',
            'subtitle' => 'Oficinas, almacenes y ubicaciones compartidas entre empresas',
        ]);
    }
}
