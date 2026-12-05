<?php

namespace App\Livewire\Equipos;

use App\Imports\EquiposImport;
use App\Models\Area;
use App\Models\Empleado;
use App\Models\Empresa;
use App\Models\Equipo;
use App\Models\TipoEquipo;
use App\Models\Ubicacion;
use App\Services\EquipoService;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class ImportarEquipos extends Component
{
    use WithFileUploads;

    public $archivo = null;

    public bool $preview = false;

    public array $filas = [];

    public ?string $mensaje = null;

    public ?string $error = null;

    public function analizar(): void
    {
        $this->validate([
            'archivo' => ['required', 'file', 'extensions:xlsx,xls,csv', 'max:5120'],
        ], [
            'archivo.required' => 'Selecciona un archivo Excel.',
            'archivo.extensions' => 'El archivo debe ser XLSX, XLS o CSV.',
            'archivo.max' => 'El archivo no debe superar los 5 MB.',
        ]);

        $this->reset(['filas', 'preview', 'mensaje', 'error']);

        try {
            $hojas = Excel::toArray(new EquiposImport, $this->archivo);
        } catch (\Throwable) {
            $this->error = 'No se pudo leer el archivo. Verifica que sea un Excel válido.';

            return;
        }

        $filas = collect($hojas[0] ?? [])->filter(fn ($fila) => is_array($fila))->values();

        if ($filas->isEmpty()) {
            $this->error = 'El archivo no contiene filas de datos.';

            return;
        }

        if ($filas->count() > 500) {
            $this->error = 'El archivo supera el límite de 500 filas. Divídelo en partes.';

            return;
        }

        $this->filas = $this->prepararFilas($filas->all());
        $this->preview = true;
    }

    public function confirmar(): void
    {
        if (! $this->preview) {
            return;
        }

        $validas = collect($this->filas)->where('valido', true)->values();

        if ($validas->isEmpty()) {
            $this->error = 'No hay filas válidas para importar. Corrige los errores y vuelve a analizar.';

            return;
        }

        $creados = 0;
        $fallidas = [];

        foreach ($validas as $fila) {
            try {
                app(EquipoService::class)->crear($fila['datos']);
                $creados++;
            } catch (ValidationException $excepcion) {
                $fallidas[] = [
                    ...$fila,
                    'valido' => false,
                    'errores' => array_values(array_unique([
                        ...$fila['errores'],
                        ...collect($excepcion->errors())->flatten()->all(),
                    ])),
                ];
            } catch (\Throwable) {
                $fallidas[] = [
                    ...$fila,
                    'valido' => false,
                    'errores' => [...$fila['errores'], 'No se pudo guardar esta fila.'],
                ];
            }
        }

        if ($creados > 0 && $fallidas === []) {
            session()->flash('mensaje', $creados.' '.($creados === 1 ? 'equipo importado' : 'equipos importados').' correctamente.');

            $this->redirectRoute('equipos.index', navigate: true);

            return;
        }

        $this->archivo = null;
        $this->mensaje = $creados > 0
            ? 'Se importaron '.$creados.' equipos. Corrige el archivo con las filas restantes y vuelve a subirlo.'
            : null;
        $this->error = $creados > 0
            ? null
            : 'No se pudo importar ningún equipo. Revisa los errores y vuelve a subir el archivo corregido.';
        $this->filas = $fallidas;
        $this->preview = true;
    }

    public function cancelar(): void
    {
        $this->reset(['archivo', 'filas', 'preview', 'mensaje', 'error']);
    }

    public function render()
    {
        $validas = collect($this->filas)->where('valido', true)->count();
        $invalidas = count($this->filas) - $validas;

        return view('livewire.equipos.importar-equipos', [
            'validas' => $validas,
            'invalidas' => $invalidas,
        ])->layout('layouts.app', [
            'title' => 'Importar equipos',
            'subtitle' => 'Carga masiva desde Excel con vista previa y validación',
        ]);
    }

    private function prepararFilas(array $filas): array
    {
        $empresas = Empresa::query()->get();
        $tipos = TipoEquipo::query()->get();
        $servicio = app(EquipoService::class);

        $seriesVistas = [];
        $codigosVistos = [];
        $empleadosPorEmpresa = [];
        $areasPorEmpresa = [];
        $ubicacionesPorEmpresa = [];
        $resultado = [];

        foreach ($filas as $indice => $fila) {
            $numero = $indice + 2;
            $errores = [];

            $empresaTexto = $this->texto($fila['empresa'] ?? '');
            $empresa = $this->buscarEmpresa($empresas, $empresaTexto);

            if (! $empresa) {
                $errores[] = $empresaTexto === ''
                    ? 'Indica la empresa.'
                    : 'No se encontró la empresa "'.$empresaTexto.'".';
            }

            $tipoTexto = $this->texto($fila['tipo'] ?? '');
            $tipo = $this->buscarTipo($tipos, $tipoTexto);

            if (! $tipo) {
                $errores[] = $tipoTexto === ''
                    ? 'Indica el tipo de equipo.'
                    : 'No se encontró el tipo "'.$tipoTexto.'".';
            }

            $marca = $this->texto($fila['marca'] ?? '') ?: null;
            $modelo = $this->texto($fila['modelo'] ?? '') ?: null;
            $serie = $this->texto($fila['serie'] ?? '') ?: null;
            $caracteristicas = $this->texto($fila['caracteristicas'] ?? '') ?: null;

            if ($serie) {
                $llaveSerie = mb_strtolower($serie);

                if (isset($seriesVistas[$llaveSerie])) {
                    $errores[] = 'La serie "'.$serie.'" está repetida en el archivo.';
                } elseif (Equipo::whereRaw('LOWER(serie) = ?', [$llaveSerie])->exists()) {
                    $errores[] = 'La serie "'.$serie.'" ya existe en el inventario.';
                } else {
                    $seriesVistas[$llaveSerie] = true;
                }
            }

            $codigo = strtoupper($this->texto($fila['codigo'] ?? ''));

            if ($codigo !== '' && $empresa && $tipo) {
                $patron = sprintf(
                    '/^%s-%s-(\d{4,6})$/',
                    preg_quote(strtoupper($empresa->siglas), '/'),
                    preg_quote(strtoupper($tipo->prefijo), '/')
                );

                if (! preg_match($patron, $codigo, $coincidencias) || (int) $coincidencias[1] < 1) {
                    $errores[] = 'El código "'.$codigo.'" no corresponde al formato '.$empresa->siglas.'-'.$tipo->prefijo.'-0001.';
                } elseif (isset($codigosVistos[$codigo])) {
                    $errores[] = 'El código "'.$codigo.'" está repetido en el archivo.';
                } elseif (Equipo::where('codigo', $codigo)->exists()) {
                    $errores[] = 'El código "'.$codigo.'" ya existe en el inventario.';
                } else {
                    $codigosVistos[$codigo] = true;
                }
            }

            $modalidad = $this->parsearModalidad($this->texto($fila['modalidad'] ?? ''));

            if ($modalidad === null) {
                $errores[] = 'La modalidad debe ser oficina, remoto o almacén.';
                $modalidad = 'oficina';
            }

            $condicion = $this->parsearCondicion($this->texto($fila['condicion'] ?? ''));

            if ($condicion === null) {
                $errores[] = 'La condición debe ser bueno, con defecto o inservible.';
                $condicion = 'bueno';
            }

            $descripcionDefecto = $this->texto($fila['descripcion_defecto'] ?? '') ?: null;

            if ($condicion !== 'bueno' && ! $descripcionDefecto) {
                $errores[] = 'Describe el defecto cuando la condición no es buena.';
            }

            $empleado = null;
            $responsableTexto = $this->texto($fila['responsable'] ?? '');

            if ($responsableTexto !== '' && $empresa) {
                $empleados = $empleadosPorEmpresa[$empresa->id] ??= Empleado::query()
                    ->where('empresa_id', $empresa->id)
                    ->get();

                $empleado = $empleados->first(fn (Empleado $item) => $this->coincide($item->nombres, $responsableTexto)
                    || $this->coincide($item->email ?? '', $responsableTexto)
                    || $this->coincide($item->documento ?? '', $responsableTexto));

                if (! $empleado) {
                    $errores[] = 'No se encontró el responsable "'.$responsableTexto.'" en la empresa.';
                }
            }

            $area = null;
            $areaTexto = $this->texto($fila['area'] ?? '');

            if ($areaTexto !== '' && $empresa) {
                $areas = $areasPorEmpresa[$empresa->id] ??= Area::query()
                    ->where('empresa_id', $empresa->id)
                    ->get();

                $area = $areas->first(fn (Area $item) => $this->coincide($item->nombre, $areaTexto));

                if (! $area) {
                    $errores[] = 'No se encontró el área "'.$areaTexto.'" en la empresa.';
                }
            }

            if (! $area && $empleado) {
                $area = $empleado->area;
            }

            $ubicacion = null;
            $ubicacionTexto = $this->texto($fila['ubicacion'] ?? '');

            if ($ubicacionTexto !== '' && $empresa) {
                $ubicaciones = $ubicacionesPorEmpresa[$empresa->id] ??= Ubicacion::query()
                    ->where(fn ($query) => $query->whereNull('empresa_id')->orWhere('empresa_id', $empresa->id))
                    ->get();

                $ubicacion = $ubicaciones->first(fn (Ubicacion $item) => $this->coincide($item->nombre, $ubicacionTexto));

                if (! $ubicacion) {
                    $errores[] = 'No se encontró la ubicación "'.$ubicacionTexto.'" para la empresa.';
                }
            }

            $padre = null;
            $padreCodigo = strtoupper($this->texto($fila['equipo_padre'] ?? ''));

            if ($padreCodigo !== '') {
                $padre = Equipo::query()->with(['tipo', 'area', 'ubicacion', 'responsable'])
                    ->where('codigo', $padreCodigo)
                    ->first();

                if (! $padre) {
                    $errores[] = 'No se encontró el equipo padre "'.$padreCodigo.'".';
                } elseif ($empresa && $padre->empresa_id !== $empresa->id) {
                    $errores[] = 'El equipo padre no pertenece a la misma empresa.';
                } elseif (! $padre->esPrincipal()) {
                    $errores[] = 'El equipo padre debe ser una PC o laptop.';
                } elseif ($padre->estaDescartado()) {
                    $errores[] = 'El equipo padre está dado de baja.';
                } elseif (! $tipo?->es_periferico) {
                    $errores[] = 'Solo los periféricos pueden tener un equipo padre.';
                } else {
                    $empleado = $padre->responsable;
                    $area = $padre->area;
                    $ubicacion = $padre->ubicacion;
                }
            }

            if ($tipo?->es_periferico && $empleado && ! $padre) {
                $errores[] = 'Un periférico asignado a una persona debe tener equipo padre.';
            }

            $llevaMantenimiento = false;
            $frecuenciaMeses = null;

            if ($tipo && ! $tipo->es_periferico) {
                $llevaTexto = mb_strtolower($this->texto($fila['lleva_mantenimiento'] ?? ''));
                $valoresSi = ['1', 'si', 'sí', 'true', 'x', 'yes'];
                $valoresNo = ['', '0', 'no', 'false'];

                if (! in_array($llevaTexto, [...$valoresSi, ...$valoresNo], true)) {
                    $errores[] = 'El valor de "lleva mantenimiento" no es válido. Usa Sí o No.';
                }

                $llevaMantenimiento = in_array($llevaTexto, $valoresSi, true) && $tipo->lleva_mantenimiento;

                if ($llevaMantenimiento) {
                    $frecuenciaMeses = (int) $this->texto($fila['frecuencia_meses'] ?? '');

                    if ($frecuenciaMeses < 1) {
                        $frecuenciaMeses = $servicio->frecuenciaSugerida($tipo, $modalidad) ?? 6;
                    }
                }
            }

            $fechaAlta = $this->parsearFecha($fila['fecha_alta'] ?? null);

            if ($fechaAlta === null) {
                $textoFecha = $this->texto($fila['fecha_alta'] ?? '');

                if ($textoFecha !== '') {
                    $errores[] = 'La fecha de alta "'.$textoFecha.'" no es válida.';
                }

                $fechaAlta = now()->toDateString();
            }

            $notas = $this->texto($fila['notas'] ?? '') ?: null;

            $resultado[] = [
                'numero' => $numero,
                'valido' => $errores === [],
                'errores' => array_values(array_unique($errores)),
                'codigo' => $codigo ?: null,
                'empresa' => $empresa?->nombre ?? $empresaTexto,
                'tipo' => $tipo?->nombre ?? $tipoTexto,
                'marca' => $marca,
                'modelo' => $modelo,
                'serie' => $serie,
                'responsable' => $empleado?->nombres ?? $responsableTexto,
                'condicion' => $condicion,
                'modalidad' => $modalidad,
                'equipo_padre' => $padre?->codigo,
                'datos' => [
                    'codigo' => $codigo ?: null,
                    'empresa_id' => $empresa?->id,
                    'tipo_id' => $tipo?->id,
                    'marca' => $marca,
                    'modelo' => $modelo,
                    'serie' => $serie,
                    'caracteristicas' => $caracteristicas,
                    'modalidad' => $modalidad,
                    'condicion' => $condicion,
                    'descripcion_defecto' => $descripcionDefecto,
                    'area_id' => $area?->id,
                    'ubicacion_id' => $ubicacion?->id,
                    'responsable_id' => $empleado?->id,
                    'equipo_padre_id' => $padre?->id,
                    'lleva_mantenimiento' => $llevaMantenimiento,
                    'frecuencia_meses' => $frecuenciaMeses,
                    'fecha_alta' => $fechaAlta,
                    'notas' => $notas,
                ],
            ];
        }

        return $resultado;
    }

    private function buscarEmpresa($empresas, string $texto): ?Empresa
    {
        if ($texto === '') {
            return null;
        }

        return $empresas->first(fn (Empresa $empresa) => $this->coincide($empresa->siglas, $texto)
            || $this->coincide($empresa->nombre, $texto));
    }

    private function buscarTipo($tipos, string $texto): ?TipoEquipo
    {
        if ($texto === '') {
            return null;
        }

        return $tipos->first(fn (TipoEquipo $tipo) => $this->coincide($tipo->prefijo, $texto)
            || $this->coincide($tipo->nombre, $texto));
    }

    private function coincide(string $a, string $b): bool
    {
        return mb_strtolower(trim($a)) === mb_strtolower(trim($b));
    }

    private function parsearModalidad(string $texto): ?string
    {
        return match (mb_strtolower($texto)) {
            '', 'oficina' => 'oficina',
            'remoto' => 'remoto',
            'almacen', 'almacén' => 'almacen',
            default => null,
        };
    }

    private function parsearCondicion(string $texto): ?string
    {
        return match (mb_strtolower($texto)) {
            '', 'bueno' => 'bueno',
            'con defecto', 'con_defecto', 'defectuoso' => 'con_defecto',
            'inservible' => 'inservible',
            default => null,
        };
    }

    private function parsearFecha($valor): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        if ($valor instanceof \DateTimeInterface) {
            return $valor->format('Y-m-d');
        }

        if (is_numeric($valor)) {
            try {
                return Date::excelToDateTimeObject((float) $valor)->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }

        $texto = trim((string) $valor);

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'm/d/Y', 'd.m.Y'] as $formato) {
            $fecha = \DateTimeImmutable::createFromFormat('!'.$formato, $texto);

            if ($fecha && $fecha->format($formato) === $texto) {
                return $fecha->format('Y-m-d');
            }
        }

        try {
            return Carbon::parse($texto)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private function texto($valor): string
    {
        if ($valor === null || is_array($valor)) {
            return '';
        }

        return trim((string) $valor);
    }
}
