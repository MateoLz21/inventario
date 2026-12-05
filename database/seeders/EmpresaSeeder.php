<?php

namespace Database\Seeders;

use App\Models\Empresa;
use Illuminate\Database\Seeder;

class EmpresaSeeder extends Seeder
{
    public function run(): void
    {
        $empresas = [
            ['nombre' => 'ISOS GROUP', 'siglas' => 'IS', 'razon_social' => 'ISOS GROUP SAC'],
            ['nombre' => 'ALLINQODE', 'siglas' => 'AL', 'razon_social' => 'ALLINQODE SAC'],
            ['nombre' => 'ISOS INGENIERIA', 'siglas' => 'IN', 'razon_social' => 'ISOS INGENIERIA SAC'],
        ];

        foreach ($empresas as $empresa) {
            Empresa::query()->updateOrCreate(
                ['siglas' => $empresa['siglas']],
                [...$empresa, 'activo' => true]
            );
        }
    }
}
