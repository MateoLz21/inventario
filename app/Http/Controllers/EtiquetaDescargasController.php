<?php

namespace App\Http\Controllers;

use App\Models\Equipo;
use App\Services\EtiquetaService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EtiquetaDescargasController extends Controller
{
    public function pdf(Request $request, EtiquetaService $etiquetas)
    {
        $request->merge(['equipos' => $this->ids($request)]);

        $datos = $request->validate([
            'equipos' => ['required', 'array', 'min:1'],
            'equipos.*' => ['integer', 'distinct', 'exists:equipos,id'],
            'formato' => ['nullable', Rule::in(['auto', 'pequeno', 'grande'])],
            'inicio' => ['nullable', 'integer', 'min:1'],
            'motivo' => ['nullable', 'string', 'max:255'],
        ], [
            'equipos.required' => 'Selecciona al menos un equipo para generar las etiquetas.',
            'equipos.*.exists' => 'Uno de los equipos seleccionados ya no existe.',
        ]);

        $equipos = Equipo::query()
            ->with(['empresa', 'tipo', 'mantenimientoPendiente'])
            ->whereIn('id', $datos['equipos'])
            ->orderBy('codigo')
            ->get();

        $formatoSolicitado = $datos['formato'] ?? 'auto';
        $grupos = collect(['pequeno' => collect(), 'grande' => collect()]);

        foreach ($equipos as $equipo) {
            $formato = $formatoSolicitado === 'auto'
                ? $etiquetas->formatoPara($equipo)
                : $formatoSolicitado;

            $grupos[$formato]->push($equipo);
        }

        $fecha = today();
        $inicio = (int) ($datos['inicio'] ?? 1);
        $paginas = [];

        foreach ($grupos as $formato => $seleccionados) {
            if ($seleccionados->isEmpty()) {
                continue;
            }

            $paginas = [
                ...$paginas,
                ...$etiquetas->paginar($seleccionados, $formato, $inicio, $fecha),
            ];
        }

        if ($paginas === []) {
            throw ValidationException::withMessages([
                'equipos' => 'No hay equipos válidos para imprimir.',
            ]);
        }

        $pdf = Pdf::loadView('pdf.etiquetas', [
            'paginas' => $paginas,
        ])->setPaper('a4', 'portrait')
            ->setOption('isRemoteEnabled', false)
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('defaultFont', 'DejaVu Sans');

        $salida = $pdf->output();
        $preview = $request->boolean('preview');

        if (! $preview) {
            foreach ($grupos as $formato => $seleccionados) {
                foreach ($seleccionados as $equipo) {
                    $etiquetas->registrar($equipo, $formato, $datos['motivo'] ?? null, $fecha);
                }
            }
        }

        $nombre = 'etiquetas-'.now()->format('Ymd-His').'.pdf';

        return response($salida, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($preview ? 'inline' : 'attachment').'; filename="'.$nombre.'"',
            'Content-Length' => (string) strlen($salida),
        ]);
    }

    private function ids(Request $request): array
    {
        $ids = $request->input('equipos', $request->input('equipo', []));

        if (is_string($ids)) {
            $ids = preg_split('/[\s,]+/', $ids) ?: [];
        }

        if (! is_array($ids)) {
            return [];
        }

        return collect($ids)
            ->filter(fn ($id) => is_numeric($id) && (int) $id > 0)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }
}
