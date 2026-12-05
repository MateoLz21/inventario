<?php

namespace Database\Seeders;

use App\Models\TareaCatalogo;
use Illuminate\Database\Seeder;

class TareaCatalogoSeeder extends Seeder
{
    public function run(): void
    {
        $tareas = [
            'Limpieza interna',
            'Cambio de pasta térmica',
            'Actualización de sistema',
            'Revisión de batería',
            'Revisión de hardware',
            'Revisión de red',
        ];

        foreach ($tareas as $tarea) {
            TareaCatalogo::query()->updateOrCreate(['nombre' => $tarea], ['activo' => true]);
        }
    }
}
