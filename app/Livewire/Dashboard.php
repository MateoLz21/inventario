<?php

namespace App\Livewire;

use App\Models\Area;
use App\Models\Empleado;
use App\Models\Empresa;
use App\Models\TipoEquipo;
use App\Models\Ubicacion;
use App\Services\EmpresaActiva;
use Livewire\Attributes\On;
use Livewire\Component;

class Dashboard extends Component
{
    #[On('empresa-actualizada')]
    public function refrescar(): void
    {
        // La empresa activa vive en sesión; al cambiar, se vuelve a consultar.
    }

    public function render()
    {
        $empresaActiva = app(EmpresaActiva::class);
        $empresaId = $empresaActiva->id();

        $empresas = Empresa::query()->where('activo', true)->orderBy('nombre')->get();

        $areas = Area::query()->when($empresaId, fn ($q) => $q->where('empresa_id', $empresaId))->count();
        $ubicaciones = Ubicacion::query()
            ->when($empresaId, fn ($q) => $q->where(fn ($sub) => $sub->whereNull('empresa_id')->orWhere('empresa_id', $empresaId)))
            ->count();
        $empleados = Empleado::query()->when($empresaId, fn ($q) => $q->where('empresa_id', $empresaId))->count();

        $distribucion = $empresas->map(fn (Empresa $empresa) => [
            'empresa' => $empresa,
            'areas' => $empresa->areas()->count(),
            'empleados' => $empresa->empleados()->count(),
        ]);

        return view('livewire.dashboard', [
            'empresas' => $empresas,
            'totalEmpresas' => $empresas->count(),
            'totalTipos' => TipoEquipo::query()->count(),
            'totalAreas' => $areas,
            'totalUbicaciones' => $ubicaciones,
            'totalEmpleados' => $empleados,
            'distribucion' => $distribucion,
            'empresaNombre' => $empresaActiva->nombre(),
        ])->layout('layouts.app', [
            'title' => 'Resumen de hoy',
            'subtitle' => 'Vista general del inventario por empresa',
        ]);
    }
}
