<?php

namespace Tests\Feature;

use App\Livewire\Catalogs\Areas;
use App\Livewire\Catalogs\Empleados;
use App\Livewire\Catalogs\Empresas;
use App\Livewire\Catalogs\ReglasMantenimiento;
use App\Livewire\Catalogs\TareasCatalogo;
use App\Livewire\Catalogs\TiposEquipo;
use App\Livewire\Catalogs\Ubicaciones;
use App\Models\Area;
use App\Models\Empresa;
use App\Models\TareaCatalogo;
use App\Models\TipoEquipo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->actingAs(User::query()->first());
    }

    public function test_company_can_be_created(): void
    {
        Livewire::test(Empresas::class)
            ->call('abrirCrear')
            ->set('nombre', 'DEMO SAC')
            ->set('siglas', 'dm')
            ->set('razon_social', 'DEMO SOCIEDAD ANONIMA CERRADA')
            ->set('ruc', '20123456789')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('empresas', [
            'nombre' => 'DEMO SAC',
            'siglas' => 'DM',
        ]);
    }

    public function test_company_siglas_are_unique(): void
    {
        Livewire::test(Empresas::class)
            ->call('abrirCrear')
            ->set('nombre', 'OTRA EMPRESA')
            ->set('siglas', 'IS')
            ->call('guardar')
            ->assertHasErrors(['siglas']);
    }

    public function test_company_logo_is_saved_in_public_logos(): void
    {
        Livewire::test(Empresas::class)
            ->call('abrirCrear')
            ->set('nombre', 'EMPRESA CON LOGO')
            ->set('siglas', 'LG')
            ->set('logo', UploadedFile::fake()->image('logo.png', 240, 120))
            ->call('guardar')
            ->assertHasNoErrors();

        $empresa = Empresa::query()->where('siglas', 'LG')->firstOrFail();
        $ruta = public_path($empresa->logo_path);

        $this->assertFileExists($ruta);

        File::delete($ruta);
    }

    public function test_area_can_be_created_for_company(): void
    {
        $empresa = Empresa::query()->where('siglas', 'IS')->firstOrFail();

        Livewire::test(Areas::class)
            ->call('abrirCrear')
            ->set('empresaId', (string) $empresa->id)
            ->set('nombre', 'Tecnología')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('areas', [
            'empresa_id' => $empresa->id,
            'nombre' => 'Tecnología',
        ]);
    }

    public function test_area_name_is_unique_inside_company(): void
    {
        $empresa = Empresa::query()->where('siglas', 'IS')->firstOrFail();
        Area::query()->create(['empresa_id' => $empresa->id, 'nombre' => 'Ventas', 'activo' => true]);

        Livewire::test(Areas::class)
            ->call('abrirCrear')
            ->set('empresaId', (string) $empresa->id)
            ->set('nombre', 'Ventas')
            ->call('guardar')
            ->assertHasErrors(['nombre']);
    }

    public function test_location_can_be_shared_between_companies(): void
    {
        Livewire::test(Ubicaciones::class)
            ->call('abrirCrear')
            ->set('empresaId', '')
            ->set('nombre', 'Almacén central')
            ->set('tipo', 'almacen')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('ubicaciones', [
            'empresa_id' => null,
            'nombre' => 'Almacén central',
            'tipo' => 'almacen',
        ]);
    }

    public function test_employee_can_be_assigned_to_an_area(): void
    {
        $empresa = Empresa::query()->where('siglas', 'IS')->firstOrFail();
        $area = Area::query()->create(['empresa_id' => $empresa->id, 'nombre' => 'Operaciones', 'activo' => true]);

        Livewire::test(Empleados::class)
            ->call('abrirCrear')
            ->set('empresaId', (string) $empresa->id)
            ->set('areaId', (string) $area->id)
            ->set('nombres', 'Ana Torres')
            ->set('email', 'ana@isosgroupsac.com')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('empleados', [
            'empresa_id' => $empresa->id,
            'area_id' => $area->id,
            'nombres' => 'Ana Torres',
        ]);
    }

    public function test_employee_area_must_belong_to_company(): void
    {
        $isos = Empresa::query()->where('siglas', 'IS')->firstOrFail();
        $allinqode = Empresa::query()->where('siglas', 'AL')->firstOrFail();
        $area = Area::query()->create(['empresa_id' => $allinqode->id, 'nombre' => 'Ventas', 'activo' => true]);

        Livewire::test(Empleados::class)
            ->call('abrirCrear')
            ->set('empresaId', (string) $isos->id)
            ->set('areaId', (string) $area->id)
            ->set('nombres', 'Carlos Ruiz')
            ->call('guardar')
            ->assertHasErrors(['areaId']);
    }

    public function test_equipment_type_can_be_created(): void
    {
        Livewire::test(TiposEquipo::class)
            ->call('abrirCrear')
            ->set('prefijo', 'TAB')
            ->set('nombre', 'Tablet')
            ->set('categoria', 'computo')
            ->set('formatoTicket', 'grande')
            ->set('llevaMantenimiento', true)
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('tipos_equipo', [
            'prefijo' => 'TAB',
            'nombre' => 'Tablet',
            'lleva_mantenimiento' => true,
        ]);
    }

    public function test_maintenance_rule_can_be_created_and_duplicates_are_rejected(): void
    {
        $tipo = TipoEquipo::query()->create([
            'prefijo' => 'TAB',
            'nombre' => 'Tablet',
            'categoria' => 'computo',
            'es_periferico' => false,
            'formato_ticket' => 'grande',
            'lleva_mantenimiento' => true,
        ]);

        Livewire::test(ReglasMantenimiento::class)
            ->call('abrirCrear')
            ->set('tipoId', (string) $tipo->id)
            ->set('modalidad', 'remoto')
            ->set('frecuenciaMeses', '8')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('reglas_mantenimiento', [
            'tipo_id' => $tipo->id,
            'modalidad' => 'remoto',
            'frecuencia_meses' => 8,
        ]);

        Livewire::test(ReglasMantenimiento::class)
            ->call('abrirCrear')
            ->set('tipoId', (string) $tipo->id)
            ->set('modalidad', 'remoto')
            ->set('frecuenciaMeses', '2')
            ->call('guardar')
            ->assertHasErrors(['modalidad']);
    }

    public function test_task_can_be_created_and_deactivated(): void
    {
        Livewire::test(TareasCatalogo::class)
            ->call('abrirCrear')
            ->set('nombre', 'Prueba de rendimiento')
            ->call('guardar')
            ->assertHasNoErrors();

        $tarea = TareaCatalogo::query()->where('nombre', 'Prueba de rendimiento')->firstOrFail();

        Livewire::test(TareasCatalogo::class)
            ->call('alternarActivo', $tarea->id);

        $this->assertFalse($tarea->fresh()->activo);
    }
}
