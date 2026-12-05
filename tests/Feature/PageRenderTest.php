<?php

namespace Tests\Feature;

use App\Livewire\Catalogs\Areas;
use App\Livewire\CompanySelector;
use App\Models\Empresa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PageRenderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->actingAs(User::query()->first());
    }

    public function test_authenticated_pages_render(): void
    {
        $rutas = [
            '/dashboard',
            '/empresas',
            '/areas',
            '/ubicaciones',
            '/empleados',
            '/tipos-equipo',
            '/reglas-mantenimiento',
            '/tareas-mantenimiento',
            '/password',
            '/equipos',
            '/entregas',
            '/mantenimiento',
            '/piezas',
            '/etiquetas',
            '/reportes',
        ];

        foreach ($rutas as $ruta) {
            $this->get($ruta)->assertOk();
        }
    }

    public function test_root_redirects_to_dashboard(): void
    {
        $this->get('/')->assertRedirect(route('dashboard'));
    }

    public function test_dashboard_shows_company_context(): void
    {
        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Resumen de hoy')
            ->assertSee('ISOS GROUP')
            ->assertSee('Catálogos base');
    }

    public function test_company_selector_changes_session_company(): void
    {
        $empresa = Empresa::query()->where('siglas', 'AL')->firstOrFail();

        Livewire::test(CompanySelector::class)
            ->set('empresaId', (string) $empresa->id);

        $this->assertSame($empresa->id, session('empresa_activa_id'));
    }

    public function test_catalog_company_filter_also_updates_session_company(): void
    {
        $empresa = Empresa::query()->where('siglas', 'AL')->firstOrFail();

        Livewire::test(Areas::class)
            ->set('empresaFiltro', (string) $empresa->id);

        $this->assertSame($empresa->id, session('empresa_activa_id'));
    }
}
