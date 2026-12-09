@php
    $iconosTipo = [
        'entrega' => 'arrow-right-left',
        'devolucion' => 'undo-2',
        'traslado' => 'truck',
        'transferencia' => 'building-2',
    ];
    $coloresFirma = [
        true => 'success',
        false => 'warning',
    ];
    $titulosModal = [
        'entrega' => 'Nueva entrega',
        'devolucion' => 'Registrar devolución',
        'transferencia' => 'Transferir equipos',
    ];
@endphp

<div class="space-y-4">
    @if ($mensaje)
        <div class="flex items-start gap-2 rounded-xl border border-success/20 bg-success-soft px-4 py-3 text-sm text-success">
            <x-lucide-circle-check class="mt-0.5 h-4 w-4 shrink-0" />
            <span class="flex-1">{{ $mensaje }}</span>
            <button type="button" wire:click="$set('mensaje', null)" class="text-success/70 hover:text-success">
                <x-lucide-x class="h-4 w-4" />
            </button>
        </div>
    @endif

    @if ($error)
        <div class="flex items-start gap-2 rounded-xl border border-danger/20 bg-danger-soft px-4 py-3 text-sm text-danger">
            <x-lucide-triangle-alert class="mt-0.5 h-4 w-4 shrink-0" />
            <span class="flex-1">{{ $error }}</span>
            <button type="button" wire:click="$set('error', null)" class="text-danger/70 hover:text-danger">
                <x-lucide-x class="h-4 w-4" />
            </button>
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-3">
        <x-ui.stat-card label="Entregas sin devolver" :value="$totalAbiertas" icon="arrow-left-right" tone="brand" hint="Asignaciones abiertas" />
        <x-ui.stat-card label="Con más de 30 días" :value="$totalVencidas" icon="alarm-clock" tone="warning" hint="Pendientes de devolución" />
        <x-ui.stat-card label="Actas sin firmar" :value="$totalSinFirmar" icon="file-signature" tone="danger" hint="Registra fecha y observaciones al aceptar" />
    </div>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div class="flex flex-col gap-3 border-b border-line px-5 py-4 xl:flex-row xl:items-center xl:justify-between">
            <div class="inline-flex self-start rounded-xl border border-line bg-page p-0.5">
                <button type="button" wire:click="$set('tab', 'movimientos')"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $tab === 'movimientos' ? 'bg-surface text-navy-900 shadow-sm' : 'text-ink-500 hover:text-ink-900' }}">
                    <x-lucide-scroll-text class="h-3.5 w-3.5" />
                    Movimientos
                </button>
                <button type="button" wire:click="$set('tab', 'asignaciones')"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $tab === 'asignaciones' ? 'bg-surface text-navy-900 shadow-sm' : 'text-ink-500 hover:text-ink-900' }}">
                    <x-lucide-users class="h-3.5 w-3.5" />
                    Asignaciones abiertas
                    <span class="rounded-full bg-brand-100 px-1.5 py-0.5 text-[10px] text-brand-700">{{ $totalAbiertas }}</span>
                </button>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-ui.button wire:click="abrirNueva('entrega')" icon="plus">Nueva entrega</x-ui.button>
                <x-ui.button wire:click="abrirNueva('devolucion')" variant="secondary" icon="undo-2">Devolución</x-ui.button>
                <x-ui.button wire:click="abrirNueva('transferencia')" variant="secondary" icon="building-2">Transferencia</x-ui.button>
            </div>
        </div>

        @if ($tab === 'movimientos')
            <div class="flex flex-col gap-3 border-b border-line px-5 py-4 xl:flex-row xl:items-end xl:justify-between">
                <div class="flex flex-col gap-2 sm:flex-row">
                    <div class="relative w-full sm:w-72">
                        <x-lucide-search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
                        <input type="search" wire:model.live.debounce.300ms="buscar"
                               placeholder="Buscar folio, empleado o código"
                               class="field pl-10">
                    </div>
                    <select wire:model.live="empresaFiltro" class="field sm:w-52">
                        <option value="">Todas las empresas</option>
                        @foreach ($empresas as $empresa)
                            <option value="{{ $empresa->id }}">{{ $empresa->nombre }}</option>
                        @endforeach
                    </select>
                    <select wire:model.live="tipoFiltro" class="field sm:w-44">
                        <option value="">Todos los tipos</option>
                        @foreach (\App\Models\Movimiento::TIPOS as $valor => $etiqueta)
                            <option value="{{ $valor }}">{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                    <select wire:model.live="firmaFiltro" class="field sm:w-44">
                        <option value="">Todas las actas</option>
                        <option value="pendientes">Sin firmar</option>
                        <option value="firmadas">Firmadas</option>
                    </select>
                </div>
                <span class="text-xs text-ink-500">{{ $movimientos->count() }} movimientos recientes</span>
            </div>

            <div class="p-5">
                @if ($movimientos->isEmpty())
                    <x-ui.empty-state icon="arrow-left-right" title="Sin movimientos"
                                      description="Registra una entrega para abrir una asignación y descargar su acta en Excel.">
                        <x-slot:action>
                            <x-ui.button wire:click="abrirNueva('entrega')" icon="plus">Nueva entrega</x-ui.button>
                        </x-slot:action>
                    </x-ui.empty-state>
                @else
                    <div class="space-y-3">
                        @foreach ($movimientos as $movimiento)
                            <div wire:key="movimiento-{{ $movimiento->id }}"
                                 class="rounded-xl border border-line bg-page/35 p-4">
                                <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                                    <div class="flex min-w-0 items-start gap-3">
                                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-100 text-brand-700">
                                            <x-dynamic-component :component="'lucide-' . ($iconosTipo[$movimiento->tipo] ?? 'arrow-left-right')" class="h-5 w-5" />
                                        </span>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="font-mono text-sm font-bold text-navy-900">{{ $movimiento->folio }}</span>
                                                <x-ui.badge color="brand">{{ $movimiento->etiquetaTipo() }}</x-ui.badge>
                                                <x-ui.badge :color="$coloresFirma[$movimiento->estaFirmada()]">
                                                    {{ $movimiento->estaFirmada() ? 'Acta firmada' : 'Acta pendiente' }}
                                                </x-ui.badge>
                                            </div>
                                            <p class="mt-1 text-xs text-ink-500">
                                                {{ $movimiento->fecha?->format('d/m/Y') }}
                                                &middot; {{ $movimiento->empresa?->nombre }}
                                                @if ($movimiento->empresaDestino)
                                                    <span class="font-semibold text-brand-700">&rarr; {{ $movimiento->empresaDestino->nombre }}</span>
                                                @elseif ($movimiento->empleado)
                                                    &middot; {{ $movimiento->empleado->nombres }}
                                                @endif
                                            </p>
                                            <div class="mt-2 flex flex-wrap gap-1.5">
                                                @foreach ($movimiento->detalles as $detalle)
                                                    <span class="inline-flex items-center gap-1 rounded-lg bg-surface px-2 py-1 text-[11px] text-ink-600 ring-1 ring-line">
                                                        <span class="font-mono font-semibold">{{ $detalle->equipo?->codigo }}</span>
                                                        @if ($detalle->codigo_anterior && $detalle->codigo_nuevo)
                                                            <span class="text-ink-400">({{ $detalle->codigo_anterior }} &rarr; {{ $detalle->codigo_nuevo }})</span>
                                                        @endif
                                                        <span class="text-ink-400">&middot; {{ \App\Services\MovimientoService::CONDICIONES[$detalle->condicion] ?? $detalle->condicion }}</span>
                                                    </span>
                                                @endforeach
                                            </div>
                                            @if ($movimiento->estaFirmada())
                                                <p class="mt-2 inline-flex items-center gap-1.5 text-xs text-success">
                                                    <x-lucide-archive class="h-3.5 w-3.5" />
                                                    Firmada el {{ $movimiento->fecha_firma?->format('d/m/Y') }}
                                                    @if ($movimiento->observaciones_firma)
                                                        &middot; {{ $movimiento->observaciones_firma }}
                                                    @endif
                                                </p>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                                        <x-ui.button :href="route('entregas.acta', $movimiento)" variant="secondary" icon="download">
                                            Acta Excel
                                        </x-ui.button>
                                        @unless ($movimiento->estaFirmada())
                                            <x-ui.button wire:click="abrirFirma({{ $movimiento->id }})" icon="file-signature">
                                                Registrar firma
                                            </x-ui.button>
                                        @endunless
                                    </div>
                                </div>
                                @if ($movimiento->tipo === 'transferencia')
                                    <p class="mt-3 flex items-start gap-1.5 text-xs font-medium text-warning">
                                        <x-lucide-printer class="mt-0.5 h-3.5 w-3.5 shrink-0" />
                                        Transferencia con código nuevo: reimprime las etiquetas de los equipos.
                                    </p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @else
            <div class="p-5">
                @if ($asignaciones->isEmpty())
                    <x-ui.empty-state icon="users" title="Sin asignaciones abiertas"
                                      description="Las entregas registradas aparecerán aquí hasta que se registre su devolución." />
                @else
                    <div class="space-y-4">
                        @foreach ($asignaciones as $grupo)
                            @php $empleado = $grupo->first()?->empleado; @endphp
                            <div wire:key="empleado-{{ $empleado?->id ?? $loop->index }}"
                                 class="rounded-xl border border-line bg-page/35 p-4">
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                    <div class="flex min-w-0 items-start gap-3">
                                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-brand-100 text-xs font-bold text-brand-700">
                                            {{ mb_substr($empleado?->nombres ?? '?', 0, 1) }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="font-semibold text-ink-900">{{ $empleado?->nombres ?? 'Sin empleado' }}</p>
                                            <p class="text-xs text-ink-500">
                                                {{ $empleado?->empresa?->nombre }}
                                                @if ($empleado?->area)
                                                    &middot; {{ $empleado->area->nombre }}
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-ui.badge color="info">{{ $grupo->count() }} {{ $grupo->count() === 1 ? 'equipo' : 'equipos' }}</x-ui.badge>
                                        @if ($empleado)
                                            <x-ui.button wire:click="iniciarDevolucionEmpleado({{ $empleado->id }})" variant="secondary" icon="undo-2">
                                                Registrar devolución
                                            </x-ui.button>
                                        @endif
                                    </div>
                                </div>

                                <div class="mt-3 divide-y divide-line rounded-xl border border-line bg-surface">
                                    @foreach ($grupo as $asignacion)
                                        <div class="flex flex-col gap-2 px-3 py-2.5 sm:flex-row sm:items-center sm:justify-between" wire:key="asignacion-{{ $asignacion->id }}">
                                            <div class="flex min-w-0 items-center gap-2.5">
                                                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-page text-ink-500">
                                                    <x-lucide-monitor class="h-4 w-4" />
                                                </span>
                                                <div class="min-w-0">
                                                    <p class="truncate font-mono text-xs font-semibold text-ink-800">{{ $asignacion->equipo?->codigo }}</p>
                                                    <p class="truncate text-xs text-ink-500">
                                                        {{ $asignacion->equipo?->tipo?->nombre }}
                                                        @if ($asignacion->equipo?->marca || $asignacion->equipo?->modelo)
                                                            &middot; {{ trim(($asignacion->equipo->marca ?? '').' '.($asignacion->equipo->modelo ?? '')) }}
                                                        @endif
                                                    </p>
                                                </div>
                                            </div>
                                            <div class="flex flex-wrap items-center gap-2 text-xs text-ink-500">
                                                <span>Entregado el {{ $asignacion->fecha_entrega?->format('d/m/Y') }}</span>
                                                @if ($asignacion->diasPendientes() > 30)
                                                    <x-ui.badge color="warning">{{ $asignacion->diasPendientes() }} días</x-ui.badge>
                                                @else
                                                    <x-ui.badge color="neutral">{{ $asignacion->diasPendientes() }} días</x-ui.badge>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </x-ui.card>

    <x-ui.modal :show="$showModal" :title="$titulosModal[$tipo] ?? 'Movimiento'"
                description="Completa los pasos para registrar el movimiento."
                close="cerrarModal" max-width="max-w-3xl">
        <div class="mb-5 flex items-center gap-2">
            @foreach ([1 => 'Datos', 2 => 'Equipos', 3 => 'Confirmación'] as $numero => $etiqueta)
                <div class="flex items-center gap-2 {{ $loop->last ? '' : 'flex-1' }}">
                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full text-xs font-bold {{ $paso >= $numero ? 'bg-brand-600 text-white' : 'bg-page text-ink-400' }}">
                        {{ $numero }}
                    </span>
                    <span class="text-xs font-semibold {{ $paso >= $numero ? 'text-ink-800' : 'text-ink-400' }}">{{ $etiqueta }}</span>
                    @unless ($loop->last)
                        <span class="hidden h-px flex-1 bg-line sm:block"></span>
                    @endunless
                </div>
            @endforeach
        </div>

        <form id="movimiento-form" wire:submit="guardar" class="space-y-4">
            @if ($paso === 1)
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.select label="{{ $tipo === 'transferencia' ? 'Empresa de origen' : 'Empresa' }}" name="empresaId" wire:model.live="empresaId">
                        <option value="">Selecciona una empresa</option>
                        @foreach ($empresas as $empresa)
                            <option value="{{ $empresa->id }}">{{ $empresa->nombre }}</option>
                        @endforeach
                    </x-ui.select>

                    @if ($tipo === 'transferencia')
                        <x-ui.select label="Empresa de destino" name="empresaDestinoId" wire:model="empresaDestinoId">
                            <option value="">Selecciona la empresa destino</option>
                            @foreach ($empresas as $empresa)
                                @if ((string) $empresa->id !== (string) $empresaId)
                                    <option value="{{ $empresa->id }}">{{ $empresa->nombre }}</option>
                                @endif
                            @endforeach
                        </x-ui.select>
                    @else
                        <x-ui.select label="Responsable" name="empleadoId" wire:model.live="empleadoId">
                            <option value="">Selecciona un empleado</option>
                            @foreach ($empleadosFormulario as $empleado)
                                <option value="{{ $empleado->id }}">{{ $empleado->nombres }}</option>
                            @endforeach
                        </x-ui.select>
                    @endif

                    <x-ui.input label="Fecha" name="fecha" type="date" wire:model="fecha" />

                    @if ($tipo !== 'transferencia')
                        <x-ui.select label="Área de destino (opcional)" name="areaId" wire:model="areaId">
                            <option value="">Usar el área del responsable</option>
                            @foreach ($areasFormulario as $area)
                                <option value="{{ $area->id }}">{{ $area->nombre }}</option>
                            @endforeach
                        </x-ui.select>

                        <x-ui.select label="Ubicación (opcional)" name="ubicacionId" wire:model="ubicacionId" class="sm:col-span-2">
                            <option value="">Mantener o dejar sin ubicación</option>
                            @foreach ($ubicacionesFormulario as $ubicacion)
                                <option value="{{ $ubicacion->id }}">{{ $ubicacion->nombre }}</option>
                            @endforeach
                        </x-ui.select>
                    @endif
                </div>

                @if ($tipo !== 'transferencia' && $empleadoId === '' && $empleadosFormulario->isEmpty())
                    <div class="flex items-start gap-2 rounded-xl border border-warning/20 bg-warning-soft px-3.5 py-2.5 text-sm text-warning">
                        <x-lucide-triangle-alert class="mt-0.5 h-4 w-4 shrink-0" />
                        <p>
                            Esta empresa no tiene empleados activos{{ $tipo === 'devolucion' ? ' con entregas pendientes' : '' }}.
                            @if ($tipo === 'entrega')
                                <a href="{{ route('empleados.index') }}" class="font-semibold underline">Registra un empleado primero</a>.
                            @endif
                        </p>
                    </div>
                @endif

                @if ($tipo === 'transferencia')
                    <div class="flex items-start gap-2 rounded-xl border border-info/20 bg-info-soft px-3.5 py-2.5 text-sm text-info">
                        <x-lucide-info class="mt-0.5 h-4 w-4 shrink-0" />
                        <p>La transferencia genera códigos nuevos para la empresa destino. Las etiquetas anteriores quedan en el historial.</p>
                    </div>
                @endif
            @elseif ($paso === 2)
                @error('equipoIds')
                    <div class="rounded-xl border border-danger/20 bg-danger-soft px-3.5 py-2.5 text-sm text-danger">{{ $message }}</div>
                @enderror

                @if ($tipo === 'devolucion')
                    @if ($asignacionesDevolucion->isEmpty())
                        <x-ui.empty-state icon="inbox" title="Sin equipos pendientes"
                                          description="Este empleado no tiene asignaciones abiertas para devolver." />
                    @else
                        <div class="space-y-2">
                            @foreach ($asignacionesDevolucion as $asignacion)
                                <div class="rounded-xl border border-line bg-page/35 p-3" wire:key="devolucion-{{ $asignacion->id }}">
                                    <label class="flex cursor-pointer items-start gap-3">
                                        <input type="checkbox" wire:model.live="equipoIds" value="{{ $asignacion->equipo_id }}"
                                               class="mt-1 h-4 w-4 rounded border-line text-brand-600 focus:ring-brand-600">
                                        <span class="min-w-0 flex-1">
                                            <span class="block font-mono text-sm font-semibold text-ink-800">{{ $asignacion->equipo?->codigo }}</span>
                                            <span class="block text-xs text-ink-500">
                                                {{ $asignacion->equipo?->tipo?->nombre }}
                                                @if ($asignacion->equipo?->marca || $asignacion->equipo?->modelo)
                                                    &middot; {{ trim(($asignacion->equipo->marca ?? '').' '.($asignacion->equipo->modelo ?? '')) }}
                                                @endif
                                                &middot; entregado el {{ $asignacion->fecha_entrega?->format('d/m/Y') }}
                                            </span>
                                        </span>
                                    </label>

                                    @if (in_array($asignacion->equipo_id, $equipoIds))
                                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                            <x-ui.select label="Condición al devolver" name="condiciones.{{ $asignacion->equipo_id }}" wire:model="condiciones.{{ $asignacion->equipo_id }}">
                                                @foreach (\App\Services\MovimientoService::CONDICIONES as $valor => $etiqueta)
                                                    <option value="{{ $valor }}">{{ $etiqueta }}</option>
                                                @endforeach
                                            </x-ui.select>
                                            <x-ui.input label="Nota de condición (opcional)" name="notas.{{ $asignacion->equipo_id }}" wire:model="notas.{{ $asignacion->equipo_id }}" maxlength="500" />
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                @elseif ($tipo === 'transferencia')
                    <label class="flex cursor-pointer items-start gap-2 rounded-xl border border-line bg-page/35 p-3 text-sm text-ink-600">
                        <input type="checkbox" wire:model="incluirPerifericos" class="mt-0.5 h-4 w-4 rounded border-line text-brand-600 focus:ring-brand-600">
                        <span>Si selecciono una PC o laptop, incluir sus periféricos vinculados activos.</span>
                    </label>

                    @if ($equiposFormulario->isEmpty())
                        <x-ui.empty-state icon="monitor-off" title="Sin equipos disponibles"
                                          description="No hay equipos activos en la empresa de origen." />
                    @else
                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach ($equiposFormulario as $equipo)
                                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line bg-page/35 p-3" wire:key="transferir-{{ $equipo->id }}">
                                    <input type="checkbox" wire:model="equipoIds" value="{{ $equipo->id }}"
                                           class="mt-1 h-4 w-4 rounded border-line text-brand-600 focus:ring-brand-600">
                                    <span class="min-w-0">
                                        <span class="block font-mono text-sm font-semibold text-ink-800">{{ $equipo->codigo }}</span>
                                        <span class="block text-xs text-ink-500">
                                            {{ $equipo->tipo?->nombre }}
                                            @if ($equipo->marca || $equipo->modelo)
                                                &middot; {{ trim(($equipo->marca ?? '').' '.($equipo->modelo ?? '')) }}
                                            @endif
                                        </span>
                                        <span class="mt-1 block text-[11px] text-ink-400">
                                            {{ $equipo->asignacionAbierta?->empleado?->nombres ? 'Asignado a '.$equipo->asignacionAbierta->empleado->nombres : ucfirst(str_replace('_', ' ', $equipo->estado)) }}
                                        </span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                @else
                    @if ($equiposFormulario->isEmpty())
                        <x-ui.empty-state icon="monitor-off" title="Sin equipos disponibles"
                                          description="No hay equipos en almacén disponibles para entregar en esta empresa." />
                    @else
                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach ($equiposFormulario as $equipo)
                                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line bg-page/35 p-3" wire:key="entregar-{{ $equipo->id }}">
                                    <input type="checkbox" wire:model="equipoIds" value="{{ $equipo->id }}"
                                           class="mt-1 h-4 w-4 rounded border-line text-brand-600 focus:ring-brand-600">
                                    <span class="min-w-0">
                                        <span class="block font-mono text-sm font-semibold text-ink-800">{{ $equipo->codigo }}</span>
                                        <span class="block text-xs text-ink-500">
                                            {{ $equipo->tipo?->nombre }}
                                            @if ($equipo->marca || $equipo->modelo)
                                                &middot; {{ trim(($equipo->marca ?? '').' '.($equipo->modelo ?? '')) }}
                                            @endif
                                        </span>
                                        <span class="mt-1 flex items-center gap-1 text-[11px] text-ink-400">
                                            <x-lucide-map-pin class="h-3 w-3" />
                                            {{ $equipo->ubicacion?->nombre ?? 'Sin ubicación' }}
                                            &middot; {{ \App\Services\MovimientoService::CONDICIONES[$equipo->condicion] ?? $equipo->condicion }}
                                        </span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                @endif
            @else
                <div class="space-y-3 rounded-xl border border-line bg-page/35 p-4 text-sm">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-ink-500">Tipo</span>
                        <span class="font-semibold text-ink-800">{{ \App\Models\Movimiento::TIPOS[$tipo] ?? $tipo }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-ink-500">Fecha</span>
                        <span class="font-semibold text-ink-800">{{ \Illuminate\Support\Carbon::parse($fecha)->format('d/m/Y') }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-ink-500">{{ $tipo === 'transferencia' ? 'Origen / destino' : 'Empresa / responsable' }}</span>
                        <span class="text-right font-semibold text-ink-800">
                            {{ \App\Models\Empresa::find($empresaId)?->nombre ?? 'Sin empresa' }}
                            @if ($tipo === 'transferencia')
                                &rarr; {{ \App\Models\Empresa::find($empresaDestinoId)?->nombre ?? 'Sin destino' }}
                            @else
                                &middot; {{ \App\Models\Empleado::find($empleadoId)?->nombres ?? 'Sin responsable' }}
                            @endif
                        </span>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <span class="text-ink-500">Equipos</span>
                        <span class="text-right font-semibold text-ink-800">{{ count($equipoIds) }} seleccionados</span>
                    </div>

                    <div class="border-t border-line pt-3">
                        <x-ui.textarea label="Observaciones" name="observaciones" wire:model="observaciones" rows="3"
                                       placeholder="Detalle adicional del movimiento" />
                    </div>

                    @if ($tipo === 'devolucion')
                        <label class="flex cursor-pointer items-start gap-2 text-xs text-ink-600">
                            <input type="checkbox" wire:model="aceptaDefecto" class="mt-0.5 h-4 w-4 rounded border-line text-brand-600 focus:ring-brand-600">
                            <span>El responsable acepta la condición registrada de los equipos.</span>
                        </label>
                    @endif

                    @if ($tipo === 'transferencia')
                        <div class="flex items-start gap-2 rounded-xl border border-warning/20 bg-warning-soft px-3.5 py-2.5 text-xs text-warning">
                            <x-lucide-printer class="mt-0.5 h-3.5 w-3.5 shrink-0" />
                            <span>Al guardar se generarán códigos nuevos. Descarga el acta e imprime las etiquetas actualizadas.</span>
                        </div>
                    @endif
                </div>
            @endif
        </form>

        <x-slot:footer>
            <x-ui.button variant="secondary" wire:click="cerrarModal">Cancelar</x-ui.button>
            @if ($paso > 1)
                <x-ui.button variant="ghost" wire:click="atras" icon="arrow-left">Atrás</x-ui.button>
            @endif
            @if ($paso < 3)
                <x-ui.button wire:click="siguiente" icon="arrow-right">Continuar</x-ui.button>
            @else
                <x-ui.button type="submit" form="movimiento-form" icon="save" wire:loading.attr="disabled" wire:target="guardar">
                    <span wire:loading.remove wire:target="guardar">Registrar {{ \App\Models\Movimiento::TIPOS[$tipo] ?? 'movimiento' }}</span>
                    <span wire:loading wire:target="guardar">Guardando...</span>
                </x-ui.button>
            @endif
        </x-slot:footer>
    </x-ui.modal>

    @if ($showFirma && $firmando)
        <x-ui.modal :show="$showFirma" title="Registrar acta firmada" description="Registra la fecha de firma y las observaciones al aceptar."
                    close="cerrarFirma" max-width="max-w-lg">
            <form id="firma-form" wire:submit="guardarFirma" class="space-y-4">
                <div class="rounded-xl border border-line bg-page/35 p-3 text-sm">
                    <p class="font-mono font-semibold text-ink-800">{{ $firmando->folio }}</p>
                    <p class="mt-0.5 text-xs text-ink-500">{{ $firmando->etiquetaTipo() }} &middot; {{ $firmando->fecha?->format('d/m/Y') }}</p>
                </div>

                <x-ui.input label="Fecha de firma" name="fechaFirma" type="date" wire:model="fechaFirma" />
                <x-ui.textarea label="Observaciones al aceptar" name="observacionesFirma" wire:model="observacionesFirma" rows="3"
                               placeholder="Ej. El empleado acepta el equipo con marcas de uso." maxlength="2000" />
            </form>

            <x-slot:footer>
                <x-ui.button variant="secondary" wire:click="cerrarFirma">Cancelar</x-ui.button>
                <x-ui.button type="submit" form="firma-form" icon="check" wire:loading.attr="disabled" wire:target="guardarFirma">
                    <span wire:loading.remove wire:target="guardarFirma">Guardar firma</span>
                    <span wire:loading wire:target="guardarFirma">Guardando...</span>
                </x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    @endif
</div>
