<?php

namespace App\Http\Controllers;

use App\Exports\ActaMovimientoExport;
use App\Models\Movimiento;
use Maatwebsite\Excel\Facades\Excel;

class ActaDescargasController extends Controller
{
    public function acta(Movimiento $movimiento)
    {
        $movimiento->loadMissing([
            'empresa',
            'empresaDestino',
            'empleado',
            'area',
            'ubicacion',
            'detalles.equipo.tipo',
        ]);

        return Excel::download(
            new ActaMovimientoExport($movimiento),
            'acta-'.$movimiento->folio.'.xlsx'
        );
    }
}
