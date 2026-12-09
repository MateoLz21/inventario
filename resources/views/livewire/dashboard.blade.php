@php
    $iconosEvento = [
        'alta' => 'circle-plus',
        'edicion' => 'pencil',
        'entrega' => 'arrow-right-left',
        'devolucion' => 'undo-2',
        'mantenimiento' => 'wrench',
        'cambio_pieza' => 'refresh-cw',
        'pieza_instalada' => 'package-plus',
        'pieza_retirada' => 'package-minus',
        'cambio_estado' => 'refresh-cw',
        'transferencia' => 'building-2',
        'cambio_codigo' => 'qr-code',
        'ticket' => 'printer',
        'baja' => 'ban',
    ];
    $coloresEstado = [
        'asignado' => 'bg-brand-600',
        'en_almacen' => 'bg-info',
        'en_mantenimiento' => 'bg-warning',
        'descartado' => 'bg-ink-400',
    ];
@endphp

<div class="space-y-6">
    <x-ui.card class="border-brand-600/20 bg-gradient-to-r from-surface to-brand-100/50">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-start gap-3">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-brand-600 text-white shadow-sm">
                    <x-dynamic-component :component="'lucide-' . ($totalEquipos > 0 ? 'monitor' : 'circle-check')" class="h-5 w-5" />
                </span>
                <div>
                    <h2 class="text-base font-bold text-navy-900">
                        {{ $totalEquipos > 0 ? 'Inventario en marcha' : 'Catálogos listos para empezar' }}
                    </h2>
                    <p class="mt-0.5 max-w-xl text-sm text-ink-500">
                        @if ($totalEquipos > 0)
                            {{ $totalEquipos }} {{ $totalEquipos === 1 ? 'equipo registrado' : 'equipos registrados' }} en {{ $empresaNombre }}.
                            Consulta la hoja de vida, vincula periféricos o importa tu inventario desde Excel.
                        @else
                            Login, empresas y catálogos funcionando. Registra tu primer equipo para activar el inventario y la hoja de vida.
                        @endif
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-ui.button :href="route('equipos.create')" icon="plus">Nuevo equipo</x-ui.button>
                <x-ui.button :href="route('equipos.importar')" variant="secondary" icon="upload">Importar Excel</x-ui.button>
            </div>
        </div>
    </x-ui.card>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <x-ui.stat-card label="Mantenimientos vencidos" :value="$vencidos" icon="alert-triangle" tone="danger" hint="Según la programación actual" />
        <x-ui.stat-card label="Vencen en 15 días" :value="$porVencer" icon="clock" tone="warning" hint="Aviso de próximos mantenimientos" />
        <x-ui.stat-card label="Piezas con defecto en uso" value="0" icon="package-search" tone="info" hint="Se activa en la Fase 6" />
        <x-ui.stat-card label="Entregas sin devolver" :value="$entregasAbiertas" icon="arrow-left-right" tone="brand" hint="Asignaciones abiertas" />
        <x-ui.stat-card label="Actas sin firmar" :value="$actasSinFirmar" icon="file-signature" tone="danger" hint="Fecha de firma y observaciones pendientes" />
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <x-ui.card>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-navy-900">Estado del inventario</h2>
                        <p class="text-sm text-ink-500">{{ $totalEquipos }} equipos registrados · {{ $empresaNombre }}</p>
                    </div>
                    <x-ui.badge color="success" icon="check">Fase 4</x-ui.badge>
                </div>

                <div class="mt-5 flex h-3 overflow-hidden rounded-full bg-page">
                    @if ($totalEquipos > 0)
                        @foreach ($conteos as $estado => $cantidad)
                            @if ($cantidad > 0)
                                <div class="h-full {{ $coloresEstado[$estado] }}" style="width: {{ $porcentajes[$estado] }}%"></div>
                            @endif
                        @endforeach
                    @else
                        <div class="h-full w-full bg-line"></div>
                    @endif
                </div>

                <div class="mt-3 grid grid-cols-2 gap-2 text-xs text-ink-500 sm:grid-cols-4">
                    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-brand-600"></span>Asignados <strong class="text-ink-700">{{ $conteos['asignado'] }}</strong></span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-info"></span>En almacén <strong class="text-ink-700">{{ $conteos['en_almacen'] }}</strong></span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-warning"></span>En mantenimiento <strong class="text-ink-700">{{ $conteos['en_mantenimiento'] }}</strong></span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-ink-400"></span>Descartados <strong class="text-ink-700">{{ $conteos['descartado'] }}</strong></span>
                </div>

                <div class="mt-4">
                    <x-ui.button :href="route('equipos.index')" variant="secondary" icon="monitor" class="w-full sm:w-auto">
                        Ver todos los equipos
                    </x-ui.button>
                </div>
            </x-ui.card>

            <x-ui.card>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-navy-900">Catálogos base</h2>
                    <x-ui.badge color="success" icon="check">Fase 1</x-ui.badge>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-5">
                    @foreach ([
                        ['label' => 'Empresas', 'value' => $totalEmpresas, 'icon' => 'building-2', 'route' => 'empresas.index'],
                        ['label' => 'Áreas', 'value' => $totalAreas, 'icon' => 'layers', 'route' => 'areas.index'],
                        ['label' => 'Ubicaciones', 'value' => $totalUbicaciones, 'icon' => 'map-pin', 'route' => 'ubicaciones.index'],
                        ['label' => 'Empleados', 'value' => $totalEmpleados, 'icon' => 'users', 'route' => 'empleados.index'],
                        ['label' => 'Tipos', 'value' => $totalTipos, 'icon' => 'monitor', 'route' => 'tipos.index'],
                    ] as $item)
                        <a href="{{ route($item['route']) }}"
                           class="group rounded-xl border border-line bg-page/60 p-3 transition hover:border-brand-600/30 hover:bg-brand-100/40">
                            <x-dynamic-component :component="'lucide-' . $item['icon']" class="h-4 w-4 text-ink-400 group-hover:text-brand-700" />
                            <p class="mt-2 text-2xl font-bold text-navy-900">{{ $item['value'] }}</p>
                            <p class="text-xs font-medium text-ink-500">{{ $item['label'] }}</p>
                        </a>
                    @endforeach
                </div>
            </x-ui.card>

            <x-ui.card>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-navy-900">Por empresa</h2>
                        <p class="text-sm text-ink-500">Distribución de equipos y catálogos</p>
                    </div>
                </div>

                <div class="mt-4 space-y-4">
                    @foreach ($distribucion as $fila)
                        <div>
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <x-ui.logo :empresa="$fila['empresa']" size="sm" />
                                    <span class="truncate text-sm font-semibold text-ink-700">{{ $fila['empresa']->nombre }}</span>
                                </div>
                                <span class="shrink-0 text-xs text-ink-500">
                                    {{ $fila['equipos'] }} equipos · {{ $fila['areas'] }} áreas · {{ $fila['empleados'] }} empleados
                                </span>
                            </div>
                            <div class="mt-2 h-2 overflow-hidden rounded-full bg-page">
                                <div class="h-full rounded-full bg-brand-600"
                                     style="width: {{ $fila['equipos'] > 0 ? max(3, round($fila['equipos'] / $maxEquipos * 100)) : 0 }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>

            <x-ui.card>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-navy-900">Actividad reciente</h2>
                    <x-ui.badge color="neutral">Hoja de vida</x-ui.badge>
                </div>

                <div class="mt-4">
                    @if ($actividad->isEmpty())
                        <x-ui.empty-state icon="history" title="Aún no hay actividad"
                                          description="Las altas, asignaciones, devoluciones y mantenimientos aparecerán aquí cuando registres equipos." />
                    @else
                        <div class="divide-y divide-line">
                            @foreach ($actividad as $evento)
                                <a href="{{ route('equipos.show', $evento->equipo) }}"
                                   class="flex items-start gap-3 py-3 transition hover:text-brand-700">
                                    <span class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-brand-100 text-brand-700">
                                        <x-dynamic-component :component="'lucide-' . ($iconosEvento[$evento->evento] ?? 'circle')" class="h-4 w-4" />
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-sm font-semibold text-ink-800">
                                                {{ \App\Models\HistorialEquipo::labelEvento($evento->evento) }}
                                                · <span class="font-mono text-xs text-brand-700">{{ $evento->equipo?->codigo }}</span>
                                            </p>
                                            <span class="text-xs text-ink-400">{{ $evento->fecha_evento?->format('d/m/Y H:i') }}</span>
                                        </div>
                                        <p class="mt-0.5 line-clamp-2 text-sm text-ink-500">{{ $evento->detalle }}</p>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card>
                <h2 class="text-base font-bold text-navy-900">Acciones rápidas</h2>
                <div class="mt-4 space-y-2">
                    <x-ui.button :href="route('equipos.create')" icon="plus" class="w-full">Nuevo equipo</x-ui.button>
                    <x-ui.button :href="route('equipos.importar')" variant="secondary" icon="upload" class="w-full">Importar Excel</x-ui.button>
                    <x-ui.button :href="route('entregas.index')" variant="secondary" icon="arrow-left-right" class="w-full">Entregar equipo</x-ui.button>
                    <x-ui.button :href="route('etiquetas.index')" variant="secondary" icon="printer" class="w-full">Imprimir etiquetas</x-ui.button>
                </div>
            </x-ui.card>

            <x-ui.card>
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-navy-900">Agenda de mantenimiento</h2>
                    <x-ui.badge color="success" icon="check">Fase 2</x-ui.badge>
                </div>

                <div class="mt-4">
                    @if ($agenda->isEmpty())
                        <x-ui.empty-state icon="calendar-x" title="Sin mantenimientos agendados"
                                          description="Cuando registres equipos con mantenimiento, la agenda mostrará las fechas sugeridas y vencidas." />
                    @else
                        <div class="space-y-2">
                            @foreach ($agenda as $mantenimiento)
                                <a href="{{ route('equipos.show', $mantenimiento->equipo) }}"
                                   class="block rounded-xl border border-line bg-page/40 p-3 transition hover:border-brand-600/30">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-mono text-xs font-semibold text-ink-700">{{ $mantenimiento->equipo?->codigo }}</span>
                                        <span class="text-xs {{ $mantenimiento->estaVencido() ? 'font-semibold text-danger' : 'text-ink-500' }}">
                                            {{ $mantenimiento->fecha_programada->format('d/m/Y') }}
                                        </span>
                                    </div>
                                    <p class="mt-1 truncate text-sm text-ink-600">
                                        {{ $mantenimiento->equipo?->tipo?->nombre }} · {{ $mantenimiento->equipo?->responsable?->nombres ?? 'Sin responsable' }}
                                    </p>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </x-ui.card>

            <x-ui.card>
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-navy-900">Reutilizable en almacén</h2>
                    <x-ui.badge color="neutral" icon="package">Fase 6</x-ui.badge>
                </div>
                <div class="mt-4">
                    <x-ui.empty-state icon="package-search" title="Sin stock registrado"
                                      description="Las piezas retiradas con y sin defecto se verán aquí para reasignarlas." />
                </div>
            </x-ui.card>
        </div>
    </div>
</div>
