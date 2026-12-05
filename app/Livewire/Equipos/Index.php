<?php

namespace App\Livewire\Equipos;

use App\Models\Area;
use App\Models\Empleado;
use App\Models\Empresa;
use App\Models\Equipo;
use App\Models\TipoEquipo;
use App\Models\Ubicacion;
use App\Services\EmpresaActiva;
use App\Services\EquipoFiltros;
use Livewire\Attributes\On;
use Livewire\Component;

class Index extends Component
{
    public string $vista = 'puestos';

    public string $buscar = '';

    public string $empresaFiltro = '';

    public string $tipoFiltro = '';

    public string $areaFiltro = '';

    public string $ubicacionFiltro = '';

    public string $responsableFiltro = '';

    public string $estadoFiltro = '';

    public string $condicionFiltro = '';

    public string $modalidadFiltro = '';

    public function mount(): void
    {
        $this->empresaFiltro = (string) (app(EmpresaActiva::class)->id() ?? '');
        $this->buscar = (string) request('buscar', '');
    }

    #[On('empresa-actualizada')]
    public function sincronizarEmpresa(): void
    {
        $this->empresaFiltro = (string) (app(EmpresaActiva::class)->id() ?? '');
        $this->limpiarDependientes();
    }

    public function updatedEmpresaFiltro(): void
    {
        $this->limpiarDependientes();
        app(EmpresaActiva::class)->establecer($this->empresaFiltro === '' ? null : (int) $this->empresaFiltro);
        $this->dispatch('empresa-actualizada');
    }

    public function limpiarFiltros(): void
    {
        $this->reset([
            'buscar', 'tipoFiltro', 'areaFiltro', 'ubicacionFiltro',
            'responsableFiltro', 'estadoFiltro', 'condicionFiltro', 'modalidadFiltro',
        ]);
    }

    public function render()
    {
        $filtros = $this->filtros();

        $equipos = EquipoFiltros::aplicar(
            Equipo::query()->with(['empresa', 'tipo', 'area', 'ubicacion', 'responsable']),
            $filtros
        )
            ->orderBy('codigo')
            ->get();

        $grupos = $equipos
            ->groupBy(fn (Equipo $equipo) => $equipo->equipo_padre_id ?? $equipo->id)
            ->map(function ($grupo) {
                return $grupo->sortBy(fn (Equipo $equipo) => $equipo->equipo_padre_id ? 1 : 0)->values();
            })
            ->sortBy(fn ($grupo) => $grupo->first()->codigo)
            ->values();

        $empresaId = $this->empresaFiltro === '' ? null : (int) $this->empresaFiltro;

        return view('livewire.equipos.index', [
            'equipos' => $equipos,
            'grupos' => $grupos,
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
            'filtrosExportacion' => array_filter($filtros, fn ($valor) => $valor !== null && $valor !== ''),
            'estados' => [
                'asignado' => 'Asignado',
                'en_almacen' => 'En almacén',
                'en_mantenimiento' => 'En mantenimiento',
                'descartado' => 'Descartado',
            ],
            'condiciones' => [
                'bueno' => 'Bueno',
                'con_defecto' => 'Con defecto',
                'inservible' => 'Inservible',
            ],
            'modalidades' => [
                'oficina' => 'Oficina',
                'remoto' => 'Remoto',
                'almacen' => 'Almacén',
            ],
        ])->layout('layouts.app', [
            'title' => 'Equipos',
            'subtitle' => 'Inventario por puesto de trabajo, con códigos y hoja de vida',
        ]);
    }

    private function filtros(): array
    {
        return [
            'empresa_id' => $this->empresaFiltro,
            'tipo_id' => $this->tipoFiltro,
            'area_id' => $this->areaFiltro,
            'ubicacion_id' => $this->ubicacionFiltro,
            'responsable_id' => $this->responsableFiltro,
            'estado' => $this->estadoFiltro,
            'condicion' => $this->condicionFiltro,
            'modalidad' => $this->modalidadFiltro,
            'buscar' => $this->buscar,
        ];
    }

    private function limpiarDependientes(): void
    {
        $this->reset(['areaFiltro', 'ubicacionFiltro', 'responsableFiltro']);
    }
}
