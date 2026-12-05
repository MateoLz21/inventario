<?php

namespace Database\Seeders;

use App\Models\TipoEquipo;
use Illuminate\Database\Seeder;

class TipoEquipoSeeder extends Seeder
{
    public function run(): void
    {
        $tipos = [
            ['prefijo' => 'PC',  'nombre' => 'PC de escritorio', 'categoria' => 'computo',    'es_periferico' => false, 'formato_ticket' => 'grande',  'lleva_mantenimiento' => true],
            ['prefijo' => 'LAP', 'nombre' => 'Laptop',           'categoria' => 'computo',    'es_periferico' => false, 'formato_ticket' => 'grande',  'lleva_mantenimiento' => true],
            ['prefijo' => 'MON', 'nombre' => 'Monitor',          'categoria' => 'periferico', 'es_periferico' => true,  'formato_ticket' => 'pequeno', 'lleva_mantenimiento' => false],
            ['prefijo' => 'MOU', 'nombre' => 'Mouse',            'categoria' => 'periferico', 'es_periferico' => true,  'formato_ticket' => 'pequeno', 'lleva_mantenimiento' => false],
            ['prefijo' => 'TEC', 'nombre' => 'Teclado',          'categoria' => 'periferico', 'es_periferico' => true,  'formato_ticket' => 'pequeno', 'lleva_mantenimiento' => false],
            ['prefijo' => 'AUR', 'nombre' => 'Auriculares',      'categoria' => 'periferico', 'es_periferico' => true,  'formato_ticket' => 'pequeno', 'lleva_mantenimiento' => false],
            ['prefijo' => 'EST', 'nombre' => 'Estabilizador',    'categoria' => 'energia',    'es_periferico' => false, 'formato_ticket' => 'pequeno', 'lleva_mantenimiento' => false],
            ['prefijo' => 'SUP', 'nombre' => 'Supresor de picos', 'categoria' => 'energia',    'es_periferico' => false, 'formato_ticket' => 'pequeno', 'lleva_mantenimiento' => false],
            ['prefijo' => 'EXT', 'nombre' => 'Extensión',        'categoria' => 'energia',    'es_periferico' => false, 'formato_ticket' => 'pequeno', 'lleva_mantenimiento' => false],
            ['prefijo' => 'CAB', 'nombre' => 'Cable de red',     'categoria' => 'red',        'es_periferico' => false, 'formato_ticket' => 'pequeno', 'lleva_mantenimiento' => false],
            ['prefijo' => 'SWI', 'nombre' => 'Switch',           'categoria' => 'red',        'es_periferico' => false, 'formato_ticket' => 'grande',  'lleva_mantenimiento' => true],
            ['prefijo' => 'APO', 'nombre' => 'Access point',     'categoria' => 'red',        'es_periferico' => false, 'formato_ticket' => 'grande',  'lleva_mantenimiento' => true],
            ['prefijo' => 'ROU', 'nombre' => 'Router',           'categoria' => 'red',        'es_periferico' => false, 'formato_ticket' => 'grande',  'lleva_mantenimiento' => false],
            ['prefijo' => 'CAM', 'nombre' => 'Cámara',           'categoria' => 'red',        'es_periferico' => false, 'formato_ticket' => 'grande',  'lleva_mantenimiento' => false],
            ['prefijo' => 'UPS', 'nombre' => 'UPS',              'categoria' => 'energia',    'es_periferico' => false, 'formato_ticket' => 'grande',  'lleva_mantenimiento' => true],
            ['prefijo' => 'SRV', 'nombre' => 'Servidor',         'categoria' => 'computo',    'es_periferico' => false, 'formato_ticket' => 'grande',  'lleva_mantenimiento' => true],
            ['prefijo' => 'OTR', 'nombre' => 'Otro',             'categoria' => 'otro',       'es_periferico' => false, 'formato_ticket' => 'pequeno', 'lleva_mantenimiento' => false],
        ];

        foreach ($tipos as $tipo) {
            TipoEquipo::query()->updateOrCreate(['prefijo' => $tipo['prefijo']], $tipo);
        }
    }
}
