<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class EquiposPlantillaExport implements FromArray, ShouldAutoSize, WithHeadings
{
    public function array(): array
    {
        return [];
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
            'Condición',
            'Descripción defecto',
            'Área',
            'Ubicación',
            'Responsable',
            'Equipo padre',
            'Lleva mantenimiento',
            'Frecuencia meses',
            'Fecha alta',
            'Notas',
        ];
    }
}
