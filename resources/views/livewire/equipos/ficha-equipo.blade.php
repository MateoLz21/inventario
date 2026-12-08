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
    $etiquetasModalidad = [
        'oficina' => 'Oficina',
        'remoto' => 'Remoto',
        'almacen' => 'Almacén',
    ];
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
    $estadoEtiqueta = app(\App\Services\EtiquetaService::class)->estado($equipo);
    $formatosEtiqueta = \App\Services\EtiquetaService::FORMATOS;
@endphp

<div class="space-y-4">
    @if (session('mensaje'))
        <div class="flex items-start gap-2 rounded-xl border border-success/20 bg-success-soft px-4 py-3 text-sm text-success">
            <x-lucide-circle-check class="mt-0.5 h-4 w-4 shrink-0" />
            <span class="flex-1">{{ session('mensaje') }}</span>
        </div>
    @endif

    @if ($error)
        <div class="flex items-start gap-2 rounded-xl border border-danger/20 bg-danger-soft px-4 py-3 text-sm text-danger">
            <x-lucide-triangle-alert class="mt-0.5 h-4 w-4 shrink-0" />
            <span class="flex-1">{{ $error }}</span>
        </div>
    @endif

    <x-ui.card>
        <div class="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
            <div class="flex min-w-0 items-start gap-4">
                <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-brand-100 text-brand-700">
                    <x-dynamic-component :component="'lucide-' . ($equipo->tipo?->es_periferico ? 'package' : 'monitor')" class="h-7 w-7" />
                </span>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="font-mono text-sm font-bold text-brand-700">{{ $equipo->codigo }}</p>
                        <x-ui.badge :color="$coloresEstado[$equipo->estado] ?? 'neutral'">
                            {{ $etiquetasEstado[$equipo->estado] ?? $equipo->estado }}
                        </x-ui.badge>
                        <x-ui.badge :color="$equipo->condicion === 'bueno' ? 'success' : ($equipo->condicion === 'con_defecto' ? 'warning' : 'danger')">
                            {{ $etiquetasCondicion[$equipo->condicion] ?? $equipo->condicion }}
                        </x-ui.badge>
                    </div>
                    <h1 class="mt-1 text-2xl font-bold tracking-tight text-navy-900">
                        {{ $equipo->tipo?->nombre ?? 'Equipo' }}
                        {{ $equipo->marca ? '· '.$equipo->marca : '' }}
                        {{ $equipo->modelo ? ' '.$equipo->modelo : '' }}
                    </h1>
                    <p class="mt-1 text-sm text-ink-500">
                        {{ $equipo->empresa?->nombre }}
                        · {{ $equipo->area?->nombre ?? 'Sin área' }}
                        · {{ $equipo->ubicacion?->nombre ?? 'Sin ubicación' }}
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-ui.button :href="route('equipos.index')" variant="ghost" icon="arrow-left">Volver</x-ui.button>
                @unless ($equipo->estaDescartado())
                    <x-ui.button :href="route('equipos.edit', $equipo)" variant="secondary" icon="pencil">Editar</x-ui.button>
                    <x-ui.button wire:click="abrirBaja" variant="danger" icon="ban">Dar de baja</x-ui.button>
                @endunless
            </div>
        </div>

        @if ($equipo->condicion !== 'bueno')
            <div class="mt-4 rounded-xl border border-warning/20 bg-warning-soft px-4 py-3 text-sm text-warning">
                <strong>Condición {{ $etiquetasCondicion[$equipo->condicion] }}:</strong>
                {{ $equipo->descripcion_defecto ?: 'Sin descripción registrada.' }}
            </div>
        @endif

        @if ($equipo->estaDescartado())
            <div class="mt-4 rounded-xl border border-danger/20 bg-danger-soft px-4 py-3 text-sm text-danger">
                Equipo dado de baja el {{ $equipo->fecha_baja?->format('d/m/Y') ?? '—' }}.
                {{ $equipo->motivo_baja ?: '' }}
            </div>
        @endif
    </x-ui.card>

    <div class="grid gap-4 xl:grid-cols-3">
        <div class="space-y-4 xl:col-span-2">
            <x-ui.card>
                <h2 class="text-base font-bold text-navy-900">Datos del equipo</h2>

                <dl class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ([
                        ['Serie', $equipo->serie ?: '—', 'hash'],
                        ['Modalidad', $etiquetasModalidad[$equipo->modalidad] ?? ucfirst($equipo->modalidad), 'map-pin'],
                        ['Responsable', $equipo->responsable?->nombres ?? 'Sin responsable', 'user'],
                        ['Área', $equipo->area?->nombre ?? 'Sin área', 'layers'],
                        ['Ubicación', $equipo->ubicacion?->nombre ?? 'Sin ubicación', 'map-pin'],
                        ['Fecha de alta', $equipo->fecha_alta?->format('d/m/Y') ?? '—', 'calendar'],
                    ] as $dato)
                        <div class="rounded-xl border border-line bg-page/40 px-3 py-2.5">
                            <dt class="flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-[0.14em] text-ink-400">
                                <x-dynamic-component :component="'lucide-' . $dato[2]" class="h-3 w-3" />
                                {{ $dato[0] }}
                            </dt>
                            <dd class="mt-1 truncate text-sm font-medium text-ink-800">{{ $dato[1] }}</dd>
                        </div>
                    @endforeach
                </dl>

                @if ($equipo->caracteristicas)
                    <div class="mt-4 rounded-xl border border-line bg-page/40 px-4 py-3">
                        <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-ink-400">Características</p>
                        <p class="mt-1 whitespace-pre-line text-sm text-ink-600">{{ $equipo->caracteristicas }}</p>
                    </div>
                @endif

                @if ($equipo->notas)
                    <div class="mt-3 rounded-xl border border-line bg-page/40 px-4 py-3">
                        <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-ink-400">Notas</p>
                        <p class="mt-1 whitespace-pre-line text-sm text-ink-600">{{ $equipo->notas }}</p>
                    </div>
                @endif
            </x-ui.card>

            <x-ui.card>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-navy-900">Periféricos vinculados</h2>
                        <p class="text-sm text-ink-500">Componentes que dependen de este equipo principal.</p>
                    </div>
                    <x-ui.badge color="neutral">{{ $equipo->perifericos->count() }} registrados</x-ui.badge>
                </div>

                <div class="mt-4">
                    @if ($equipo->perifericos->isEmpty())
                        <x-ui.empty-state icon="package" title="Sin periféricos vinculados"
                                          description="Los monitores, teclados, mouse y otros periféricos asignados a la misma persona aparecerán aquí." />
                    @else
                        <div class="divide-y divide-line">
                            @foreach ($equipo->perifericos as $periferico)
                                <a href="{{ route('equipos.show', $periferico) }}"
                                   class="flex items-center justify-between gap-3 py-3 transition hover:text-brand-700">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-page text-ink-500">
                                            <x-lucide-package class="h-4 w-4" />
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-ink-800">
                                                {{ $periferico->tipo?->nombre }} {{ $periferico->marca }}
                                            </p>
                                            <p class="truncate text-xs text-ink-500">
                                                {{ $periferico->codigo }} · {{ $periferico->serie ?: 'Sin serie' }}
                                            </p>
                                        </div>
                                    </div>
                                    <x-ui.badge :color="$coloresEstado[$periferico->estado] ?? 'neutral'">
                                        {{ $etiquetasEstado[$periferico->estado] ?? $periferico->estado }}
                                    </x-ui.badge>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </x-ui.card>

            <x-ui.card>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-navy-900">Hoja de vida</h2>
                        <p class="text-sm text-ink-500">Altas, asignaciones, cambios y mantenimientos.</p>
                    </div>
                    <x-ui.badge color="neutral">{{ $equipo->historial->count() }} eventos</x-ui.badge>
                </div>

                <div class="mt-4">
                    @if ($equipo->historial->isEmpty())
                        <x-ui.empty-state icon="history" title="Sin actividad registrada"
                                          description="Los cambios del equipo aparecerán aquí en orden cronológico." />
                    @else
                        <ol class="relative space-y-4 border-l border-line pl-5">
                            @foreach ($equipo->historial as $evento)
                                <li class="relative">
                                    <span class="absolute -left-[27px] grid h-6 w-6 place-items-center rounded-full border border-line bg-surface text-ink-500">
                                        <x-dynamic-component :component="'lucide-' . ($iconosEvento[$evento->evento] ?? 'circle')" class="h-3 w-3" />
                                    </span>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-sm font-semibold text-ink-800">
                                            {{ \App\Models\HistorialEquipo::labelEvento($evento->evento) }}
                                        </p>
                                        <span class="text-xs text-ink-400">{{ $evento->fecha_evento?->format('d/m/Y H:i') }}</span>
                                    </div>
                                    <p class="mt-0.5 text-sm text-ink-600">{{ $evento->detalle }}</p>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </div>
            </x-ui.card>
        </div>

        <div class="space-y-4">
            <div class="rounded-card border border-navy-800 bg-navy-900 p-5 text-white shadow-card">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-white/50">Etiqueta del equipo</p>
                        <p class="mt-1 font-mono text-xl font-bold">{{ $equipo->codigo }}</p>
                    </div>
                    <x-lucide-tag class="h-8 w-8 text-white/60" />
                </div>
                <div class="mt-4 space-y-1 text-xs text-white/70">
                    <p>{{ $equipo->empresa?->nombre }}</p>
                    <p>{{ $equipo->tipo?->nombre }} · {{ $equipo->marca ?: 'Sin marca' }}</p>
                    <p>{{ $equipo->responsable?->nombres ?? 'Sin responsable' }}</p>
                </div>
                <div class="mt-3 flex items-center justify-between gap-2 rounded-lg bg-white/5 px-3 py-2 text-xs">
                    <span class="text-white/60">{{ $formatosEtiqueta[$estadoEtiqueta['formato']] ?? 'Etiqueta' }}</span>
                    <span class="font-semibold {{ $estadoEtiqueta['estado'] === 'al_dia' ? 'text-emerald-300' : ($estadoEtiqueta['estado'] === 'desactualizada' ? 'text-rose-300' : 'text-amber-300') }}">
                        {{ $estadoEtiqueta['label'] }}
                    </span>
                </div>
                @if ($estadoEtiqueta['ultimo'])
                    <p class="mt-2 text-[11px] text-white/45">
                        Última impresión: {{ $estadoEtiqueta['ultimo']->fecha_ticket?->format('d/m/Y') }}
                    </p>
                @endif
                <a href="{{ route('etiquetas.pdf', ['equipo' => $equipo->id, 'formato' => 'auto']) }}"
                   class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-xl border border-white/20 bg-white/5 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/10">
                    <x-lucide-printer class="h-4 w-4 shrink-0" />
                    {{ $estadoEtiqueta['estado'] === 'sin_etiqueta' ? 'Imprimir etiqueta' : 'Reimprimir etiqueta' }}
                </a>
                <a href="{{ route('etiquetas.index', ['equipo' => $equipo->id]) }}"
                   class="mt-2 block text-center text-[11px] font-semibold text-white/55 hover:text-white">
                    Elegir formato o imprimir en lote
                </a>
            </div>

            <x-ui.card>
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-navy-900">Mantenimiento</h2>
                    <x-ui.badge :color="$equipo->lleva_mantenimiento && ! $equipo->estaDescartado() ? 'brand' : 'neutral'">
                        {{ $equipo->estaDescartado() ? 'No aplica' : ($equipo->lleva_mantenimiento ? 'Programado' : 'No lleva') }}
                    </x-ui.badge>
                </div>

                @if ($equipo->estaDescartado())
                    <p class="mt-3 text-sm text-ink-500">Equipo dado de baja; no tiene mantenimiento programado.</p>
                @elseif (! $equipo->lleva_mantenimiento)
                    <p class="mt-3 text-sm text-ink-500">Este equipo no tiene mantenimiento programado.</p>
                @elseif ($equipo->mantenimientoPendiente)
                    @php $programado = $equipo->mantenimientoPendiente; @endphp
                    <div class="mt-3 space-y-2 text-sm">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-ink-500">Frecuencia</span>
                            <span class="font-semibold text-ink-800">Cada {{ $programado->frecuencia_meses }} meses</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-ink-500">Próxima fecha</span>
                            <span class="font-semibold {{ $programado->estaVencido() ? 'text-danger' : 'text-ink-800' }}">
                                {{ $programado->fecha_programada->format('d/m/Y') }}
                            </span>
                        </div>
                        @if ($programado->estaVencido())
                            <x-ui.badge color="danger" icon="alert-triangle">Vencido</x-ui.badge>
                        @endif
                    </div>
                @else
                    <p class="mt-3 text-sm text-ink-500">Sin programación pendiente.</p>
                @endif

                <x-ui.button :href="route('mantenimiento.index')" variant="secondary" icon="calendar-days" class="mt-4 w-full">
                    Ver agenda
                </x-ui.button>
                <p class="mt-2 text-center text-[10px] text-ink-400">El calendario completo se habilita en la Fase 5.</p>
            </x-ui.card>

            @if ($equipo->equipoPadre)
                <x-ui.card>
                    <h2 class="text-base font-bold text-navy-900">Equipo padre</h2>
                    <a href="{{ route('equipos.show', $equipo->equipoPadre) }}"
                       class="mt-3 flex items-center gap-3 rounded-xl border border-line bg-page/40 p-3 hover:border-brand-600/30">
                        <span class="grid h-9 w-9 place-items-center rounded-lg bg-brand-100 text-brand-700">
                            <x-lucide-monitor class="h-4 w-4" />
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-ink-800">{{ $equipo->equipoPadre->tipo?->nombre }}</p>
                            <p class="truncate font-mono text-xs text-ink-500">{{ $equipo->equipoPadre->codigo }}</p>
                        </div>
                    </a>
                </x-ui.card>
            @endif

            <x-ui.card>
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-navy-900">Piezas</h2>
                    <x-ui.badge color="neutral">Fase 6</x-ui.badge>
                </div>
                <div class="mt-3">
                    <x-ui.empty-state icon="package-search" title="Sin piezas registradas"
                                      description="Los cambios de piezas y su trazabilidad se habilitan en la Fase 6." />
                </div>
            </x-ui.card>

            <x-ui.card>
                <h2 class="text-base font-bold text-navy-900">Historial de códigos</h2>
                <div class="mt-3 space-y-2">
                    @forelse ($equipo->codigos as $codigo)
                        <div class="flex items-center justify-between gap-2 rounded-lg border border-line bg-page/40 px-3 py-2">
                            <span class="font-mono text-xs font-semibold text-ink-700">{{ $codigo->codigo }}</span>
                            <span class="text-xs text-ink-500">{{ $codigo->vigente_desde?->format('d/m/Y') }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-ink-500">Sin códigos registrados.</p>
                    @endforelse
                </div>
            </x-ui.card>
        </div>
    </div>

    <x-ui.modal :show="$showBaja" title="Dar de baja el equipo" close="cerrarBaja"
                description="El equipo quedará como descartado y se detendrá su mantenimiento programado.">
        <form id="baja-form" wire:submit="confirmarBaja" class="space-y-4">
            <div class="rounded-xl border border-danger/20 bg-danger-soft px-4 py-3 text-sm text-danger">
                <p class="font-semibold">{{ $equipo->codigo }} · {{ $equipo->tipo?->nombre }}</p>
                <p class="mt-0.5 text-danger/80">Esta acción no se puede deshacer desde la ficha.</p>
            </div>

            <x-ui.textarea label="Motivo de la baja" name="motivoBaja" wire:model="motivoBaja" rows="3"
                           placeholder="Equipo obsoleto, daño irreparable, pérdida…" />
        </form>

        <x-slot:footer>
            <x-ui.button variant="secondary" wire:click="cerrarBaja">Cancelar</x-ui.button>
            <x-ui.button type="submit" form="baja-form" variant="danger" icon="ban"
                         wire:loading.attr="disabled" wire:target="confirmarBaja">
                Confirmar baja
            </x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
