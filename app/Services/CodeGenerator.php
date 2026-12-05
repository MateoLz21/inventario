<?php

namespace App\Services;

use App\Models\Empresa;
use App\Models\TipoEquipo;
use Illuminate\Support\Facades\DB;

class CodeGenerator
{
    public function generar(Empresa $empresa, TipoEquipo $tipo): string
    {
        return DB::transaction(function () use ($empresa, $tipo) {
            $secuencia = DB::table('secuencias_codigo')
                ->where('empresa_id', $empresa->id)
                ->where('tipo_id', $tipo->id)
                ->lockForUpdate()
                ->first();

            if (! $secuencia) {
                $numero = 1;

                DB::table('secuencias_codigo')->insert([
                    'empresa_id' => $empresa->id,
                    'tipo_id' => $tipo->id,
                    'ultimo_numero' => $numero,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $numero = ((int) $secuencia->ultimo_numero) + 1;

                DB::table('secuencias_codigo')
                    ->where('empresa_id', $empresa->id)
                    ->where('tipo_id', $tipo->id)
                    ->update([
                        'ultimo_numero' => $numero,
                        'updated_at' => now(),
                    ]);
            }

            return sprintf(
                '%s-%s-%04d',
                strtoupper($empresa->siglas),
                strtoupper($tipo->prefijo),
                $numero
            );
        });
    }
}
