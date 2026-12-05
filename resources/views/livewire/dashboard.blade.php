<div class="space-y-6">
    <x-ui.card class="border-brand-600/20 bg-gradient-to-r from-surface to-brand-100/50">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-start gap-3">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-brand-600 text-white shadow-sm">
                    <x-lucide-circle-check class="h-5 w-5" />
                </span>
                <div>
                    <h2 class="text-base font-bold text-navy-900">Base del sistema instalada</h2>
                    <p class="mt-0.5 max-w-xl text-sm text-ink-500">
                        Login, empresas y catálogos listos. Completa áreas, ubicaciones y empleados para empezar a registrar equipos en la Fase 2.
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-ui.button :href="route('empresas.index')" variant="secondary" icon="building-2">Empresas</x-ui.button>
                <x-ui.button :href="route('empleados.index')" icon="users">Empleados</x-ui.button>
            </div>
        </div>
    </x-ui.card>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat-card label="Mantenimientos vencidos" value="0" icon="alert-triangle" tone="danger" hint="Se activa en la Fase 5" />
        <x-ui.stat-card label="Vencen en 15 días" value="0" icon="clock" tone="warning" hint="Aviso configurable" />
        <x-ui.stat-card label="Piezas con defecto en uso" value="0" icon="package-search" tone="info" hint="Se activa en la Fase 6" />
        <x-ui.stat-card label="Entregas sin devolver" value="0" icon="arrow-left-right" tone="brand" hint="Se activa en la Fase 4" />
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <x-ui.card>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-navy-900">Estado del inventario</h2>
                        <p class="text-sm text-ink-500">0 equipos registrados · {{ $empresaNombre }}</p>
                    </div>
                    <x-ui.badge color="neutral" icon="monitor">Fase 2</x-ui.badge>
                </div>

                <div class="mt-5 flex h-3 overflow-hidden rounded-full bg-page">
                    <div class="h-full w-1/2 bg-brand-600/30"></div>
                    <div class="h-full w-1/4 bg-info/30"></div>
                    <div class="h-full w-1/5 bg-warning/30"></div>
                    <div class="h-full flex-1 bg-ink-400/20"></div>
                </div>

                <div class="mt-3 grid grid-cols-2 gap-2 text-xs text-ink-500 sm:grid-cols-4">
                    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-brand-600"></span>Asignados <strong class="text-ink-700">0</strong></span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-info"></span>En almacén <strong class="text-ink-700">0</strong></span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-warning"></span>En mantenimiento <strong class="text-ink-700">0</strong></span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-ink-400"></span>Descartados <strong class="text-ink-700">0</strong></span>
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
                        <p class="text-sm text-ink-500">Distribución de la base actual</p>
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
                                    {{ $fila['areas'] }} áreas · {{ $fila['empleados'] }} empleados
                                </span>
                            </div>
                            <div class="mt-2 h-2 overflow-hidden rounded-full bg-page">
                                <div class="h-full rounded-full bg-brand-600" style="width: {{ min(100, max(3, $fila['areas'] * 12 + $fila['empleados'] * 6)) }}%"></div>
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
                    <x-ui.empty-state icon="history" title="Aún no hay actividad"
                                      description="Las altas, entregas, devoluciones y mantenimientos aparecerán aquí cuando registres equipos." />
                </div>
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card>
                <h2 class="text-base font-bold text-navy-900">Acciones rápidas</h2>
                <div class="mt-4 space-y-2">
                    <x-ui.button :href="route('entregas.index')" icon="arrow-left-right" class="w-full">Entregar equipo</x-ui.button>
                    <x-ui.button :href="route('mantenimiento.index')" variant="secondary" icon="wrench" class="w-full">Registrar mantenimiento</x-ui.button>
                    <x-ui.button :href="route('piezas.index')" variant="secondary" icon="package" class="w-full">Cambiar una pieza</x-ui.button>
                    <x-ui.button :href="route('etiquetas.index')" variant="secondary" icon="printer" class="w-full">Imprimir etiquetas</x-ui.button>
                </div>
            </x-ui.card>

            <x-ui.card>
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-navy-900">Agenda de mantenimiento</h2>
                    <x-ui.badge color="neutral" icon="calendar-days">Fase 5</x-ui.badge>
                </div>
                <div class="mt-4">
                    <x-ui.empty-state icon="calendar-x" title="Sin mantenimientos agendados"
                                      description="Cuando registres equipos con mantenimiento, la agenda mostrará las fechas sugeridas y vencidas." />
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
