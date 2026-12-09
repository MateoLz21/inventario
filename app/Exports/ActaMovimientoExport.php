<?php

namespace App\Exports;

use App\Models\Movimiento;
use App\Services\MovimientoService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithDrawings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ActaMovimientoExport implements FromArray, WithDrawings, WithEvents
{
    private int $filaObservaciones;

    private int $filaFirma;

    public function __construct(private readonly Movimiento $movimiento)
    {
        $this->movimiento->loadMissing([
            'empresa',
            'empresaDestino',
            'empleado',
            'area',
            'ubicacion',
            'detalles.equipo.tipo',
        ]);

        $this->filaObservaciones = 10 + $this->movimiento->detalles->count();
        $this->filaFirma = $this->filaObservaciones + 4;
    }

    public function array(): array
    {
        $empresa = $this->movimiento->empresa;
        $empleado = $this->movimiento->empleado;

        $filas = [
            [null, null, null, $empresa?->nombre, null, null, null, null],
            [null, null, null, $empresa?->ruc ? 'RUC '.$empresa->ruc : null, null, null, null, null],
            [null, null, null, 'ACTA DE '.mb_strtoupper($this->movimiento->etiquetaTipo()), null, null, null, null],
            ['Folio: '.$this->movimiento->folio, null, null, 'Fecha: '.$this->movimiento->fecha?->format('d/m/Y'), null, null, 'Firmada: '.($this->movimiento->estaFirmada() ? 'Sí' : 'No'), null],
            ['Empleado: '.($empleado?->nombres ?? 'No aplica'), null, null, 'Documento: '.($empleado?->documento ?: '-'), null, null, 'Área: '.($this->movimiento->area?->nombre ?? '-'), null],
            ['Empresa de origen: '.($empresa?->nombre ?? '-'), null, null, 'Empresa de destino: '.($this->movimiento->empresaDestino?->nombre ?? '-'), null, null, 'Ubicación: '.($this->movimiento->ubicacion?->nombre ?? '-'), null],
            [null, null, null, null, null, null, null, null],
            ['Código', 'Tipo', 'Marca', 'Modelo', 'Serie', 'Condición', 'Código anterior', 'Código nuevo'],
        ];

        foreach ($this->movimiento->detalles as $detalle) {
            $equipo = $detalle->equipo;

            $filas[] = [
                $equipo?->codigo,
                $equipo?->tipo?->nombre,
                $equipo?->marca,
                $equipo?->modelo,
                $equipo?->serie,
                MovimientoService::CONDICIONES[$detalle->condicion] ?? $detalle->condicion,
                $detalle->codigo_anterior,
                $detalle->codigo_nuevo,
            ];
        }

        $filas[] = [null, null, null, null, null, null, null, null];
        $filas[] = ['Observaciones:', $this->movimiento->observaciones, null, null, null, null, null, null];
        $filas[] = [null, null, null, null, null, null, null, null];
        $filas[] = [null, null, null, null, null, null, null, null];
        $filas[] = [null, null, null, null, null, null, null, null];
        $filas[] = ['Entrega', null, null, null, 'Recibe', null, null, null];
        $filas[] = [$empresa?->nombre ?? 'Empresa', null, null, null, $empleado?->nombres ?? 'Responsable de TI', null, null, null];

        return $filas;
    }

    public function drawings(): array
    {
        $logo = $this->movimiento->empresa?->logo_path;
        $ruta = $logo ? public_path($logo) : null;

        if (! $ruta || ! is_file($ruta)) {
            return [];
        }

        return [
            (new Drawing)
                ->setName('Logo de la empresa')
                ->setDescription($this->movimiento->empresa?->nombre)
                ->setPath($ruta)
                ->setHeight(38)
                ->setCoordinates('A1')
                ->setOffsetX(6)
                ->setOffsetY(3),
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $hoja = $event->sheet->getDelegate();

                $this->configurarHoja($hoja);
                $this->aplicarEstilos($hoja);
            },
        ];
    }

    private function configurarHoja(Worksheet $hoja): void
    {
        foreach (['A' => 17, 'B' => 17, 'C' => 14, 'D' => 20, 'E' => 18, 'F' => 14, 'G' => 17, 'H' => 17] as $columna => $ancho) {
            $hoja->getColumnDimension($columna)->setWidth($ancho);
        }

        $hoja->getRowDimension(1)->setRowHeight(24);
        $hoja->getRowDimension(2)->setRowHeight(20);
        $hoja->getRowDimension(3)->setRowHeight(23);

        $hoja->mergeCells('A1:B2');
        $hoja->mergeCells('C1:H1');
        $hoja->mergeCells('C2:H2');
        $hoja->mergeCells('C3:H3');

        foreach ([4, 5, 6] as $fila) {
            $hoja->getRowDimension($fila)->setRowHeight(22);
            $hoja->mergeCells('A'.$fila.':B'.$fila);
            $hoja->mergeCells('D'.$fila.':E'.$fila);
            $hoja->mergeCells('G'.$fila.':H'.$fila);
        }

        $hoja->mergeCells('B'.$this->filaObservaciones.':H'.$this->filaObservaciones);
        $hoja->mergeCells('A'.$this->filaFirma.':C'.$this->filaFirma);
        $hoja->mergeCells('E'.$this->filaFirma.':H'.$this->filaFirma);
        $hoja->mergeCells('A'.($this->filaFirma + 1).':C'.($this->filaFirma + 1));
        $hoja->mergeCells('E'.($this->filaFirma + 1).':H'.($this->filaFirma + 1));

        $configuracion = $hoja->getPageSetup();
        $configuracion->setPaperSize(PageSetup::PAPERSIZE_A4);
        $configuracion->setOrientation(PageSetup::ORIENTATION_PORTRAIT);
        $configuracion->setFitToWidth(1);
        $configuracion->setFitToHeight(0);
        $configuracion->setHorizontalCentered(true);
        $configuracion->setPrintArea('A1:H'.($this->filaFirma + 1));
        $configuracion->setRowsToRepeatAtTopByStartAndEnd(8, 8);

        $hoja->getPageMargins()
            ->setTop(0.4)
            ->setRight(0.35)
            ->setBottom(0.4)
            ->setLeft(0.35)
            ->setHeader(0.2)
            ->setFooter(0.2);

        $hoja->getHeaderFooter()
            ->setOddFooter('&L'.$this->movimiento->folio.'&RPágina &P de &N');
    }

    private function aplicarEstilos(Worksheet $hoja): void
    {
        $hoja->getStyle('A1:H'.($this->filaFirma + 1))->getAlignment()
            ->setVertical(Alignment::VERTICAL_CENTER);

        $hoja->getStyle('A1:H6')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setWrapText(true);

        $hoja->getStyle('C1:H1')->getFont()->setBold(true)->setSize(16)->getColor()->setARGB('FF0F172A');
        $hoja->getStyle('C2:H2')->getFont()->setSize(9)->getColor()->setARGB('FF64748B');
        $hoja->getStyle('C3:H3')->getFont()->setBold(true)->setSize(13)->getColor()->setARGB('FF0F766E');

        $hoja->getStyle('A4:H6')->getFont()->setSize(9)->getColor()->setARGB('FF475569');

        $hoja->getStyle('A8:H8')->getFont()->setBold(true)->setSize(9)->getColor()->setARGB('FFFFFFFF');
        $hoja->getStyle('A8:H8')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setARGB('FF0F172A');
        $hoja->getStyle('A8:H8')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $ultimaFilaDetalle = 8 + $this->movimiento->detalles->count();

        if ($this->movimiento->detalles->isNotEmpty()) {
            $hoja->getStyle('A9:H'.$ultimaFilaDetalle)->getBorders()
                ->getAllBorders()
                ->setBorderStyle(Border::BORDER_THIN)
                ->getColor()
                ->setARGB('FFE2E8F0');

            $hoja->getStyle('A9:H'.$ultimaFilaDetalle)->getAlignment()->setWrapText(true);
        }

        $hoja->getStyle('A'.$this->filaObservaciones)->getFont()->setBold(true)->setSize(9)->getColor()->setARGB('FF475569');
        $hoja->getStyle('B'.$this->filaObservaciones.':H'.$this->filaObservaciones)->getAlignment()->setWrapText(true);

        $hoja->getStyle('A'.$this->filaFirma.':H'.($this->filaFirma + 1))->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $hoja->getStyle('A'.$this->filaFirma.':H'.$this->filaFirma)->getFont()->setBold(true)->setSize(9);
        $hoja->getStyle('A'.$this->filaFirma.':H'.$this->filaFirma)->getBorders()->getTop()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()
            ->setARGB('FF94A3B8');
    }
}
