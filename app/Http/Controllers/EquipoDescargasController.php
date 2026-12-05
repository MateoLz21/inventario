<?php

namespace App\Http\Controllers;

use App\Exports\EquiposExport;
use App\Exports\EquiposPlantillaExport;
use App\Services\EquipoFiltros;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class EquipoDescargasController extends Controller
{
    public function export(Request $request)
    {
        $filtros = $request->only(EquipoFiltros::CAMPOS);

        $nombre = 'equipos-'.now()->format('Ymd-His').'.xlsx';

        return Excel::download(new EquiposExport($filtros), $nombre);
    }

    public function plantilla()
    {
        return Excel::download(new EquiposPlantillaExport, 'plantilla-equipos.xlsx');
    }
}
