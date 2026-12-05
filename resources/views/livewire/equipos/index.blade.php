@php
    $coloresEstado = [
        'asignado' => 'success',
        'en_almacen' => 'info',
        'en_mantenimiento' => 'warning',
        'descartado' => 'danger',
    ];
    $etiquetasEstado = [
        'asignado' => 'Asignado',
        'en_almacen' => 'En almacén',
        'en_mantenimiento' => 'En mantenimiento',
        'descartado' => 'Descartado',
    ];
    $etiquetasCondicion = [
        'bueno' => 'Bueno',
        'con_defecto' => 'Con defecto',
        'inservible' => 'Inservible',
    ];
@endphp

<div class="space-y-4">
    @if (session('mensaje'))
        <div class="flex items-start gap-2 rounded-xl border border-success/20 bg-success-soft px-4 py-3 text-sm text-success">
            <x-lucide-circle-check class="mt-0.5 h-4 w-4 shrink-0" />
            <span class="flex-1">{{ session('mensaje') }}</span>
        </div>
    @endif

    <x-ui.card>
        <div class="flex flex-col gap-4">
            <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                <div class="relative w-full xl:max-w-md">
                    <x-lucide-search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
                    <input type="search" wire:model.live.debounce.300ms="buscar"
                           placeholder="Buscar por código, serie, marca, modelo o responsable"
                           class="field pl-10">
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex rounded-xl border border-line bg-page p-0.5">
                        <button type="button" wire:click="$set('vista', 'puestos')"
                                class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $vista === 'puestos' ? 'bg-surface text-navy-900 shadow-sm' : 'text-ink-500 hover:text-ink-900' }}">
                            <x-lucide-layout-grid class="h-3.5 w-3.5" />
                            Puestos
                        </button>
                        <button type="button" wire:click="$set('vista', 'lista')"
                                class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $vista === 'lista' ? 'bg-surface text-navy-900 shadow-sm' : 'text-ink-500 hover:text-ink-900' }}">
                            <x-lucide-list class="h-3.5 w-3.5" />
                            Lista
                        </button>
                    </div>

                    <x-ui.button :href="route('equipos.importar')" variant="secondary" icon="upload">Importar</x-ui.button>
                    <x-ui.button :href="route('equipos.export', $filtrosExportacion)" variant="secondary" icon="download">Exportar</x-ui.button>
                    <x-ui.button :href="route('equipos.create')" icon="plus">Nuevo equipo</x-ui.button>
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-8">
                <x-ui.select label="Empresa" name="empresaFiltro" wire:model.live="empresaFiltro">
                    <option value="">Todas</option>
                    @foreach ($empresas as $empresa)
                        <option value="{{ $empresa->id }}">{{ $empresa->nombre }}</option>
                    @endforeach
                </x-ui.select>

                <x-ui.select label="Tipo" name="tipoFiltro" wire:model.live="tipoFiltro">
                    <option value="">Todos</option>
                    @foreach ($tipos as $tipo)
                        <option value="{{ $tipo->id }}">{{ $tipo->nombre }}</option>
                    @endforeach
                </x-ui.select>

                <x-ui.select label="Área" name="areaFiltro" wire:model.live="areaFiltro">
                    <option value="">Todas</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}">{{ $area->nombre }}</option>
                    @endforeach
                </x-ui.select>

                <x-ui.select label="Ubicación" name="ubicacionFiltro" wire:model.live="ubicacionFiltro">
                    <option value="">Todas</option>
                    @foreach ($ubicaciones as $ubicacion)
                        <option value="{{ $ubicacion->id }}">{{ $ubicacion->nombre }}</option>
                    @endforeach
                </x-ui.select>

                <x-ui.select label="Responsable" name="responsableFiltro" wire:model.live="responsableFiltro">
                    <option value="">Todos</option>
                    @foreach ($responsables as $responsable)
                        <option value="{{ $responsable->id }}">{{ $responsable->nombres }}</option>
                    @endforeach
                </x-ui.select>

                <x-ui.select label="Estado" name="estadoFiltro" wire:model.live="estadoFiltro">
                    <option value="">Activos</option>
                    @foreach ($estados as $valor => $etiqueta)
                        <option value="{{ $valor }}">{{ $etiqueta }}</option>
                    @endforeach
                </x-ui.select>

                <x-ui.select label="Condición" name="condicionFiltro" wire:model.live="condicionFiltro">
                    <option value="">Todas</option>
                    @foreach ($condiciones as $valor => $etiqueta)
                        <option value="{{ $valor }}">{{ $etiqueta }}</option>
                    @endforeach
                </x-ui.select>

                <x-ui.select label="Modalidad" name="modalidadFiltro" wire:model.live="modalidadFiltro">
                    <option value="">Todas</option>
                    @foreach ($modalidades as $valor => $etiqueta)
                        <option value="{{ $valor }}">{{ $etiqueta }}</option>
                    @endforeach
                </x-ui.select>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-ink-500">
                <span>{{ $equipos->count() }} {{ $equipos->count() === 1 ? 'equipo' : 'equipos' }} encontrados</span>
                <button type="button" wire:click="limpiarFiltros" class="inline-flex items-center gap-1 font-semibold text-brand-700 hover:text-brand-800">
                    <x-lucide-filter-x class="h-3.5 w-3.5" />
                    Limpiar filtros
                </button>
            </div>
        </div>
    </x-ui.card>

    @if ($equipos->isEmpty())
        <x-ui.empty-state icon="monitor-off" title="Sin equipos registrados"
                          description="Registra el primer equipo o importa tu inventario desde Excel. También puedes ajustar los filtros.">
            <x-slot:action>
                <div class="flex flex-wrap justify-center gap-2">
                    <x-ui.button :href="route('equipos.create')" icon="plus">Nuevo equipo</x-ui.button>
                    <x-ui.button :href="route('equipos.importar')" variant="secondary" icon="upload">Importar Excel</x-ui.button>
                </div>
            </x-slot:action>
        </x-ui.empty-state>
    @elseif ($vista === 'puestos')
        <div class="grid gap-4 xl:grid-cols-2">
            @foreach ($grupos as $grupo)
                @php
                    $lider = $grupo->first();
                    $perifericos = $grupo->slice(1);
                @endphp

                <x-ui.card wire:key="grupo-{{ $lider->id }}" class="flex flex-col">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-start gap-3">
                            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-brand-100 text-brand-700">
                                <x-dynamic-component :component="'lucide-' . ($lider->tipo?->es_periferico ? 'package' : 'monitor')" class="h-5 w-5" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-ink-400">
                                    {{ $lider->tipo?->es_periferico ? 'Periférico' : 'Puesto de trabajo' }}
                                </p>
                                <p class="truncate text-base font-bold text-navy-900">
                                    {{ $lider->responsable?->nombres ?? 'Sin responsable' }}
                                </p>
                                <p class="mt-0.5 truncate text-xs text-ink-500">
                                    {{ $lider->area?->nombre ?? 'Sin área' }} · {{ $lider->ubicacion?->nombre ?? 'Sin ubicación' }}
                                </p>
                            </div>
                        </div>

                        <div class="flex shrink-0 flex-col items-end gap-1.5">
                            <x-ui.badge :color="$coloresEstado[$lider->estado] ?? 'neutral'">
                                {{ $etiquetasEstado[$lider->estado] ?? $lider->estado }}
                            </x-ui.badge>
                            @if ($lider->condicion !== 'bueno')
                                <x-ui.badge color="warning">{{ $etiquetasCondicion[$lider->condicion] ?? $lider->condicion }}</x-ui.badge>
                            @endif
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center gap-2 text-xs text-ink-500">
                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-page px-2 py-1 font-mono font-semibold text-ink-700">
                            <x-lucide-qr-code class="h-3.5 w-3.5" />
                            {{ $lider->codigo }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-page px-2 py-1">
                            <x-lucide-cpu class="h-3.5 w-3.5" />
                            {{ $lider->tipo?->nombre ?? 'Sin tipo' }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-page px-2 py-1">
                            <x-lucide-map-pin class="h-3.5 w-3.5" />
                            {{ $modalidades[$lider->modalidad] ?? $lider->modalidad }}
                        </span>
                    </div>

                    <div class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                        <div class="rounded-xl border border-line bg-page/50 px-3 py-2">
                            <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-ink-400">Marca / modelo</p>
                            <p class="mt-0.5 truncate font-medium text-ink-700">
                                {{ trim(($lider->marca ?: '—').' '.($lider->modelo ?: '')) }}
                            </p>
                        </div>
                        <div class="rounded-xl border border-line bg-page/50 px-3 py-2">
                            <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-ink-400">Serie</p>
                            <p class="mt-0.5 truncate font-mono text-xs font-medium text-ink-700">{{ $lider->serie ?: 'Sin serie' }}</p>
                        </div>
                    </div>

                    @if ($lider->equipo_padre_id)
                        <p class="mt-3 inline-flex items-center gap-1.5 text-xs font-medium text-warning">
                            <x-lucide-unlink class="h-3.5 w-3.5" />
                            Periférico cuyo equipo padre no aparece con los filtros actuales.
                        </p>
                    @endif

                    @if ($perifericos->isNotEmpty())
                        <div class="mt-4 border-t border-line pt-3">
                            <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-ink-400">
                                Periféricos vinculados ({{ $perifericos->count() }})
                            </p>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @foreach ($perifericos as $periferico)
                                    <a href="{{ route('equipos.show', $periferico) }}"
                                       class="inline-flex items-center gap-1.5 rounded-lg border border-line bg-surface px-2 py-1 text-xs font-medium text-ink-600 hover:border-brand-600/30 hover:text-brand-700">
                                        <x-lucide-package class="h-3 w-3" />
                                        {{ $periferico->tipo?->nombre ?? 'Periférico' }}
                                        <span class="font-mono text-[10px] text-ink-400">{{ $periferico->codigo }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="mt-auto flex items-center justify-end gap-2 pt-4">
                        <x-ui.button :href="route('equipos.show', $lider)" variant="secondary" icon="eye">Ver ficha</x-ui.button>
                    </div>
                </x-ui.card>
            @endforeach
        </div>
    @else
        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Equipo</th>
                            <th>Serie</th>
                            <th>Empresa</th>
                            <th>Responsable</th>
                            <th>Ubicación</th>
                            <th>Estado</th>
                            <th>Condición</th>
                            <th class="text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($equipos as $equipo)
                            <tr wire:key="equipo-{{ $equipo->id }}">
                                <td class="font-mono text-xs font-semibold text-ink-700">{{ $equipo->codigo }}</td>
                                <td>
                                    <p class="font-semibold text-ink-900">{{ $equipo->tipo?->nombre ?? 'Sin tipo' }}</p>
                                    <p class="text-xs text-ink-500">{{ trim(($equipo->marca ?: '—').' '.($equipo->modelo ?: '')) }}</p>
                                </td>
                                <td class="font-mono text-xs text-ink-600">{{ $equipo->serie ?: '—' }}</td>
                                <td class="text-sm text-ink-600">{{ $equipo->empresa?->nombre }}</td>
                                <td class="text-sm text-ink-600">{{ $equipo->responsable?->nombres ?? '—' }}</td>
                                <td class="text-sm text-ink-600">{{ $equipo->ubicacion?->nombre ?? '—' }}</td>
                                <td>
                                    <x-ui.badge :color="$coloresEstado[$equipo->estado] ?? 'neutral'">
                                        {{ $etiquetasEstado[$equipo->estado] ?? $equipo->estado }}
                                    </x-ui.badge>
                                </td>
                                <td>
                                    <x-ui.badge :color="$equipo->condicion === 'bueno' ? 'success' : ($equipo->condicion === 'con_defecto' ? 'warning' : 'danger')">
                                        {{ $etiquetasCondicion[$equipo->condicion] ?? $equipo->condicion }}
                                    </x-ui.badge>
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-1">
                                        <x-ui.button :href="route('equipos.show', $equipo)" variant="ghost" icon="eye" class="px-2.5 py-1.5">
                                            Ficha
                                        </x-ui.button>
                                        @unless ($equipo->estaDescartado())
                                            <x-ui.button :href="route('equipos.edit', $equipo)" variant="ghost" icon="pencil" class="px-2.5 py-1.5">
                                                Editar
                                            </x-ui.button>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    @endif
</div>
