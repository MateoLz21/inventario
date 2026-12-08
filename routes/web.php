<?php

use App\Http\Controllers\ActaDescargasController;
use App\Http\Controllers\EquipoDescargasController;
use App\Http\Controllers\EtiquetaDescargasController;
use App\Livewire\Auth\ChangePassword;
use App\Livewire\Auth\Login;
use App\Livewire\Catalogs\Areas;
use App\Livewire\Catalogs\Empleados;
use App\Livewire\Catalogs\Empresas;
use App\Livewire\Catalogs\ReglasMantenimiento;
use App\Livewire\Catalogs\TareasCatalogo;
use App\Livewire\Catalogs\TiposEquipo;
use App\Livewire\Catalogs\Ubicaciones;
use App\Livewire\Dashboard;
use App\Livewire\Entregas\Index as EntregasIndex;
use App\Livewire\Equipos\FichaEquipo;
use App\Livewire\Equipos\FormularioEquipo;
use App\Livewire\Equipos\ImportarEquipos;
use App\Livewire\Equipos\Index as EquiposIndex;
use App\Livewire\Etiquetas\Index as EtiquetasIndex;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

$modulo = function (
    string $title,
    string $subtitle,
    string $fase,
    string $description,
    array $features,
    string $icon = 'construction'
) {
    return view('modules.placeholder', compact('title', 'subtitle', 'fase', 'description', 'features', 'icon'));
};

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
});

Route::middleware('auth')->group(function () use ($modulo) {
    Route::get('/dashboard', Dashboard::class)->name('dashboard');

    Route::get('/password', ChangePassword::class)->name('password.change');

    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');

    Route::get('/empresas', Empresas::class)->name('empresas.index');
    Route::get('/areas', Areas::class)->name('areas.index');
    Route::get('/ubicaciones', Ubicaciones::class)->name('ubicaciones.index');
    Route::get('/empleados', Empleados::class)->name('empleados.index');
    Route::get('/tipos-equipo', TiposEquipo::class)->name('tipos.index');
    Route::get('/reglas-mantenimiento', ReglasMantenimiento::class)->name('reglas.index');
    Route::get('/tareas-mantenimiento', TareasCatalogo::class)->name('tareas.index');

    Route::get('/equipos', EquiposIndex::class)->name('equipos.index');
    Route::get('/equipos/nuevo', FormularioEquipo::class)->name('equipos.create');
    Route::get('/equipos/importar', ImportarEquipos::class)->name('equipos.importar');
    Route::get('/equipos/exportar', [EquipoDescargasController::class, 'export'])->name('equipos.export');
    Route::get('/equipos/plantilla', [EquipoDescargasController::class, 'plantilla'])->name('equipos.plantilla');
    Route::get('/equipos/{equipo}', FichaEquipo::class)->whereNumber('equipo')->name('equipos.show');
    Route::get('/equipos/{equipo}/editar', FormularioEquipo::class)->whereNumber('equipo')->name('equipos.edit');

    Route::get('/entregas', EntregasIndex::class)->name('entregas.index');
    Route::get('/entregas/{movimiento}/acta', [ActaDescargasController::class, 'acta'])
        ->whereNumber('movimiento')
        ->name('entregas.acta');

    Route::get('/mantenimiento', fn () => $modulo(
        'Mantenimiento',
        'Agenda, recordatorios y hoja de vida',
        'Fase 5',
        'Calendario de mantenimientos por equipo, con frecuencia según tipo y modalidad. Los técnicos verán la agenda del día y los recordatorios de vencimientos.',
        [
            'Cálculo de próxima fecha según regla de mantenimiento',
            'Calendario mensual y agenda diaria del técnico',
            'Recordatorios 15 días antes y vencidos',
            'Historial de mantenimientos con tareas y repuestos',
        ],
        'wrench'
    ))->name('mantenimiento.index');

    Route::get('/piezas', fn () => $modulo(
        'Piezas y almacén',
        'Repuestos, cambios y descarte',
        'Fase 6',
        'Control de piezas retiradas con y sin defecto, reutilización en almacén y trazabilidad de cambios por equipo.',
        [
            'Retiro e instalación de piezas por mantenimiento',
            'Stock de piezas reutilizables y con defecto',
            'Trazabilidad de cada cambio en la hoja de vida',
            'Descarte controlado de equipos y componentes',
        ],
        'package'
    ))->name('piezas.index');

    Route::get('/etiquetas', EtiquetasIndex::class)->name('etiquetas.index');
    Route::get('/etiquetas/pdf', [EtiquetaDescargasController::class, 'pdf'])->name('etiquetas.pdf');

    Route::get('/reportes', fn () => $modulo(
        'Reportes',
        'Indicadores y exportaciones',
        'Fase 7',
        'Reportes de inventario, entregas, mantenimientos y piezas, con exportación a Excel y PDF.',
        [
            'Panel con indicadores por empresa y área',
            'Reporte de equipos por responsable y ubicación',
            'Historial de mantenimientos y costos',
            'Exportación a Excel y PDF',
        ],
        'chart-column'
    ))->name('reportes.index');
});
