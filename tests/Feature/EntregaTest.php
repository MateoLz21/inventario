<?php

namespace Tests\Feature;

use App\Exports\ActaMovimientoExport;
use App\Livewire\Entregas\Index as EntregasIndex;
use App\Models\Area;
use App\Models\Asignacion;
use App\Models\Empleado;
use App\Models\Empresa;
use App\Models\Equipo;
use App\Models\TipoEquipo;
use App\Models\Ubicacion;
use App\Models\User;
use App\Services\EquipoService;
use App\Services\MovimientoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class EntregaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->actingAs(User::query()->firstOrFail());
        $this->travelTo('2026-03-15 10:00:00');
    }

    public function test_delivery_creates_movement_assignment_and_history(): void
    {
        $contexto = $this->contexto();
        $equipo = $this->equipo($contexto, 'LAP');

        $movimiento = app(MovimientoService::class)->entregar([
            'empleado_id' => $contexto['empleado']->id,
            'equipo_ids' => [$equipo->id],
            'fecha' => '2026-03-15',
            'observaciones' => 'Entrega inicial.',
        ]);

        $this->assertSame('ENT-IS-2026-0001', $movimiento->folio);
        $this->assertSame('entrega', $movimiento->tipo);
        $this->assertFalse($movimiento->acta_firmada);
        $this->assertDatabaseHas('movimientos', [
            'id' => $movimiento->id,
            'empleado_id' => $contexto['empleado']->id,
            'empresa_id' => $contexto['empresa']->id,
            'observaciones' => 'Entrega inicial.',
        ]);

        $equipo->refresh();
        $this->assertSame($contexto['empleado']->id, $equipo->responsable_id);
        $this->assertSame('asignado', $equipo->estado);

        $this->assertDatabaseHas('asignaciones', [
            'equipo_id' => $equipo->id,
            'empleado_id' => $contexto['empleado']->id,
            'movimiento_entrega_id' => $movimiento->id,
            'movimiento_devolucion_id' => null,
            'fecha_entrega' => '2026-03-15 00:00:00',
        ]);

        $this->assertDatabaseHas('movimiento_detalle', [
            'movimiento_id' => $movimiento->id,
            'equipo_id' => $equipo->id,
            'condicion' => 'bueno',
        ]);

        $this->assertDatabaseHas('historial_equipo', [
            'equipo_id' => $equipo->id,
            'evento' => 'entrega',
            'detalle' => 'Entregado a Ana Torres con el acta ENT-IS-2026-0001.',
        ]);
    }

    public function test_delivery_rejects_equipment_already_assigned_and_reports_responsible(): void
    {
        $contexto = $this->contexto();
        $equipo = $this->equipo($contexto, 'LAP');

        app(MovimientoService::class)->entregar([
            'empleado_id' => $contexto['empleado']->id,
            'equipo_ids' => [$equipo->id],
        ]);

        try {
            app(MovimientoService::class)->entregar([
                'empleado_id' => $contexto['empleado2']->id,
                'equipo_ids' => [$equipo->id],
            ]);

            $this->fail('La entrega debió rechazarse.');
        } catch (ValidationException $excepcion) {
            $this->assertStringContainsString('Ana Torres', $excepcion->errors()['equipo_ids'][0]);
        }
    }

    public function test_delivery_rejects_discarded_equipment(): void
    {
        $contexto = $this->contexto();
        $equipo = $this->equipo($contexto, 'LAP');

        app(EquipoService::class)->darDeBaja($equipo, 'Equipo obsoleto.');

        $this->expectException(ValidationException::class);

        app(MovimientoService::class)->entregar([
            'empleado_id' => $contexto['empleado']->id,
            'equipo_ids' => [$equipo->id],
        ]);
    }

    public function test_return_closes_assignment_and_records_condition(): void
    {
        $contexto = $this->contexto();
        $equipo = $this->equipo($contexto, 'LAP');

        $entrega = app(MovimientoService::class)->entregar([
            'empleado_id' => $contexto['empleado']->id,
            'equipo_ids' => [$equipo->id],
        ]);

        $devolucion = app(MovimientoService::class)->devolver([
            'empleado_id' => $contexto['empleado']->id,
            'equipo_ids' => [$equipo->id],
            'condiciones' => [$equipo->id => 'con_defecto'],
            'notas' => [$equipo->id => 'Rayón en la tapa.'],
            'acepta_defecto' => true,
        ]);

        $this->assertSame('DEV-IS-2026-0001', $devolucion->folio);

        $asignacion = Asignacion::query()->where('equipo_id', $equipo->id)->firstOrFail();
        $this->assertSame($devolucion->id, $asignacion->movimiento_devolucion_id);
        $this->assertSame('2026-03-15', $asignacion->fecha_devolucion->toDateString());
        $this->assertTrue($asignacion->acepta_defecto);
        $this->assertSame('Rayón en la tapa.', $asignacion->nota_condicion);

        $equipo->refresh();
        $this->assertNull($equipo->responsable_id);
        $this->assertSame('en_almacen', $equipo->estado);
        $this->assertSame('con_defecto', $equipo->condicion);
        $this->assertSame('Rayón en la tapa.', $equipo->descripcion_defecto);

        $this->assertDatabaseHas('movimiento_detalle', [
            'movimiento_id' => $devolucion->id,
            'equipo_id' => $equipo->id,
            'condicion' => 'con_defecto',
        ]);
        $this->assertDatabaseHas('historial_equipo', [
            'equipo_id' => $equipo->id,
            'evento' => 'devolucion',
            'detalle' => 'Devuelto por Ana Torres. Condición: Con defecto. Acta DEV-IS-2026-0001.',
        ]);
        $this->assertDatabaseHas('movimientos', [
            'id' => $entrega->id,
            'tipo' => 'entrega',
        ]);
    }

    public function test_signing_records_date_and_acceptance_notes(): void
    {
        $contexto = $this->contexto();
        $equipo = $this->equipo($contexto, 'LAP');
        $movimiento = app(MovimientoService::class)->entregar([
            'empleado_id' => $contexto['empleado']->id,
            'equipo_ids' => [$equipo->id],
        ]);

        $firmado = app(MovimientoService::class)->firmar($movimiento, [
            'fecha_firma' => '2026-03-15',
            'observaciones_firma' => 'El empleado acepta el equipo con marcas de uso.',
        ]);

        $this->assertTrue($firmado->acta_firmada);
        $this->assertSame('2026-03-15', $firmado->fecha_firma->toDateString());
        $this->assertSame('El empleado acepta el equipo con marcas de uso.', $firmado->observaciones_firma);
    }

    public function test_signature_form_records_acceptance_notes_from_the_page(): void
    {
        $contexto = $this->contexto();
        $equipo = $this->equipo($contexto, 'LAP');
        $movimiento = app(MovimientoService::class)->entregar([
            'empleado_id' => $contexto['empleado']->id,
            'equipo_ids' => [$equipo->id],
        ]);

        Livewire::test(EntregasIndex::class)
            ->call('abrirFirma', $movimiento->id)
            ->assertSee('Observaciones al aceptar')
            ->set('fechaFirma', '2026-03-15')
            ->set('observacionesFirma', 'Acepta con marcas de uso.')
            ->call('guardarFirma')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('movimientos', [
            'id' => $movimiento->id,
            'acta_firmada' => true,
            'observaciones_firma' => 'Acepta con marcas de uso.',
        ]);
    }

    public function test_transfer_changes_company_and_code_and_keeps_previous_code_in_history(): void
    {
        $contexto = $this->contexto();
        $equipo = $this->equipo($contexto, 'LAP');

        $transferencia = app(MovimientoService::class)->transferir([
            'empresa_id' => $contexto['empresa']->id,
            'empresa_destino_id' => $contexto['destino']->id,
            'equipo_ids' => [$equipo->id],
            'fecha' => '2026-03-15',
        ]);

        $this->assertSame('TRF-IS-2026-0001', $transferencia->folio);
        $this->assertSame('transferencia', $transferencia->tipo);
        $this->assertSame($contexto['destino']->id, $transferencia->empresa_destino_id);

        $equipo->refresh();
        $this->assertSame($contexto['destino']->id, $equipo->empresa_id);
        $this->assertSame('AL-LAP-0001', $equipo->codigo);
        $this->assertNull($equipo->responsable_id);

        $this->assertDatabaseHas('equipo_codigos', [
            'equipo_id' => $equipo->id,
            'codigo' => 'IS-LAP-0001',
            'vigente_hasta' => '2026-03-15 00:00:00',
        ]);
        $this->assertDatabaseHas('equipo_codigos', [
            'equipo_id' => $equipo->id,
            'codigo' => 'AL-LAP-0001',
            'motivo' => 'transferencia',
        ]);
        $this->assertDatabaseHas('movimiento_detalle', [
            'movimiento_id' => $transferencia->id,
            'equipo_id' => $equipo->id,
            'codigo_anterior' => 'IS-LAP-0001',
            'codigo_nuevo' => 'AL-LAP-0001',
        ]);
        $this->assertDatabaseHas('historial_equipo', [
            'equipo_id' => $equipo->id,
            'evento' => 'transferencia',
        ]);
    }

    public function test_transfer_can_include_assigned_computer_with_linked_peripherals(): void
    {
        $contexto = $this->contexto();
        $pc = $this->equipo($contexto, 'PC');
        $monitor = $this->equipo($contexto, 'MON', $pc);
        $servicio = app(MovimientoService::class);

        $entrega = $servicio->entregar([
            'empleado_id' => $contexto['empleado']->id,
            'equipo_ids' => [$pc->id, $monitor->id],
        ]);

        $transferencia = $servicio->transferir([
            'empresa_id' => $contexto['empresa']->id,
            'empresa_destino_id' => $contexto['destino']->id,
            'equipo_ids' => [$pc->id],
            'incluir_perifericos' => true,
        ]);

        $pc->refresh();
        $monitor->refresh();

        $this->assertSame($contexto['destino']->id, $pc->empresa_id);
        $this->assertSame($contexto['destino']->id, $monitor->empresa_id);
        $this->assertSame('AL-PC-0001', $pc->codigo);
        $this->assertSame('AL-MON-0001', $monitor->codigo);
        $this->assertSame($pc->id, $monitor->equipo_padre_id);
        $this->assertSame(2, $transferencia->detalles()->count());
        $this->assertSame(0, Asignacion::query()->abiertas()->count());
        $this->assertDatabaseHas('movimientos', [
            'id' => $entrega->id,
            'tipo' => 'entrega',
        ]);
        $this->assertDatabaseHas('asignaciones', [
            'equipo_id' => $monitor->id,
            'movimiento_devolucion_id' => $transferencia->id,
        ]);
    }

    public function test_transfer_of_a_computer_alone_detaches_linked_peripherals(): void
    {
        $contexto = $this->contexto();
        $pc = $this->equipo($contexto, 'PC');
        $monitor = $this->equipo($contexto, 'MON', $pc);

        app(MovimientoService::class)->transferir([
            'empresa_id' => $contexto['empresa']->id,
            'empresa_destino_id' => $contexto['destino']->id,
            'equipo_ids' => [$pc->id],
        ]);

        $monitor->refresh();

        $this->assertNull($monitor->equipo_padre_id);
        $this->assertSame($contexto['empresa']->id, $monitor->empresa_id);
        $this->assertSame('IS-MON-0001', $monitor->codigo);
    }

    public function test_acta_excel_downloads(): void
    {
        $contexto = $this->contexto();
        $equipo = $this->equipo($contexto, 'LAP');
        $movimiento = app(MovimientoService::class)->entregar([
            'empleado_id' => $contexto['empleado']->id,
            'equipo_ids' => [$equipo->id],
        ]);

        $respuesta = $this->get(route('entregas.acta', $movimiento));

        $respuesta->assertOk();
        $this->assertStringContainsString('spreadsheetml', $respuesta->headers->get('content-type'));
        $this->assertStringContainsString($movimiento->folio, $respuesta->headers->get('content-disposition'));
    }

    public function test_acta_excel_centers_the_header_and_reserves_a_two_by_two_logo_area(): void
    {
        $contexto = $this->contexto();
        $equipo = $this->equipo($contexto, 'LAP');
        $movimiento = app(MovimientoService::class)->entregar([
            'empleado_id' => $contexto['empleado']->id,
            'equipo_ids' => [$equipo->id],
        ]);

        $ruta = tempnam(sys_get_temp_dir(), 'acta-').'.xlsx';
        file_put_contents($ruta, Excel::raw(new ActaMovimientoExport($movimiento), \Maatwebsite\Excel\Excel::XLSX));

        try {
            $hoja = IOFactory::load($ruta)->getActiveSheet();
        } finally {
            @unlink($ruta);
        }

        $this->assertArrayHasKey('A1:B2', $hoja->getMergeCells());
        $this->assertSame('center', $hoja->getStyle('C1')->getAlignment()->getHorizontal());
        $this->assertSame('center', $hoja->getStyle('A4')->getAlignment()->getHorizontal());
        $this->assertSame('center', $hoja->getStyle('G6')->getAlignment()->getHorizontal());
    }

    public function test_delivery_assistant_registers_a_delivery_from_the_page(): void
    {
        $contexto = $this->contexto();
        $equipo = $this->equipo($contexto, 'LAP');

        Livewire::test(EntregasIndex::class)
            ->call('abrirNueva', 'entrega')
            ->set('empresaId', (string) $contexto['empresa']->id)
            ->set('empleadoId', (string) $contexto['empleado']->id)
            ->set('fecha', '2026-03-15')
            ->call('siguiente')
            ->set('equipoIds', [$equipo->id])
            ->call('siguiente')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('movimientos', [
            'tipo' => 'entrega',
            'empleado_id' => $contexto['empleado']->id,
        ]);
        $this->assertDatabaseHas('asignaciones', [
            'equipo_id' => $equipo->id,
            'empleado_id' => $contexto['empleado']->id,
        ]);
    }

    public function test_return_assistant_closes_the_assignment_from_the_page(): void
    {
        $contexto = $this->contexto();
        $equipo = $this->equipo($contexto, 'LAP');
        app(MovimientoService::class)->entregar([
            'empleado_id' => $contexto['empleado']->id,
            'equipo_ids' => [$equipo->id],
        ]);

        Livewire::test(EntregasIndex::class)
            ->call('iniciarDevolucionEmpleado', $contexto['empleado']->id)
            ->set('equipoIds', [$equipo->id])
            ->set('condiciones.'.$equipo->id, 'con_defecto')
            ->call('siguiente')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('asignaciones', [
            'equipo_id' => $equipo->id,
            'empleado_id' => $contexto['empleado']->id,
            'acepta_defecto' => false,
        ]);
        $this->assertDatabaseHas('equipos', [
            'id' => $equipo->id,
            'estado' => 'en_almacen',
            'condicion' => 'con_defecto',
        ]);
    }

    public function test_transfer_assistant_changes_the_company_from_the_page(): void
    {
        $contexto = $this->contexto();
        $equipo = $this->equipo($contexto, 'LAP');

        Livewire::test(EntregasIndex::class)
            ->call('abrirNueva', 'transferencia')
            ->set('empresaId', (string) $contexto['empresa']->id)
            ->set('empresaDestinoId', (string) $contexto['destino']->id)
            ->call('siguiente')
            ->set('equipoIds', [$equipo->id])
            ->call('siguiente')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('equipos', [
            'id' => $equipo->id,
            'empresa_id' => $contexto['destino']->id,
            'codigo' => 'AL-LAP-0001',
        ]);
    }

    public function test_movement_page_shows_folio_and_open_assignment(): void
    {
        $contexto = $this->contexto();
        $equipo = $this->equipo($contexto, 'LAP');
        $movimiento = app(MovimientoService::class)->entregar([
            'empleado_id' => $contexto['empleado']->id,
            'equipo_ids' => [$equipo->id],
        ]);

        $this->get(route('entregas.index'))
            ->assertOk()
            ->assertSee($movimiento->folio)
            ->assertSee($equipo->codigo)
            ->assertSee('Ana Torres')
            ->assertSee('Registrar firma');
    }

    private function contexto(): array
    {
        $empresa = Empresa::query()->where('siglas', 'IS')->firstOrFail();
        $destino = Empresa::query()->where('siglas', 'AL')->firstOrFail();

        $area = Area::query()->firstOrCreate([
            'empresa_id' => $empresa->id,
            'nombre' => 'Sistemas',
        ], ['activo' => true]);

        $ubicacion = Ubicacion::query()->firstOrCreate([
            'empresa_id' => $empresa->id,
            'nombre' => 'Oficina principal',
        ], [
            'tipo' => 'oficina',
            'activo' => true,
        ]);

        $empleado = Empleado::query()->create([
            'empresa_id' => $empresa->id,
            'area_id' => $area->id,
            'nombres' => 'Ana Torres',
            'documento' => 'DNI-001',
            'activo' => true,
        ]);

        $empleado2 = Empleado::query()->create([
            'empresa_id' => $empresa->id,
            'area_id' => $area->id,
            'nombres' => 'Luis Paredes',
            'documento' => 'DNI-002',
            'activo' => true,
        ]);

        return [
            'empresa' => $empresa,
            'destino' => $destino,
            'area' => $area,
            'ubicacion' => $ubicacion,
            'empleado' => $empleado,
            'empleado2' => $empleado2,
        ];
    }

    private function equipo(array $contexto, string $prefijo, ?Equipo $padre = null): Equipo
    {
        $tipo = TipoEquipo::query()->where('prefijo', $prefijo)->firstOrFail();

        return app(EquipoService::class)->crear([
            'empresa_id' => $contexto['empresa']->id,
            'tipo_id' => $tipo->id,
            'marca' => 'Marca '.$prefijo,
            'modelo' => 'Modelo '.$prefijo,
            'modalidad' => 'oficina',
            'condicion' => 'bueno',
            'area_id' => $contexto['area']->id,
            'ubicacion_id' => $contexto['ubicacion']->id,
            'equipo_padre_id' => $padre?->id,
            'fecha_alta' => '2026-01-15',
        ]);
    }
}
