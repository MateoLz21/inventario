<div class="space-y-4">
    @if ($errors->any())
        <div class="flex items-start gap-2 rounded-xl border border-danger/20 bg-danger-soft px-4 py-3 text-sm text-danger">
            <x-lucide-triangle-alert class="mt-0.5 h-4 w-4 shrink-0" />
            <span class="flex-1">{{ $errors->first() }}</span>
        </div>
    @endif

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat-card label="Equipos filtrados" :value="$filas->count()" icon="tags" tone="brand"
                        hint="Selecciona los que quieres imprimir" />
        <x-ui.stat-card label="Sin etiqueta" :value="$conteos['sin_etiqueta']" icon="tag" tone="warning"
                        hint="Nunca se han impreso con su formato actual" />
        <x-ui.stat-card label="Desactualizadas" :value="$conteos['desactualizada']" icon="triangle-alert" tone="danger"
                        hint="Cambió el código o la programación" />
        <x-ui.stat-card label="Al día" :value="$conteos['al_dia']" icon="circle-check" tone="success"
                        hint="La última impresión coincide con los datos" />
    </div>

    <x-ui.card>
        <div class="grid gap-3 lg:grid-cols-4">
            <div class="relative lg:col-span-2">
                <x-lucide-search class="pointer-events-none absolute left-3.5 top-[42px] h-4 w-4 -translate-y-1/2 text-ink-400" />
                <x-ui.input label="Buscar" name="buscar" wire:model.live.debounce.400ms="buscar"
                            placeholder="Código, serie, marca, modelo o responsable" class="pl-10" />
            </div>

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
        </div>

        <div class="mt-3 flex flex-wrap items-end justify-between gap-3">
            <div class="w-full sm:w-64">
                <x-ui.select label="Estado de etiqueta" name="estadoFiltro" wire:model.live="estadoFiltro">
                    <option value="">Todos</option>
                    @foreach ($estadosEtiqueta as $valor => $etiqueta)
                        <option value="{{ $valor }}">{{ $etiqueta }}</option>
                    @endforeach
                </x-ui.select>
            </div>

            <button type="button" wire:click="limpiarFiltros"
                    class="inline-flex items-center gap-1.5 pb-2.5 text-sm font-semibold text-brand-700 hover:text-brand-800">
                <x-lucide-filter-x class="h-4 w-4" />
                Limpiar filtros
            </button>
        </div>
    </x-ui.card>

    <div class="grid gap-4 xl:grid-cols-3">
        <div class="xl:col-span-2">
            <x-ui.card padding="p-0">
                <div class="flex flex-col gap-3 border-b border-line px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h2 class="text-base font-bold text-navy-900">Equipos</h2>
                        <p class="text-sm text-ink-500">
                            {{ $equiposSeleccionados->count() }} {{ $equiposSeleccionados->count() === 1 ? 'seleccionado' : 'seleccionados' }}
                            de {{ $filas->count() }} visibles.
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <x-ui.button variant="secondary" icon="check-square" wire:click="seleccionarVisibles">
                            Seleccionar visibles
                        </x-ui.button>
                        <x-ui.button variant="secondary" icon="triangle-alert" wire:click="seleccionarPendientes">
                            Pendientes
                        </x-ui.button>
                        <x-ui.button variant="ghost" icon="x" wire:click="limpiarSeleccion">
                            Limpiar
                        </x-ui.button>
                    </div>
                </div>

                @if ($filas->isEmpty())
                    <div class="p-5">
                        <x-ui.empty-state icon="tags" title="Sin equipos para mostrar"
                                          description="Ajusta los filtros o registra equipos para generar sus etiquetas.">
                            <x-slot:action>
                                <x-ui.button :href="route('equipos.create')" icon="plus">Nuevo equipo</x-ui.button>
                            </x-slot:action>
                        </x-ui.empty-state>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="table-base">
                            <thead>
                                <tr>
                                    <th class="w-10"></th>
                                    <th>Equipo</th>
                                    <th>Empresa / responsable</th>
                                    <th>Última impresión</th>
                                    <th>Etiqueta</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($filas as $fila)
                                    @php
                                        $equipo = $fila['equipo'];
                                        $etiqueta = $fila['etiqueta'];
                                        $ultimo = $etiqueta['ultimo'];
                                    @endphp

                                    <tr wire:key="etiqueta-equipo-{{ $equipo->id }}">
                                        <td>
                                            <input type="checkbox" value="{{ $equipo->id }}"
                                                   wire:model.live="seleccionados"
                                                   class="h-4 w-4 rounded border-line text-brand-600 focus:ring-brand-600">
                                        </td>
                                        <td>
                                            <a href="{{ route('equipos.show', $equipo) }}" class="group block">
                                                <span class="font-mono text-xs font-bold text-brand-700 group-hover:text-brand-800">
                                                    {{ $equipo->codigo }}
                                                </span>
                                                <span class="mt-0.5 block text-xs text-ink-500">
                                                    {{ $equipo->tipo?->nombre }}{{ $equipo->marca ? ' · '.$equipo->marca : '' }}
                                                </span>
                                            </a>
                                        </td>
                                        <td>
                                            <span class="block text-sm text-ink-700">{{ $equipo->empresa?->nombre }}</span>
                                            <span class="block text-xs text-ink-500">{{ $equipo->responsable?->nombres ?? 'Sin responsable' }}</span>
                                        </td>
                                        <td>
                                            @if ($ultimo)
                                                <span class="block text-sm text-ink-700">{{ $ultimo->fecha_ticket?->format('d/m/Y') }}</span>
                                                <span class="block text-xs text-ink-500">{{ $formatos[$ultimo->formato] ?? $ultimo->formato }}</span>
                                            @else
                                                <span class="text-sm text-ink-400">Nunca</span>
                                            @endif
                                        </td>
                                        <td>
                                            <x-ui.badge :color="$etiqueta['color']">{{ $etiqueta['label'] }}</x-ui.badge>
                                            <span class="mt-1 block text-[11px] text-ink-400">
                                                {{ $formatos[$etiqueta['formato']] ?? $etiqueta['formato'] }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>
        </div>

        <div class="xl:col-span-1">
            <x-ui.card>
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-navy-900">Preparar hoja A4</h2>
                        <p class="mt-0.5 text-sm text-ink-500">Selecciona el formato y descarga el PDF.</p>
                    </div>
                    <x-ui.badge color="brand" icon="printer">PDF</x-ui.badge>
                </div>

                <div class="mt-4 rounded-xl border border-line bg-page/50 px-4 py-3 text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-ink-500">Pequeñas</span>
                        <span class="font-semibold text-ink-800">{{ $grupos['pequeno']->count() }}</span>
                    </div>
                    <div class="mt-1 flex items-center justify-between gap-2">
                        <span class="text-ink-500">Grandes</span>
                        <span class="font-semibold text-ink-800">{{ $grupos['grande']->count() }}</span>
                    </div>
                    <div class="mt-1 flex items-center justify-between gap-2">
                        <span class="text-ink-500">Hojas estimadas</span>
                        <span class="font-semibold text-ink-800">{{ array_sum($paginas) }}</span>
                    </div>
                </div>

                <form method="GET" action="{{ route('etiquetas.pdf') }}" class="mt-4 space-y-4">
                    @foreach ($equiposSeleccionados as $equipo)
                        <input type="hidden" name="equipos[]" value="{{ $equipo->id }}">
                    @endforeach

                    <x-ui.select label="Formato" name="formato" wire:model.live="formato">
                        <option value="auto">Automático según el tipo</option>
                        <option value="pequeno">Pequeña · 3 × 1 cm</option>
                        <option value="grande">Grande · 5 × 3 cm</option>
                    </x-ui.select>

                    <x-ui.input label="Casilla inicial" name="inicio" type="number" min="1"
                                wire:model.live.debounce.300ms="inicio" />
                    <p class="-mt-2 text-xs text-ink-500">
                        Para reutilizar una hoja a medias. Pequeña: 1–{{ $gridPequeno['total'] }};
                        grande: 1–{{ $gridGrande['total'] }}.
                    </p>

                    <x-ui.textarea label="Motivo de reimpresión" name="motivo" rows="2"
                                   wire:model.live.debounce.500ms="motivo"
                                   placeholder="Opcional: etiqueta deteriorada, cambio de datos..." />

                    <x-ui.button type="submit" icon="download" class="w-full"
                                 :disabled="$equiposSeleccionados->isEmpty()">
                        Descargar etiquetas
                    </x-ui.button>

                    <x-ui.button type="submit" name="preview" value="1" formtarget="_blank"
                                 variant="secondary" icon="eye" class="w-full"
                                 :disabled="$equiposSeleccionados->isEmpty()">
                        Vista previa sin registrar
                    </x-ui.button>

                    @if ($equiposSeleccionados->isEmpty())
                        <p class="text-center text-xs text-ink-400">Selecciona al menos un equipo.</p>
                    @endif
                </form>

                <p class="mt-4 border-t border-line pt-3 text-xs leading-5 text-ink-500">
                    Imprime al 100 % de escala, sin ajustar a la página. Cada descarga queda registrada en la
                    hoja de vida del equipo con las fechas impresas.
                </p>
            </x-ui.card>
        </div>
    </div>
</div>
