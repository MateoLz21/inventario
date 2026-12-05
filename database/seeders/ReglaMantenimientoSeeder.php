<?php

namespace Database\Seeders;

use App\Models\ReglaMantenimiento;
use App\Models\TipoEquipo;
use Illuminate\Database\Seeder;

class ReglaMantenimientoSeeder extends Seeder
{
    public function run(): void
    {
        $frecuencias = [
            'PC' => ['oficina' => 3, 'remoto' => 4, 'almacen' => 3],
            'LAP' => ['oficina' => 3, 'remoto' => 4, 'almacen' => 3],
            'SRV' => ['oficina' => 3, 'remoto' => 3, 'almacen' => 3],
            'UPS' => ['oficina' => 6, 'remoto' => 6, 'almacen' => 6],
            'SWI' => ['oficina' => 6, 'remoto' => 6, 'almacen' => 6],
            'APO' => ['oficina' => 6, 'remoto' => 6, 'almacen' => 6],
            'ROU' => ['oficina' => 6, 'remoto' => 6, 'almacen' => 6],
            'CAM' => ['oficina' => 6, 'remoto' => 6, 'almacen' => 6],
            'EST' => ['oficina' => 6, 'remoto' => 6, 'almacen' => 6],
        ];

        foreach ($frecuencias as $prefijo => $modalidades) {
            $tipo = TipoEquipo::query()->where('prefijo', $prefijo)->first();

            if (! $tipo) {
                continue;
            }

            foreach ($modalidades as $modalidad => $meses) {
                ReglaMantenimiento::query()->updateOrCreate(
                    ['tipo_id' => $tipo->id, 'modalidad' => $modalidad],
                    ['frecuencia_meses' => $meses]
                );
            }
        }
    }
}
