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
            $secuencia = $this->bloquearSecuencia($empresa, $tipo);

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

            return $this->formatear($empresa, $tipo, $numero);
        });
    }

    public function asegurar(Empresa $empresa, TipoEquipo $tipo, int $numero): void
    {
        if ($numero < 1) {
            return;
        }

        DB::transaction(function () use ($empresa, $tipo, $numero) {
            $secuencia = $this->bloquearSecuencia($empresa, $tipo);

            if (! $secuencia) {
                DB::table('secuencias_codigo')->insert([
                    'empresa_id' => $empresa->id,
                    'tipo_id' => $tipo->id,
                    'ultimo_numero' => $numero,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return;
            }

            if ((int) $secuencia->ultimo_numero < $numero) {
                DB::table('secuencias_codigo')
                    ->where('empresa_id', $empresa->id)
                    ->where('tipo_id', $tipo->id)
                    ->update([
                        'ultimo_numero' => $numero,
                        'updated_at' => now(),
                    ]);
            }
        });
    }

    public function formatear(Empresa $empresa, TipoEquipo $tipo, int $numero): string
    {
        return sprintf(
            '%s-%s-%04d',
            strtoupper($empresa->siglas),
            strtoupper($tipo->prefijo),
            $numero
        );
    }

    private function bloquearSecuencia(Empresa $empresa, TipoEquipo $tipo): ?object
    {
        return DB::table('secuencias_codigo')
            ->where('empresa_id', $empresa->id)
            ->where('tipo_id', $tipo->id)
            ->lockForUpdate()
            ->first();
    }
}
