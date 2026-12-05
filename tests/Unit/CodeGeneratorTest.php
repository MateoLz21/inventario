<?php

namespace Tests\Unit;

use App\Models\Empresa;
use App\Models\TipoEquipo;
use App\Services\CodeGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CodeGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_codes_are_sequential_per_company_and_type(): void
    {
        $this->seed();

        $isos = Empresa::query()->where('siglas', 'IS')->firstOrFail();
        $allinqode = Empresa::query()->where('siglas', 'AL')->firstOrFail();
        $laptop = TipoEquipo::query()->where('prefijo', 'LAP')->firstOrFail();
        $monitor = TipoEquipo::query()->where('prefijo', 'MON')->firstOrFail();

        $generador = app(CodeGenerator::class);

        $this->assertSame('IS-LAP-0001', $generador->generar($isos, $laptop));
        $this->assertSame('IS-LAP-0002', $generador->generar($isos, $laptop));
        $this->assertSame('IS-MON-0001', $generador->generar($isos, $monitor));
        $this->assertSame('AL-LAP-0001', $generador->generar($allinqode, $laptop));
        $this->assertSame('AL-LAP-0002', $generador->generar($allinqode, $laptop));

        $this->assertDatabaseHas('secuencias_codigo', [
            'empresa_id' => $isos->id,
            'tipo_id' => $laptop->id,
            'ultimo_numero' => 2,
        ]);
    }
}
