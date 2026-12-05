<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            EmpresaSeeder::class,
            TipoEquipoSeeder::class,
            ReglaMantenimientoSeeder::class,
            TareaCatalogoSeeder::class,
            ConfiguracionSeeder::class,
            AdminUserSeeder::class,
        ]);
    }
}
