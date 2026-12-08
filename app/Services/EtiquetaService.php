<?php

namespace App\Services;

use App\Models\Configuracion;
use App\Models\Empresa;
use App\Models\Equipo;
use App\Models\TicketImpreso;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class EtiquetaService
{
    public const FORMATOS = [
        'pequeno' => 'Pequeña (3 × 1 cm)',
        'grande' => 'Grande (5 × 3 cm)',
    ];

    public const ESTADOS = [
        'sin_etiqueta' => 'Sin etiqueta',
        'desactualizada' => 'Desactualizada',
        'al_dia' => 'Al día',
    ];

    private const ANCHO_A4 = 210.0;

    private const ALTO_A4 = 297.0;

    private const ESPACIO_VERTICAL = 2.0;

    public function formatoPara(Equipo $equipo): string
    {
        return $equipo->tipo?->formato_ticket === 'pequeno' ? 'pequeno' : 'grande';
    }

    public function estado(Equipo $equipo): array
    {
        $formato = $this->formatoPara($equipo);
        $ultimo = $this->ultimoTicket($equipo, $formato);

        if (! $ultimo) {
            return [
                'estado' => 'sin_etiqueta',
                'label' => self::ESTADOS['sin_etiqueta'],
                'color' => 'warning',
                'formato' => $formato,
                'ultimo' => null,
            ];
        }

        $desactualizada = $ultimo->codigo_impreso !== $equipo->codigo;

        if ($formato === 'grande') {
            $pendiente = $equipo->mantenimientoPendiente;
            $programado = $pendiente?->fecha_programada?->toDateString();
            $proximo = $pendiente?->fecha_proxima?->toDateString();

            $desactualizada = $desactualizada
                || $ultimo->fecha_mant_programado?->toDateString() !== $programado
                || $ultimo->fecha_mant_proximo?->toDateString() !== $proximo;
        }

        return [
            'estado' => $desactualizada ? 'desactualizada' : 'al_dia',
            'label' => $desactualizada ? self::ESTADOS['desactualizada'] : self::ESTADOS['al_dia'],
            'color' => $desactualizada ? 'danger' : 'success',
            'formato' => $formato,
            'ultimo' => $ultimo,
        ];
    }

    public function ultimoTicket(Equipo $equipo, ?string $formato = null): ?TicketImpreso
    {
        $formato ??= $this->formatoPara($equipo);

        if ($equipo->relationLoaded('ticketsImpresos')) {
            return $equipo->ticketsImpresos
                ->where('formato', $formato)
                ->sortByDesc(fn (TicketImpreso $ticket) => $ticket->fecha_ticket->toDateString().'-'.str_pad((string) $ticket->id, 12, '0', STR_PAD_LEFT))
                ->first();
        }

        return $equipo->ticketsImpresos()
            ->where('formato', $formato)
            ->first();
    }

    public function dimensiones(string $formato): array
    {
        $clave = $formato === 'pequeno' ? 'etiqueta_pequena' : 'etiqueta_grande';
        $defecto = $formato === 'pequeno' ? '30x10' : '50x30';
        $valor = (string) Configuracion::valor($clave, $defecto);

        if (preg_match('/^\s*(\d+(?:[.,]\d+)?)\s*[x×]\s*(\d+(?:[.,]\d+)?)\s*$/i', $valor, $coincidencias)) {
            return [
                'ancho' => (float) str_replace(',', '.', $coincidencias[1]),
                'alto' => (float) str_replace(',', '.', $coincidencias[2]),
            ];
        }

        return $formato === 'pequeno'
            ? ['ancho' => 30.0, 'alto' => 10.0]
            : ['ancho' => 50.0, 'alto' => 30.0];
    }

    public function margen(): float
    {
        return (float) Configuracion::valor('margen_a4', 10);
    }

    public function grid(string $formato): array
    {
        $dimensiones = $this->dimensiones($formato);
        $margen = $this->margen();
        $anchoDisponible = self::ANCHO_A4 - ($margen * 2);
        $altoDisponible = self::ALTO_A4 - ($margen * 2);

        $columnas = max(1, (int) floor(($anchoDisponible + 0.001) / $dimensiones['ancho']));
        $filas = max(1, (int) floor(($altoDisponible + self::ESPACIO_VERTICAL + 0.001) / ($dimensiones['alto'] + self::ESPACIO_VERTICAL)));
        $espacioHorizontal = $columnas > 1
            ? max(0, ($anchoDisponible - ($columnas * $dimensiones['ancho'])) / ($columnas - 1))
            : 0;

        return [
            'ancho' => $dimensiones['ancho'],
            'alto' => $dimensiones['alto'],
            'margen' => $margen,
            'columnas' => $columnas,
            'filas' => $filas,
            'total' => $columnas * $filas,
            'espacio_horizontal' => $espacioHorizontal,
            'espacio_vertical' => self::ESPACIO_VERTICAL,
        ];
    }

    public function paginar(Collection $equipos, string $formato, int $inicio = 1, ?CarbonInterface $fecha = null): array
    {
        $fecha ??= today();
        $grid = $this->grid($formato);
        $pendientes = $equipos->values();
        $indice = max(0, min($inicio - 1, $grid['total'] - 1));
        $paginas = [];

        while ($pendientes->isNotEmpty()) {
            $slots = array_fill(0, $grid['total'], null);

            for ($posicion = $indice; $posicion < $grid['total'] && $pendientes->isNotEmpty(); $posicion++) {
                $equipo = $pendientes->shift();
                $slots[$posicion] = $this->contenido($equipo, $formato, $fecha);
            }

            $paginas[] = [
                'formato' => $formato,
                'grid' => $grid,
                'slots' => $slots,
            ];

            $indice = 0;
        }

        return $paginas;
    }

    public function registrar(Equipo $equipo, string $formato, ?string $motivo = null, ?CarbonInterface $fecha = null): TicketImpreso
    {
        $fecha = ($fecha ?? today())->copy()->startOfDay();
        $pendiente = $equipo->mantenimientoPendiente;

        $ticket = TicketImpreso::create([
            'equipo_id' => $equipo->id,
            'formato' => $formato,
            'codigo_impreso' => $equipo->codigo,
            'fecha_ticket' => $fecha->toDateString(),
            'fecha_mant_programado' => $formato === 'grande' ? $pendiente?->fecha_programada?->toDateString() : null,
            'fecha_mant_proximo' => $formato === 'grande' ? $pendiente?->fecha_proxima?->toDateString() : null,
            'motivo_reimpresion' => filled($motivo) ? trim((string) $motivo) : null,
        ]);

        $detalle = sprintf(
            'Etiqueta %s impresa con el código %s.',
            $formato === 'grande' ? 'grande' : 'pequeña',
            $equipo->codigo
        );

        if (filled($motivo)) {
            $detalle .= ' Motivo de reimpresión: '.trim((string) $motivo).'.';
        }

        app(EquipoService::class)->registrarHistorial($equipo, 'ticket', $detalle, $ticket);

        return $ticket;
    }

    public function contenido(Equipo $equipo, string $formato, CarbonInterface $fecha): array
    {
        $pendiente = $equipo->mantenimientoPendiente;

        return [
            'equipo' => $equipo,
            'formato' => $formato,
            'codigo' => $equipo->codigo,
            'empresa' => $equipo->empresa?->nombre,
            'logo' => $this->logoDataUri($equipo->empresa),
            'fecha' => $fecha->format('d/m/Y'),
            'mant_programado' => $formato === 'grande' ? $pendiente?->fecha_programada?->format('d/m/Y') : null,
            'mant_proximo' => $formato === 'grande' ? $pendiente?->fecha_proxima?->format('d/m/Y') : null,
        ];
    }

    public function logoDataUri(?Empresa $empresa): ?string
    {
        $ruta = $empresa?->logo_path;

        if (! filled($ruta)) {
            return null;
        }

        if (str_starts_with($ruta, 'data:image/')) {
            return $ruta;
        }

        $ruta = ltrim((string) $ruta, '/');
        $candidatos = [
            public_path($ruta),
            storage_path('app/public/'.$ruta),
        ];

        foreach ($candidatos as $archivo) {
            if (! is_file($archivo)) {
                continue;
            }

            $contenido = @file_get_contents($archivo);
            $mime = @mime_content_type($archivo) ?: 'image/png';

            if ($contenido !== false && str_starts_with($mime, 'image/')) {
                return 'data:'.$mime.';base64,'.base64_encode($contenido);
            }
        }

        return null;
    }
}
