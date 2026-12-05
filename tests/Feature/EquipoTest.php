<?php

namespace Tests\Feature;

use App\Livewire\Equipos\FormularioEquipo;
use App\Livewire\Equipos\ImportarEquipos;
use App\Models\Area;
use App\Models\Empleado;
use App\Models\Empresa;
use App\Models\MantenimientoProgramado;
use App\Models\TipoEquipo;
use App\Models\Ubicacion;
use App\Models\User;
use App\Services\EquipoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class EquipoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->actingAs(User::query()->first());
    }

    public function test_equipment_is_created_with_automatic_code_and_maintenance_schedule(): void
    {
        $contexto = $this->contexto();

        $equipo = app(EquipoService::class)->crear([
            'empresa_id' => $contexto['empresa']->id,
            'tipo_id' => $contexto['laptop']->id,
            'marca' => 'Lenovo',
            'modelo' => 'ThinkPad T14',
            'serie' => 'SN-TEST-001',
            'modalidad' => 'remoto',
            'condicion' => 'bueno',
            'area_id' => $contexto['area']->id,
            'ubicacion_id' => $contexto['ubicacion']->id,
            'responsable_id' => $contexto['empleado']->id,
            'lleva_mantenimiento' => true,
            'frecuencia_meses' => 4,
            'fecha_alta' => '2026-01-15',
        ]);

        $this->assertSame('IS-LAP-0001', $equipo->codigo);
        $this->assertSame('asignado', $equipo->estado);

        $this->assertDatabaseHas('equipos', [
            'id' => $equipo->id,
            'codigo' => 'IS-LAP-0001',
            'responsable_id' => $contexto['empleado']->id,
        ]);

        $this->assertDatabaseHas('equipo_codigos', [
            'equipo_id' => $equipo->id,
            'codigo' => 'IS-LAP-0001',
            'motivo' => 'alta',
        ]);

        $this->assertDatabaseHas('historial_equipo', [
            'equipo_id' => $equipo->id,
            'evento' => 'alta',
        ]);

        $programado = MantenimientoProgramado::query()->where('equipo_id', $equipo->id)->firstOrFail();

        $this->assertSame(4, $programado->frecuencia_meses);
        $this->assertSame('2026-05-15', $programado->fecha_programada->toDateString());
        $this->assertSame('2026-09-15', $programado->fecha_proxima->toDateString());
    }

    public function test_peripheral_inherits_responsible_area_and_location_from_its_parent(): void
    {
        $contexto = $this->contexto();

        $pc = app(EquipoService::class)->crear([
            'empresa_id' => $contexto['empresa']->id,
            'tipo_id' => $contexto['pc']->id,
            'marca' => 'HP',
            'modalidad' => 'oficina',
            'condicion' => 'bueno',
            'area_id' => $contexto['area']->id,
            'ubicacion_id' => $contexto['ubicacion']->id,
            'responsable_id' => $contexto['empleado']->id,
            'lleva_mantenimiento' => true,
            'fecha_alta' => '2026-01-10',
        ]);

        $monitor = app(EquipoService::class)->crear([
            'empresa_id' => $contexto['empresa']->id,
            'tipo_id' => $contexto['monitor']->id,
            'marca' => 'Dell',
            'modalidad' => 'oficina',
            'condicion' => 'bueno',
            'equipo_padre_id' => $pc->id,
            'lleva_mantenimiento' => true,
            'frecuencia_meses' => 3,
            'fecha_alta' => '2026-01-10',
        ]);

        $this->assertSame($pc->id, $monitor->equipo_padre_id);
        $this->assertSame($contexto['empleado']->id, $monitor->responsable_id);
        $this->assertSame($contexto['area']->id, $monitor->area_id);
        $this->assertSame($contexto['ubicacion']->id, $monitor->ubicacion_id);
        $this->assertFalse($monitor->lleva_mantenimiento);
        $this->assertNull($monitor->frecuencia_meses);
        $this->assertSame('asignado', $monitor->estado);
        $this->assertDatabaseMissing('mantenimientos_programados', ['equipo_id' => $monitor->id]);
    }

    public function test_parent_assignment_changes_propagate_to_peripherals(): void
    {
        $contexto = $this->contexto();

        $pc = app(EquipoService::class)->crear([
            'empresa_id' => $contexto['empresa']->id,
            'tipo_id' => $contexto['pc']->id,
            'marca' => 'HP',
            'modalidad' => 'oficina',
            'condicion' => 'bueno',
            'area_id' => $contexto['area']->id,
            'ubicacion_id' => $contexto['ubicacion']->id,
            'responsable_id' => $contexto['empleado']->id,
            'lleva_mantenimiento' => true,
            'frecuencia_meses' => 3,
            'fecha_alta' => '2026-01-10',
        ]);

        $monitor = app(EquipoService::class)->crear([
            'empresa_id' => $contexto['empresa']->id,
            'tipo_id' => $contexto['monitor']->id,
            'marca' => 'Dell',
            'modalidad' => 'oficina',
            'condicion' => 'bueno',
            'equipo_padre_id' => $pc->id,
            'fecha_alta' => '2026-01-10',
        ]);

        $nuevoResponsable = Empleado::query()->create([
            'empresa_id' => $contexto['empresa']->id,
            'area_id' => $contexto['area']->id,
            'nombres' => 'Luis Paredes',
            'activo' => true,
        ]);

        app(EquipoService::class)->actualizar($pc, [
            'marca' => 'HP',
            'modalidad' => 'oficina',
            'condicion' => 'bueno',
            'area_id' => $contexto['area']->id,
            'ubicacion_id' => $contexto['ubicacion']->id,
            'responsable_id' => $nuevoResponsable->id,
            'lleva_mantenimiento' => true,
            'frecuencia_meses' => 3,
            'fecha_alta' => '2026-01-10',
        ]);

        $monitor->refresh();

        $this->assertSame($nuevoResponsable->id, $monitor->responsable_id);
        $this->assertSame('asignado', $monitor->estado);
        $this->assertDatabaseHas('historial_equipo', [
            'equipo_id' => $pc->id,
            'evento' => 'entrega',
            'detalle' => 'Reasignado de Ana Torres a Luis Paredes.',
        ]);
        $this->assertDatabaseHas('historial_equipo', [
            'equipo_id' => $monitor->id,
            'evento' => 'edicion',
        ]);
    }

    public function test_peripheral_assigned_to_person_requires_a_parent(): void
    {
        $contexto = $this->contexto();

        $this->expectException(ValidationException::class);

        app(EquipoService::class)->crear([
            'empresa_id' => $contexto['empresa']->id,
            'tipo_id' => $contexto['monitor']->id,
            'marca' => 'Dell',
            'modalidad' => 'oficina',
            'condicion' => 'bueno',
            'responsable_id' => $contexto['empleado']->id,
            'fecha_alta' => '2026-01-10',
        ]);
    }

    public function test_create_form_registers_equipment(): void
    {
        $contexto = $this->contexto();

        Livewire::test(FormularioEquipo::class)
            ->set('empresaId', (string) $contexto['empresa']->id)
            ->set('tipoId', (string) $contexto['laptop']->id)
            ->set('marca', 'Dell')
            ->set('modelo', 'Latitude 5440')
            ->set('serie', 'FORM-001')
            ->set('modalidad', 'remoto')
            ->set('fechaAlta', '2026-02-01')
            ->set('llevaMantenimiento', true)
            ->set('frecuenciaMeses', '4')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('equipos', [
            'marca' => 'Dell',
            'modelo' => 'Latitude 5440',
            'modalidad' => 'remoto',
            'codigo' => 'IS-LAP-0001',
        ]);
    }

    public function test_duplicate_series_is_rejected_on_create(): void
    {
        $contexto = $this->contexto();

        app(EquipoService::class)->crear([
            'empresa_id' => $contexto['empresa']->id,
            'tipo_id' => $contexto['laptop']->id,
            'serie' => 'SERIE-UNICA',
            'modalidad' => 'oficina',
            'condicion' => 'bueno',
            'fecha_alta' => '2026-01-10',
        ]);

        Livewire::test(FormularioEquipo::class)
            ->set('empresaId', (string) $contexto['empresa']->id)
            ->set('tipoId', (string) $contexto['laptop']->id)
            ->set('serie', 'serie-unica')
            ->set('fechaAlta', '2026-02-01')
            ->call('guardar')
            ->assertHasErrors(['serie']);
    }

    public function test_form_shows_parent_error_for_peripheral_assigned_to_person(): void
    {
        $contexto = $this->contexto();

        Livewire::test(FormularioEquipo::class)
            ->set('empresaId', (string) $contexto['empresa']->id)
            ->set('tipoId', (string) $contexto['monitor']->id)
            ->set('responsableId', (string) $contexto['empleado']->id)
            ->set('fechaAlta', '2026-02-01')
            ->call('guardar')
            ->assertHasErrors(['equipoPadreId']);
    }

    public function test_equipment_pages_render(): void
    {
        $contexto = $this->contexto();

        $equipo = app(EquipoService::class)->crear([
            'empresa_id' => $contexto['empresa']->id,
            'tipo_id' => $contexto['laptop']->id,
            'marca' => 'Lenovo',
            'modalidad' => 'oficina',
            'condicion' => 'bueno',
            'fecha_alta' => '2026-01-10',
        ]);

        $this->get(route('equipos.index'))->assertOk()->assertSee($equipo->codigo)->assertSee('Puesto de trabajo');
        $this->get(route('equipos.show', $equipo))->assertOk()->assertSee($equipo->codigo);
        $this->get(route('equipos.edit', $equipo))->assertOk()->assertSee('Guardar cambios');
        $this->get(route('equipos.export'))->assertOk();
        $this->get(route('equipos.plantilla'))->assertOk();
    }

    public function test_import_previews_and_creates_equipment_from_csv(): void
    {
        $contexto = $this->contexto();

        $csv = implode("\n", [
            'Empresa,Tipo,Marca,Modelo,Serie,Modalidad,Condicion,Area,Ubicacion,Responsable,Lleva mantenimiento,Frecuencia meses,Fecha alta',
            'ISOS GROUP,Laptop,Lenovo,ThinkPad T14,IMP-001,oficina,bueno,Sistemas,Oficina principal,Ana Torres,si,3,2026-03-01',
            'ISOS GROUP,Laptop,HP,ProBook,IMP-002,remoto,bueno,Sistemas,Oficina principal,Ana Torres,si,3,2026-03-01',
        ]);

        $archivo = UploadedFile::fake()->createWithContent('equipos.csv', $csv);

        Livewire::test(ImportarEquipos::class)
            ->set('archivo', $archivo)
            ->call('analizar')
            ->assertSet('preview', true)
            ->assertSet('filas.0.valido', true)
            ->assertSet('filas.1.valido', true)
            ->call('confirmar');

        $this->assertDatabaseHas('equipos', [
            'serie' => 'IMP-001',
            'codigo' => 'IS-LAP-0001',
            'responsable_id' => $contexto['empleado']->id,
        ]);

        $this->assertDatabaseHas('equipos', [
            'serie' => 'IMP-002',
            'codigo' => 'IS-LAP-0002',
        ]);
    }

    public function test_import_with_explicit_code_reserves_the_sequence(): void
    {
        $contexto = $this->contexto();

        $csv = implode("\n", [
            'Codigo,Empresa,Tipo,Serie,Fecha alta',
            'IS-LAP-0005,ISOS GROUP,Laptop,IMP-CODE-001,2026-03-01',
        ]);

        $archivo = UploadedFile::fake()->createWithContent('equipos.csv', $csv);

        Livewire::test(ImportarEquipos::class)
            ->set('archivo', $archivo)
            ->call('analizar')
            ->assertSet('filas.0.valido', true)
            ->call('confirmar');

        $this->assertDatabaseHas('equipos', [
            'codigo' => 'IS-LAP-0005',
            'serie' => 'IMP-CODE-001',
        ]);

        $siguiente = app(EquipoService::class)->crear([
            'empresa_id' => $contexto['empresa']->id,
            'tipo_id' => $contexto['laptop']->id,
            'modalidad' => 'oficina',
            'condicion' => 'bueno',
            'fecha_alta' => '2026-03-02',
        ]);

        $this->assertSame('IS-LAP-0006', $siguiente->codigo);
    }

    public function test_import_rejects_duplicate_series_in_the_file(): void
    {
        $this->contexto();

        $csv = implode("\n", [
            'Empresa,Tipo,Marca,Serie,Fecha alta',
            'ISOS GROUP,Laptop,Lenovo,DUP-001,2026-03-01',
            'ISOS GROUP,Laptop,HP,DUP-001,2026-03-01',
        ]);

        $archivo = UploadedFile::fake()->createWithContent('equipos.csv', $csv);

        Livewire::test(ImportarEquipos::class)
            ->set('archivo', $archivo)
            ->call('analizar')
            ->assertSet('filas.0.valido', true)
            ->assertSet('filas.1.valido', false);
    }

    private function contexto(): array
    {
        $empresa = Empresa::query()->where('siglas', 'IS')->firstOrFail();

        $area = Area::query()->create([
            'empresa_id' => $empresa->id,
            'nombre' => 'Sistemas',
            'activo' => true,
        ]);

        $ubicacion = Ubicacion::query()->create([
            'empresa_id' => $empresa->id,
            'nombre' => 'Oficina principal',
            'tipo' => 'oficina',
            'activo' => true,
        ]);

        $empleado = Empleado::query()->create([
            'empresa_id' => $empresa->id,
            'area_id' => $area->id,
            'nombres' => 'Ana Torres',
            'activo' => true,
        ]);

        return [
            'empresa' => $empresa,
            'area' => $area,
            'ubicacion' => $ubicacion,
            'empleado' => $empleado,
            'laptop' => TipoEquipo::query()->where('prefijo', 'LAP')->firstOrFail(),
            'pc' => TipoEquipo::query()->where('prefijo', 'PC')->firstOrFail(),
            'monitor' => TipoEquipo::query()->where('prefijo', 'MON')->firstOrFail(),
        ];
    }
}
