<?php

namespace App\Exports;

use App\Models\Equipo;
use App\Services\EquipoFiltros;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class EquiposExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(private readonly array $filtros = []) {}

    public function query()
    {
        return EquipoFiltros::aplicar(
            Equipo::query()->with(['empresa', 'tipo', 'area', 'ubicacion', 'responsable', 'equipoPadre', 'mantenimientoPendiente']),
            $this->filtros
        )->orderBy('codigo');
    }

    public function headings(): array
    {
        return [
            'Código',
            'Empresa',
            'Tipo',
            'Marca',
            'Modelo',
            'Serie',
            'Características',
            'Modalidad',
            'Estado',
            'Condición',
            'Descripción defecto',
            'Área',
            'Ubicación',
            'Responsable',
            'Equipo padre',
            'Lleva mantenimiento',
            'Frecuencia meses',
            'Fecha alta',
            'Próximo mantenimiento',
            'Notas',
        ];
    }

    public function map($equipo): array
    {
        return [
            $equipo->codigo,
            $equipo->empresa?->nombre,
            $equipo->tipo?->nombre,
            $equipo->marca,
            $equipo->modelo,
            $equipo->serie,
            $equipo->caracteristicas,
            $this->etiqueta($equipo->modalidad),
            $this->etiqueta($equipo->estado),
            $this->etiqueta($equipo->condicion),
            $equipo->descripcion_defecto,
            $equipo->area?->nombre,
            $equipo->ubicacion?->nombre,
            $equipo->responsable?->nombres,
            $equipo->equipoPadre?->codigo,
            $equipo->lleva_mantenimiento ? 'Sí' : 'No',
            $equipo->frecuencia_meses,
            $equipo->fecha_alta?->format('d/m/Y'),
            $equipo->mantenimientoPendiente?->fecha_programada?->format('d/m/Y'),
            $equipo->notas,
        ];
    }

    private function etiqueta(string $valor): string
    {
        return match ($valor) {
            'almacen' => 'Almacén',
            'en_almacen' => 'En almacén',
            'en_mantenimiento' => 'En mantenimiento',
            'con_defecto' => 'Con defecto',
            default => ucfirst(str_replace('_', ' ', $valor)),
        };
    }
}
