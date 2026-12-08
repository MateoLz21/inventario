<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Empresa;
use App\Models\Equipo;
use App\Models\TipoEquipo;
use App\Models\User;
use App\Services\EquipoService;
use App\Services\EtiquetaService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EtiquetaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->actingAs(User::query()->first());
        $this->travelTo('2026-03-15 10:00:00');
    }

    public function test_pdf_registers_the_printed_label_and_history(): void
    {
        $equipo = $this->equipoGrande();

        $respuesta = $this->get(route('etiquetas.pdf', ['equipo' => $equipo->id]));

        $respuesta->assertOk();
        $respuesta->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $respuesta->getContent());

        $this->assertDatabaseHas('tickets_impresos', [
            'equipo_id' => $equipo->id,
            'formato' => 'grande',
            'codigo_impreso' => 'IS-LAP-0001',
            'fecha_ticket' => '2026-03-15 00:00:00',
            'fecha_mant_programado' => '2026-04-15 00:00:00',
            'fecha_mant_proximo' => '2026-07-15 00:00:00',
        ]);

        $this->assertDatabaseHas('historial_equipo', [
            'equipo_id' => $equipo->id,
            'evento' => 'ticket',
        ]);
    }

    public function test_small_label_is_recorded_without_maintenance_dates(): void
    {
        $contexto = $this->contexto();
        $pc = $this->equipoGrande($contexto);
        $monitor = app(EquipoService::class)->crear([
            'empresa_id' => $contexto['empresa']->id,
            'tipo_id' => TipoEquipo::query()->where('prefijo', 'MON')->firstOrFail()->id,
            'marca' => 'Dell',
            'modalidad' => 'oficina',
            'condicion' => 'bueno',
            'equipo_padre_id' => $pc->id,
            'fecha_alta' => '2026-01-15',
        ]);

        $this->get(route('etiquetas.pdf', [
            'equipo' => $monitor->id,
            'motivo' => 'Etiqueta deteriorada',
        ]))->assertOk();

        $this->assertDatabaseHas('tickets_impresos', [
            'equipo_id' => $monitor->id,
            'formato' => 'pequeno',
            'codigo_impreso' => 'IS-MON-0001',
            'fecha_ticket' => '2026-03-15 00:00:00',
            'fecha_mant_programado' => null,
            'fecha_mant_proximo' => null,
            'motivo_reimpresion' => 'Etiqueta deteriorada',
        ]);
    }

    public function test_label_status_is_stale_when_the_schedule_changes(): void
    {
        $equipo = $this->equipoGrande();
        $servicio = app(EtiquetaService::class);

        $this->get(route('etiquetas.pdf', ['equipo' => $equipo->id]))->assertOk();

        $this->assertSame('al_dia', $servicio->estado($equipo->fresh())['estado']);

        $programado = $equipo->mantenimientoPendiente()->firstOrFail();
        $programado->update([
            'fecha_programada' => '2026-04-20',
            'fecha_proxima' => '2026-07-20',
        ]);

        $estado = $servicio->estado($equipo->fresh(['tipo', 'mantenimientoPendiente', 'ticketsImpresos']));

        $this->assertSame('desactualizada', $estado['estado']);
    }

    public function test_a4_grids_match_the_planned_capacity(): void
    {
        $servicio = app(EtiquetaService::class);

        $this->assertSame(138, $servicio->grid('pequeno')['total']);
        $this->assertSame(24, $servicio->grid('grande')['total']);
    }

    public function test_start_position_leaves_previous_slots_empty(): void
    {
        $equipo = $this->equipoGrande();
        $servicio = app(EtiquetaService::class);

        $paginas = $servicio->paginar(collect([$equipo]), 'pequeno', 5);

        $this->assertCount(1, $paginas);
        $this->assertCount(138, $paginas[0]['slots']);
        $this->assertNull($paginas[0]['slots'][3]);
        $this->assertSame($equipo->id, $paginas[0]['slots'][4]['equipo']->id);
    }

    public function test_pdf_preview_does_not_register_a_print(): void
    {
        $equipo = $this->equipoGrande();

        $respuesta = $this->get(route('etiquetas.pdf', [
            'equipo' => $equipo->id,
            'preview' => 1,
        ]));

        $respuesta->assertOk();
        $this->assertStringStartsWith('inline;', $respuesta->headers->get('content-disposition'));
        $this->assertDatabaseCount('tickets_impresos', 0);
        $this->assertDatabaseMissing('historial_equipo', ['evento' => 'ticket']);
    }

    public function test_pdf_template_outputs_one_page_per_page_data(): void
    {
        $equipo = $this->equipoGrande();
        $paginas = app(EtiquetaService::class)->paginar(collect([$equipo]), 'grande');

        $dompdf = Pdf::loadView('pdf.etiquetas', ['paginas' => $paginas])
            ->setPaper('a4', 'portrait')
            ->getDomPDF();
        $dompdf->render();

        $this->assertSame(1, $dompdf->getCanvas()->get_page_count());
    }

    public function test_batch_pdf_registers_each_selected_equipment(): void
    {
        $contexto = $this->contexto();
        $pc = $this->equipoGrande($contexto);
        $monitor = app(EquipoService::class)->crear([
            'empresa_id' => $contexto['empresa']->id,
            'tipo_id' => TipoEquipo::query()->where('prefijo', 'MON')->firstOrFail()->id,
            'marca' => 'Dell',
            'modalidad' => 'oficina',
            'condicion' => 'bueno',
            'equipo_padre_id' => $pc->id,
            'fecha_alta' => '2026-01-15',
        ]);

        $this->get(route('etiquetas.pdf', [
            'equipos' => [$pc->id, $monitor->id],
            'formato' => 'auto',
            'inicio' => 3,
        ]))->assertOk();

        $this->assertDatabaseCount('tickets_impresos', 2);
        $this->assertDatabaseHas('tickets_impresos', ['equipo_id' => $pc->id, 'formato' => 'grande']);
        $this->assertDatabaseHas('tickets_impresos', ['equipo_id' => $monitor->id, 'formato' => 'pequeno']);
    }

    public function test_label_page_renders_native_form_field_names(): void
    {
        $equipo = $this->equipoGrande();

        $this->get(route('etiquetas.index', ['equipo' => $equipo->id]))
            ->assertOk()
            ->assertSee('name="equipos[]"', false)
            ->assertSee('name="formato"', false)
            ->assertSee('name="inicio"', false)
            ->assertSee('name="motivo"', false);
    }

    public function test_label_page_shows_outdated_equipment(): void
    {
        $equipo = $this->equipoGrande();
        $this->get(route('etiquetas.pdf', ['equipo' => $equipo->id]))->assertOk();

        $equipo->mantenimientoPendiente()->firstOrFail()->update([
            'fecha_programada' => '2026-04-20',
            'fecha_proxima' => '2026-07-20',
        ]);

        $this->get(route('etiquetas.index'))
            ->assertOk()
            ->assertSee('Desactualizadas')
            ->assertSee('IS-LAP-0001');
    }

    private function equipoGrande(?array $contexto = null): Equipo
    {
        $contexto ??= $this->contexto();

        return app(EquipoService::class)->crear([
            'empresa_id' => $contexto['empresa']->id,
            'tipo_id' => $contexto['laptop']->id,
            'marca' => 'Lenovo',
            'modelo' => 'ThinkPad T14',
            'modalidad' => 'remoto',
            'condicion' => 'bueno',
            'area_id' => $contexto['area']->id,
            'lleva_mantenimiento' => true,
            'frecuencia_meses' => 3,
            'fecha_alta' => '2026-01-15',
        ]);
    }

    private function contexto(): array
    {
        $empresa = Empresa::query()->where('siglas', 'IS')->firstOrFail();

        $area = Area::query()->firstOrCreate([
            'empresa_id' => $empresa->id,
            'nombre' => 'Sistemas',
        ], [
            'activo' => true,
        ]);

        return [
            'empresa' => $empresa,
            'area' => $area,
            'laptop' => TipoEquipo::query()->where('prefijo', 'LAP')->firstOrFail(),
        ];
    }
}
