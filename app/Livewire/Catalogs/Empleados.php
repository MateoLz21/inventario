<?php

namespace App\Livewire\Catalogs;

use App\Models\Area;
use App\Models\Empleado;
use App\Models\Empresa;
use App\Services\EmpresaActiva;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;

class Empleados extends Component
{
    public string $buscar = '';

    public string $empresaFiltro = '';

    public string $areaFiltro = '';

    public bool $showModal = false;

    public ?int $editandoId = null;

    public string $empresaId = '';

    public string $areaId = '';

    public string $nombres = '';

    public string $documento = '';

    public string $email = '';

    public string $telefono = '';

    public string $domicilio = '';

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
        $this->areaFiltro = '';
    }

    public function updatedEmpresaFiltro(): void
    {
        $this->areaFiltro = '';
        app(EmpresaActiva::class)->establecer($this->empresaFiltro === '' ? null : (int) $this->empresaFiltro);
        $this->dispatch('empresa-actualizada');
    }

    public function updatedEmpresaId(): void
    {
        $this->areaId = '';
    }

    public function abrirCrear(): void
    {
        $this->reset(['editandoId', 'areaId', 'nombres', 'documento', 'email', 'telefono', 'domicilio', 'mensaje', 'error']);
        $this->resetValidation();
        $this->empresaId = $this->empresaFiltro ?: (string) (Empresa::query()->value('id') ?? '');
        $this->showModal = true;
    }

    public function abrirEditar(int $id): void
    {
        $empleado = Empleado::query()->findOrFail($id);

        $this->reset(['mensaje', 'error']);
        $this->resetValidation();
        $this->editandoId = $empleado->id;
        $this->empresaId = (string) $empleado->empresa_id;
        $this->areaId = (string) $empleado->area_id;
        $this->nombres = $empleado->nombres;
        $this->documento = $empleado->documento ?? '';
        $this->email = $empleado->email ?? '';
        $this->telefono = $empleado->telefono ?? '';
        $this->domicilio = $empleado->domicilio ?? '';
        $this->showModal = true;
    }

    public function cerrarModal(): void
    {
        $this->showModal = false;
        $this->resetValidation();
    }

    public function guardar(): void
    {
        $this->nombres = trim($this->nombres);
        $this->documento = trim($this->documento);
        $this->email = trim($this->email);
        $this->telefono = trim($this->telefono);
        $this->domicilio = trim($this->domicilio);

        $this->validate([
            'empresaId' => ['required', 'integer', 'exists:empresas,id'],
            'areaId' => [
                'required', 'integer',
                Rule::exists('areas', 'id')->where(fn ($query) => $query->where('empresa_id', (int) $this->empresaId)),
            ],
            'nombres' => ['required', 'string', 'max:120'],
            'documento' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:160'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'domicilio' => ['nullable', 'string', 'max:200'],
        ], [
            'empresaId.required' => 'Selecciona la empresa.',
            'empresaId.exists' => 'La empresa seleccionada no existe.',
            'areaId.required' => 'Selecciona el área.',
            'areaId.exists' => 'El área seleccionada no pertenece a la empresa.',
            'nombres.required' => 'Escribe los nombres del empleado.',
            'email.email' => 'El correo no es válido.',
        ]);

        $datos = [
            'empresa_id' => (int) $this->empresaId,
            'area_id' => (int) $this->areaId,
            'nombres' => $this->nombres,
            'documento' => $this->documento ?: null,
            'email' => $this->email ?: null,
            'telefono' => $this->telefono ?: null,
            'domicilio' => $this->domicilio ?: null,
        ];

        if ($this->editandoId) {
            Empleado::query()->findOrFail($this->editandoId)->update($datos);
            $this->mensaje = 'Empleado actualizado correctamente.';
        } else {
            Empleado::query()->create([...$datos, 'activo' => true]);
            $this->mensaje = 'Empleado registrado correctamente.';
        }

        $this->showModal = false;
    }

    public function alternarActivo(int $id): void
    {
        $empleado = Empleado::query()->findOrFail($id);
        $empleado->update(['activo' => ! $empleado->activo]);
        $this->mensaje = $empleado->activo ? 'Empleado activado.' : 'Empleado desactivado.';
    }

    public function eliminar(int $id): void
    {
        $empleado = Empleado::query()->withCount('equipos')->findOrFail($id);

        if ($empleado->equipos_count > 0) {
            $this->error = 'No se puede eliminar: el empleado tiene equipos asignados. Desactívalo o reasigna los equipos.';

            return;
        }

        $empleado->delete();
        $this->mensaje = 'Empleado eliminado.';
    }

    public function render()
    {
        $empleados = Empleado::query()
            ->with(['empresa', 'area'])
            ->when($this->empresaFiltro !== '', fn ($query) => $query->where('empresa_id', (int) $this->empresaFiltro))
            ->when($this->areaFiltro !== '', fn ($query) => $query->where('area_id', (int) $this->areaFiltro))
            ->when($this->buscar !== '', function ($query) {
                $texto = '%'.trim($this->buscar).'%';
                $query->where(fn ($sub) => $sub
                    ->where('nombres', 'like', $texto)
                    ->orWhere('documento', 'like', $texto)
                    ->orWhere('email', 'like', $texto));
            })
            ->orderBy('nombres')
            ->get();

        $areasFiltro = Area::query()
            ->when($this->empresaFiltro !== '', fn ($query) => $query->where('empresa_id', (int) $this->empresaFiltro))
            ->orderBy('nombre')
            ->get();

        $areasFormulario = Area::query()
            ->when($this->empresaId !== '', fn ($query) => $query->where('empresa_id', (int) $this->empresaId))
            ->orderBy('nombre')
            ->get();

        return view('livewire.catalogs.empleados', [
            'empleados' => $empleados,
            'empresas' => Empresa::query()->where('activo', true)->orderBy('nombre')->get(),
            'areasFiltro' => $areasFiltro,
            'areasFormulario' => $areasFormulario,
        ])->layout('layouts.app', [
            'title' => 'Empleados',
            'subtitle' => 'Responsables a los que se asignan los equipos',
        ]);
    }
}
