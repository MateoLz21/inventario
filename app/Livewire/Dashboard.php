<?php

namespace App\Livewire;

use App\Models\Area;
use App\Models\Asignacion;
use App\Models\Empleado;
use App\Models\Empresa;
use App\Models\Equipo;
use App\Models\HistorialEquipo;
use App\Models\MantenimientoProgramado;
use App\Models\Movimiento;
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

        $equipos = Equipo::query()->when($empresaId, fn ($q) => $q->where('empresa_id', $empresaId));

        $totalEquipos = (clone $equipos)->count();
        $conteos = [
            'asignado' => (clone $equipos)->where('estado', 'asignado')->count(),
            'en_almacen' => (clone $equipos)->where('estado', 'en_almacen')->count(),
            'en_mantenimiento' => (clone $equipos)->where('estado', 'en_mantenimiento')->count(),
            'descartado' => (clone $equipos)->where('estado', 'descartado')->count(),
        ];

        $porcentajes = collect($conteos)
            ->map(fn ($cantidad) => $totalEquipos > 0 ? round($cantidad / $totalEquipos * 100) : 0)
            ->all();

        $mantenimientos = MantenimientoProgramado::query()
            ->where('estado', 'pendiente')
            ->when($empresaId, fn ($q) => $q->whereHas('equipo', fn ($sub) => $sub->where('empresa_id', $empresaId)));

        $vencidos = (clone $mantenimientos)->whereDate('fecha_programada', '<', today())->count();
        $porVencer = (clone $mantenimientos)
            ->whereDate('fecha_programada', '>=', today())
            ->whereDate('fecha_programada', '<=', today()->addDays(15))
            ->count();

        $distribucion = $empresas->map(fn (Empresa $empresa) => [
            'empresa' => $empresa,
            'areas' => $empresa->areas()->count(),
            'empleados' => $empresa->empleados()->count(),
            'equipos' => $empresa->equipos()->count(),
        ]);

        $maxEquipos = max(1, $distribucion->max('equipos'));

        $actividad = HistorialEquipo::query()
            ->with(['equipo.empresa'])
            ->when($empresaId, fn ($q) => $q->whereHas('equipo', fn ($sub) => $sub->where('empresa_id', $empresaId)))
            ->orderByDesc('fecha_evento')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $agenda = MantenimientoProgramado::query()
            ->with(['equipo.tipo', 'equipo.responsable'])
            ->where('estado', 'pendiente')
            ->when($empresaId, fn ($q) => $q->whereHas('equipo', fn ($sub) => $sub->where('empresa_id', $empresaId)))
            ->orderBy('fecha_programada')
            ->limit(5)
            ->get();

        $entregasAbiertas = Asignacion::query()
            ->abiertas()
            ->when($empresaId, fn ($q) => $q->whereHas('equipo', fn ($sub) => $sub->where('empresa_id', $empresaId)))
            ->count();

        $actasSinFirmar = Movimiento::query()
            ->where('acta_firmada', false)
            ->when($empresaId, fn ($q) => $q->where('empresa_id', $empresaId))
            ->count();

        return view('livewire.dashboard', [
            'empresas' => $empresas,
            'totalEmpresas' => $empresas->count(),
            'totalTipos' => TipoEquipo::query()->count(),
            'totalAreas' => $areas,
            'totalUbicaciones' => $ubicaciones,
            'totalEmpleados' => $empleados,
            'totalEquipos' => $totalEquipos,
            'conteos' => $conteos,
            'porcentajes' => $porcentajes,
            'vencidos' => $vencidos,
            'porVencer' => $porVencer,
            'entregasAbiertas' => $entregasAbiertas,
            'actasSinFirmar' => $actasSinFirmar,
            'distribucion' => $distribucion,
            'maxEquipos' => $maxEquipos,
            'actividad' => $actividad,
            'agenda' => $agenda,
            'empresaNombre' => $empresaActiva->nombre(),
        ])->layout('layouts.app', [
            'title' => 'Resumen de hoy',
            'subtitle' => 'Vista general del inventario por empresa',
        ]);
    }
}
