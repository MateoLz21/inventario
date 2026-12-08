<?php

namespace App\Livewire\Etiquetas;

use App\Models\Empresa;
use App\Models\Equipo;
use App\Models\TipoEquipo;
use App\Services\EmpresaActiva;
use App\Services\EquipoFiltros;
use App\Services\EtiquetaService;
use Illuminate\Support\Collection;
use Livewire\Attributes\On;
use Livewire\Component;

class Index extends Component
{
    public string $buscar = '';

    public string $empresaFiltro = '';

    public string $tipoFiltro = '';

    public string $estadoFiltro = '';

    public string $formato = 'auto';

    public string $inicio = '1';

    public string $motivo = '';

    public array $seleccionados = [];

    public function mount(): void
    {
        $this->empresaFiltro = (string) (app(EmpresaActiva::class)->id() ?? '');
        $this->buscar = (string) request('buscar', '');

        $equipoId = request('equipo');

        if (is_numeric($equipoId) && Equipo::query()->whereKey((int) $equipoId)->exists()) {
            $this->seleccionados = [(string) (int) $equipoId];
        }

        $formato = (string) request('formato', 'auto');

        if (in_array($formato, ['auto', 'pequeno', 'grande'], true)) {
            $this->formato = $formato;
        }
    }

    #[On('empresa-actualizada')]
    public function sincronizarEmpresa(): void
    {
        $this->empresaFiltro = (string) (app(EmpresaActiva::class)->id() ?? '');
        $this->seleccionados = [];
    }

    public function updated(string $property): void
    {
        if (! in_array($property, ['buscar', 'empresaFiltro', 'tipoFiltro', 'estadoFiltro'], true)) {
            return;
        }

        if ($property === 'empresaFiltro') {
            app(EmpresaActiva::class)->establecer($this->empresaFiltro === '' ? null : (int) $this->empresaFiltro);
            $this->dispatch('empresa-actualizada');
        }

        $this->seleccionados = [];
    }

    public function limpiarFiltros(): void
    {
        $this->reset(['buscar', 'tipoFiltro', 'estadoFiltro', 'seleccionados']);
    }

    public function seleccionarVisibles(): void
    {
        $ids = $this->filas()
            ->pluck('equipo.id')
            ->map(fn ($id) => (string) $id)
            ->all();

        $this->seleccionados = array_values(array_unique([...$this->seleccionados, ...$ids]));
    }

    public function seleccionarPendientes(): void
    {
        $ids = $this->filas()
            ->where('etiqueta.estado', '!=', 'al_dia')
            ->pluck('equipo.id')
            ->map(fn ($id) => (string) $id)
            ->all();

        $this->seleccionados = array_values(array_unique([...$this->seleccionados, ...$ids]));
    }

    public function limpiarSeleccion(): void
    {
        $this->seleccionados = [];
    }

    public function render()
    {
        $servicio = app(EtiquetaService::class);
        $filasBase = $this->filas($servicio, false);
        $filas = $this->estadoFiltro === ''
            ? $filasBase
            : $filasBase->where('etiqueta.estado', $this->estadoFiltro)->values();
        $seleccionados = $this->seleccionadosEquipos($servicio);

        $conteos = [
            'sin_etiqueta' => $filasBase->where('etiqueta.estado', 'sin_etiqueta')->count(),
            'desactualizada' => $filasBase->where('etiqueta.estado', 'desactualizada')->count(),
            'al_dia' => $filasBase->where('etiqueta.estado', 'al_dia')->count(),
        ];

        $grupos = $this->agruparParaImpresion($seleccionados, $servicio);
        $paginas = $this->paginasEstimadas($grupos, $servicio);

        return view('livewire.etiquetas.index', [
            'filas' => $filas,
            'conteos' => $conteos,
            'empresas' => Empresa::query()->where('activo', true)->orderBy('nombre')->get(),
            'tipos' => TipoEquipo::query()->orderBy('nombre')->get(),
            'estadosEtiqueta' => EtiquetaService::ESTADOS,
            'formatos' => EtiquetaService::FORMATOS,
            'equiposSeleccionados' => $seleccionados,
            'grupos' => $grupos,
            'paginas' => $paginas,
            'gridPequeno' => $servicio->grid('pequeno'),
            'gridGrande' => $servicio->grid('grande'),
        ])->layout('layouts.app', [
            'title' => 'Etiquetas',
            'subtitle' => 'Etiquetas 3 × 1 cm y 5 × 3 cm en hojas A4',
        ]);
    }

    private function filas(?EtiquetaService $servicio = null, bool $aplicarEstado = true): Collection
    {
        $servicio ??= app(EtiquetaService::class);

        $equipos = EquipoFiltros::aplicar(
            Equipo::query()->with([
                'empresa',
                'tipo',
                'responsable',
                'mantenimientoPendiente',
                'ticketsImpresos',
            ]),
            [
                'empresa_id' => $this->empresaFiltro,
                'tipo_id' => $this->tipoFiltro,
                'buscar' => $this->buscar,
            ]
        )
            ->orderBy('codigo')
            ->get();

        $filas = $equipos->map(fn (Equipo $equipo) => [
            'equipo' => $equipo,
            'etiqueta' => $servicio->estado($equipo),
        ]);

        if ($aplicarEstado && $this->estadoFiltro !== '') {
            $filas = $filas->where('etiqueta.estado', $this->estadoFiltro);
        }

        return $filas->values();
    }

    private function seleccionadosEquipos(EtiquetaService $servicio): Collection
    {
        if ($this->seleccionados === []) {
            return collect();
        }

        return Equipo::query()
            ->with(['empresa', 'tipo', 'mantenimientoPendiente'])
            ->whereIn('id', $this->seleccionados)
            ->orderBy('codigo')
            ->get();
    }

    private function agruparParaImpresion(Collection $equipos, EtiquetaService $servicio): array
    {
        $grupos = ['pequeno' => collect(), 'grande' => collect()];

        foreach ($equipos as $equipo) {
            $formato = $this->formato === 'auto' ? $servicio->formatoPara($equipo) : $this->formato;
            $grupos[$formato]->push($equipo);
        }

        return $grupos;
    }

    private function paginasEstimadas(array $grupos, EtiquetaService $servicio): array
    {
        $inicio = max(1, (int) $this->inicio);
        $paginas = [];

        foreach ($grupos as $formato => $equipos) {
            $total = $servicio->grid($formato)['total'];
            $cantidad = $equipos->count();

            if ($cantidad === 0) {
                $paginas[$formato] = 0;

                continue;
            }

            $capacidadPrimera = max(0, $total - min($inicio - 1, $total - 1));
            $restantes = max(0, $cantidad - $capacidadPrimera);
            $paginas[$formato] = 1 + (int) ceil($restantes / $total);
        }

        return $paginas;
    }
}
