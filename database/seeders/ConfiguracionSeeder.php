<?php

namespace Database\Seeders;

use App\Models\Configuracion;
use Illuminate\Database\Seeder;

class ConfiguracionSeeder extends Seeder
{
    public function run(): void
    {
        $valores = [
            'dias_aviso' => '15',
            'max_mantenimientos_dia' => '2',
            'inactividad_minutos' => '30',
            'etiqueta_pequena' => '30x10',
            'etiqueta_grande' => '50x30',
            'margen_a4' => '10',
        ];

        foreach ($valores as $clave => $valor) {
            Configuracion::query()->updateOrCreate(['clave' => $clave], ['valor' => $valor]);
        }
    }
}
