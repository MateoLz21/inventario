<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        @page {
            size: A4 portrait;
            margin: 0;
        }

        * {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            padding: 0;
            color: #14213d;
            font-family: "DejaVu Sans", sans-serif;
        }

        .page {
            position: relative;
            width: 210mm;
            height: 297mm;
            overflow: hidden;
            page-break-after: always;
        }

        .slot {
            position: absolute;
            overflow: hidden;
            border: 0.2mm dashed #b7c1cf;
        }

        .slot-vacio {
            border-color: #edf1f6;
        }

        .etiqueta {
            width: 100%;
            height: 100%;
            overflow: hidden;
            background: #ffffff;
        }

        .pequena {
            padding: 1.2mm 1.5mm;
        }

        .pequena .encabezado {
            width: 100%;
            border-collapse: collapse;
        }

        .pequena .marca {
            width: 1%;
            padding: 0 1mm 0 0;
            vertical-align: middle;
            white-space: nowrap;
        }

        .pequena .logo {
            max-width: 7mm;
            max-height: 4.2mm;
        }

        .pequena .codigo {
            padding: 0;
            vertical-align: middle;
            font-size: 7.8pt;
            font-weight: bold;
            line-height: 1.1;
            letter-spacing: 0.2pt;
            white-space: nowrap;
        }

        .pequena .fecha {
            margin-top: 0.7mm;
            color: #5b6678;
            font-size: 5.2pt;
            line-height: 1;
        }

        .grande {
            padding: 1.7mm 2mm;
        }

        .grande .encabezado {
            width: 100%;
            border-collapse: collapse;
        }

        .grande .marca {
            width: 17mm;
            padding: 0 1.4mm 0 0;
            vertical-align: middle;
        }

        .grande .marca-logo {
            width: 1%;
            white-space: nowrap;
        }

        .grande .logo {
            max-width: 17mm;
            max-height: 6.5mm;
        }

        .grande .empresa {
            color: #14213d;
            font-size: 5.6pt;
            font-weight: bold;
            line-height: 1.1;
            text-transform: uppercase;
        }

        .grande .codigo {
            padding: 0;
            vertical-align: middle;
            font-size: 10.2pt;
            font-weight: bold;
            line-height: 1.05;
            letter-spacing: 0.2pt;
            white-space: nowrap;
        }

        .grande .fechas {
            width: 100%;
            margin-top: 0.8mm;
            border-collapse: collapse;
            color: #4b576b;
            font-size: 5.4pt;
            line-height: 1.2;
        }

        .grande .fechas td {
            padding: 0;
        }

        .grande .fechas .rotulo {
            color: #7a8495;
        }

        .grande .fechas .valor {
            color: #14213d;
            font-weight: bold;
        }
    </style>
</head>
<body>
    @foreach ($paginas as $pagina)
        @php
            $grid = $pagina['grid'];
            $columnas = $grid['columnas'];
            $espacioHorizontal = $grid['espacio_horizontal'];
            $espacioVertical = $grid['espacio_vertical'];
        @endphp

        <div class="page" style="page-break-after: {{ $loop->last ? 'auto' : 'always' }};">
            @foreach ($pagina['slots'] as $indice => $etiqueta)
                @php
                    $columna = $indice % $columnas;
                    $fila = intdiv($indice, $columnas);
                    $izquierda = $grid['margen'] + ($columna * ($grid['ancho'] + $espacioHorizontal));
                    $arriba = $grid['margen'] + ($fila * ($grid['alto'] + $espacioVertical));
                @endphp

                <div class="slot {{ $etiqueta ? '' : 'slot-vacio' }}"
                     style="left: {{ $izquierda }}mm; top: {{ $arriba }}mm; width: {{ $grid['ancho'] }}mm; height: {{ $grid['alto'] }}mm;">
                    @if ($etiqueta)
                        @if ($etiqueta['formato'] === 'pequeno')
                            <div class="etiqueta pequena">
                                @if ($etiqueta['logo'])
                                    <table class="encabezado">
                                        <tr>
                                            <td class="marca">
                                                <img class="logo" src="{{ $etiqueta['logo'] }}" alt="{{ $etiqueta['empresa'] }}">
                                            </td>
                                            <td class="codigo">{{ $etiqueta['codigo'] }}</td>
                                        </tr>
                                    </table>
                                @else
                                    <div class="codigo">{{ $etiqueta['codigo'] }}</div>
                                @endif
                                <div class="fecha">{{ $etiqueta['fecha'] }}</div>
                            </div>
                        @else
                            <div class="etiqueta grande">
                                <table class="encabezado">
                                    <tr>
                                        <td class="marca {{ $etiqueta['logo'] ? 'marca-logo' : '' }}">
                                            @if ($etiqueta['logo'])
                                                <img class="logo" src="{{ $etiqueta['logo'] }}" alt="{{ $etiqueta['empresa'] }}">
                                            @else
                                                <div class="empresa">{{ $etiqueta['empresa'] }}</div>
                                            @endif
                                        </td>
                                        <td class="codigo">{{ $etiqueta['codigo'] }}</td>
                                    </tr>
                                </table>
                                <table class="fechas">
                                    <tr>
                                        <td class="rotulo">Generado:</td>
                                        <td class="valor">{{ $etiqueta['fecha'] }}</td>
                                    </tr>
                                    <tr>
                                        <td class="rotulo">Mant.:</td>
                                        <td class="valor">{{ $etiqueta['mant_programado'] ?? 'Sin programar' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="rotulo">Próximo:</td>
                                        <td class="valor">{{ $etiqueta['mant_proximo'] ?? 'Sin programar' }}</td>
                                    </tr>
                                </table>
                            </div>
                        @endif
                    @endif
                </div>
            @endforeach
        </div>
    @endforeach
</body>
</html>
