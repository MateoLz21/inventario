<?php

namespace App\Livewire\Catalogs;

use App\Models\Empresa;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

class Empresas extends Component
{
    use WithFileUploads;

    public string $buscar = '';

    public bool $showModal = false;

    public ?int $editandoId = null;

    public string $nombre = '';

    public string $siglas = '';

    public string $razon_social = '';

    public string $ruc = '';

    public $logo = null;

    public ?string $logoActual = null;

    public ?string $mensaje = null;

    public ?string $error = null;

    public function abrirCrear(): void
    {
        $this->reset(['editandoId', 'nombre', 'siglas', 'razon_social', 'ruc', 'logo', 'logoActual', 'mensaje', 'error']);
        $this->resetValidation();
        $this->showModal = true;
    }

    public function abrirEditar(int $id): void
    {
        $empresa = Empresa::query()->findOrFail($id);

        $this->reset(['logo', 'mensaje', 'error']);
        $this->resetValidation();
        $this->editandoId = $empresa->id;
        $this->nombre = $empresa->nombre;
        $this->siglas = $empresa->siglas;
        $this->razon_social = $empresa->razon_social ?? '';
        $this->ruc = $empresa->ruc ?? '';
        $this->logoActual = $empresa->logo_path;
        $this->showModal = true;
    }

    public function cerrarModal(): void
    {
        $this->showModal = false;
        $this->resetValidation();
        $this->reset('logo');
    }

    public function guardar(): void
    {
        $this->nombre = trim($this->nombre);
        $this->siglas = strtoupper(trim($this->siglas));
        $this->razon_social = trim($this->razon_social);
        $this->ruc = trim($this->ruc);

        $this->validate([
            'nombre' => ['required', 'string', 'max:120', Rule::unique('empresas', 'nombre')->ignore($this->editandoId)],
            'siglas' => ['required', 'string', 'max:4', Rule::unique('empresas', 'siglas')->ignore($this->editandoId)],
            'razon_social' => ['nullable', 'string', 'max:160'],
            'ruc' => ['nullable', 'string', 'max:20'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ], [
            'nombre.required' => 'Escribe el nombre de la empresa.',
            'nombre.unique' => 'Ya existe una empresa con ese nombre.',
            'siglas.required' => 'Escribe las siglas (2 a 4 letras).',
            'siglas.unique' => 'Ya existe una empresa con esas siglas.',
            'logo.image' => 'El logo debe ser una imagen.',
            'logo.max' => 'El logo no debe superar los 2 MB.',
        ]);

        $datos = [
            'nombre' => $this->nombre,
            'siglas' => $this->siglas,
            'razon_social' => $this->razon_social ?: null,
            'ruc' => $this->ruc ?: null,
        ];

        if ($this->logo) {
            File::ensureDirectoryExists(public_path('logos'));
            $archivo = Str::slug($this->siglas).'-'.now()->format('YmdHis').'.'.$this->logo->getClientOriginalExtension();
            $origen = $this->logo->getRealPath();
            $destino = public_path('logos/'.$archivo);

            if (! $origen || ! File::copy($origen, $destino)) {
                $this->addError('logo', 'No se pudo guardar el logo. Verifica los permisos de public/logos.');

                return;
            }

            if (method_exists($this->logo, 'delete')) {
                $this->logo->delete();
            }

            $datos['logo_path'] = 'logos/'.$archivo;

            if ($this->logoActual && str_starts_with($this->logoActual, 'logos/')) {
                File::delete(public_path($this->logoActual));
            }
        }

        if ($this->editandoId) {
            Empresa::query()->findOrFail($this->editandoId)->update($datos);
            $this->mensaje = 'Empresa actualizada correctamente.';
        } else {
            Empresa::query()->create([...$datos, 'activo' => true]);
            $this->mensaje = 'Empresa creada correctamente.';
        }

        $this->showModal = false;
        $this->reset('logo');
    }

    public function alternarActivo(int $id): void
    {
        $empresa = Empresa::query()->findOrFail($id);
        $empresa->update(['activo' => ! $empresa->activo]);
        $this->mensaje = $empresa->activo ? 'Empresa activada.' : 'Empresa desactivada.';
    }

    public function eliminar(int $id): void
    {
        $empresa = Empresa::query()->withCount(['areas', 'empleados', 'ubicaciones', 'equipos'])->findOrFail($id);

        if ($empresa->areas_count > 0 || $empresa->empleados_count > 0 || $empresa->ubicaciones_count > 0 || $empresa->equipos_count > 0) {
            $this->error = 'No se puede eliminar: la empresa tiene áreas, ubicaciones, empleados o equipos asociados. Desactívala en su lugar.';

            return;
        }

        if ($empresa->logo_path && str_starts_with($empresa->logo_path, 'logos/')) {
            File::delete(public_path($empresa->logo_path));
        }

        $empresa->delete();
        $this->mensaje = 'Empresa eliminada.';
    }

    public function render()
    {
        $empresas = Empresa::query()
            ->withCount(['areas', 'empleados'])
            ->when($this->buscar !== '', function ($query) {
                $texto = '%'.trim($this->buscar).'%';
                $query->where(fn ($sub) => $sub
                    ->where('nombre', 'like', $texto)
                    ->orWhere('siglas', 'like', $texto)
                    ->orWhere('ruc', 'like', $texto));
            })
            ->orderBy('nombre')
            ->get();

        return view('livewire.catalogs.empresas', ['empresas' => $empresas])->layout('layouts.app', [
            'title' => 'Empresas',
            'subtitle' => 'Datos legales, siglas y logos de las tres empresas',
        ]);
    }
}
