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

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div class="flex flex-col gap-3 border-b border-line px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-col gap-2 sm:flex-row">
                <div class="relative w-full sm:w-64">
                    <x-lucide-search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
                    <input type="search" wire:model.live.debounce.300ms="buscar" placeholder="Buscar tipo o prefijo"
                           class="field pl-10">
                </div>
                <select wire:model.live="categoriaFiltro" class="field sm:w-48">
                    <option value="">Todas las categorías</option>
                    @foreach ($categorias as $valor => $etiqueta)
                        <option value="{{ $valor }}">{{ $etiqueta }}</option>
                    @endforeach
                </select>
            </div>
            <x-ui.button wire:click="abrirCrear" icon="plus">Nuevo tipo</x-ui.button>
        </div>

        @if ($tipos->isEmpty())
            <div class="p-5">
                <x-ui.empty-state icon="monitor" title="Sin tipos de equipo"
                                  description="Crea los tipos que usarás para codificar los equipos, por ejemplo Laptop, Monitor o Switch.">
                    <x-slot:action>
                        <x-ui.button wire:click="abrirCrear" icon="plus">Nuevo tipo</x-ui.button>
                    </x-slot:action>
                </x-ui.empty-state>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Prefijo</th>
                            <th>Tipo de equipo</th>
                            <th>Categoría</th>
                            <th>Etiqueta</th>
                            <th>Mantenimiento</th>
                            <th class="text-center">Reglas</th>
                            <th class="text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tipos as $tipo)
                            <tr wire:key="tipo-{{ $tipo->id }}">
                                <td>
                                    <span class="inline-flex rounded-lg bg-navy-900 px-2 py-1 font-mono text-xs font-bold tracking-wide text-white">
                                        {{ $tipo->prefijo }}
                                    </span>
                                </td>
                                <td class="font-semibold text-ink-900">{{ $tipo->nombre }}</td>
                                <td>
                                    <x-ui.badge color="neutral">{{ $categorias[$tipo->categoria] ?? $tipo->categoria }}</x-ui.badge>
                                    @if ($tipo->es_periferico)
                                        <x-ui.badge color="info" icon="mouse" class="ml-1">Periférico</x-ui.badge>
                                    @endif
                                </td>
                                <td class="text-sm text-ink-700">
                                    {{ $tipo->formato_ticket === 'pequeno' ? '3 × 1 cm' : '5 × 3 cm' }}
                                </td>
                                <td>
                                    <x-ui.badge :color="$tipo->lleva_mantenimiento ? 'brand' : 'neutral'">
                                        {{ $tipo->lleva_mantenimiento ? 'Sí' : 'No' }}
                                    </x-ui.badge>
                                </td>
                                <td class="text-center font-semibold text-ink-700">{{ $tipo->reglas_mantenimiento_count }}</td>
                                <td>
                                    <div class="flex items-center justify-end gap-1">
                                        <button type="button" wire:click="abrirEditar({{ $tipo->id }})"
                                                class="rounded-lg p-2 text-ink-400 hover:bg-page hover:text-brand-700" title="Editar">
                                            <x-lucide-pencil class="h-4 w-4" />
                                        </button>
                                        <button type="button" wire:click="eliminar({{ $tipo->id }})"
                                                wire:confirm="¿Eliminar el tipo {{ $tipo->nombre }}?"
                                                class="rounded-lg p-2 text-ink-400 hover:bg-danger-soft hover:text-danger" title="Eliminar">
                                            <x-lucide-trash-2 class="h-4 w-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>

    <x-ui.modal :show="$showModal" :title="$editandoId ? 'Editar tipo de equipo' : 'Nuevo tipo de equipo'"
                description="El prefijo forma parte del código: EMPRESA-PREFIJO-0001." close="cerrarModal" max-width="max-w-xl">
        <form id="tipo-form" wire:submit="guardar" class="space-y-4">
            <div class="grid gap-4 sm:grid-cols-[120px_1fr]">
                <x-ui.input label="Prefijo" name="prefijo" wire:model="prefijo" placeholder="LAP" maxlength="3"
                            class="font-mono uppercase" />
                <x-ui.input label="Nombre" name="nombre" wire:model="nombre" placeholder="Laptop" maxlength="60" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.select label="Categoría" name="categoria" wire:model="categoria">
                    @foreach ($categorias as $valor => $etiqueta)
                        <option value="{{ $valor }}">{{ $etiqueta }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.select label="Formato de etiqueta" name="formatoTicket" wire:model="formatoTicket">
                    <option value="pequeno">Pequeña · 3 × 1 cm</option>
                    <option value="grande">Grande · 5 × 3 cm</option>
                </x-ui.select>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-line px-3.5 py-3">
                    <input type="checkbox" wire:model="esPeriferico"
                           class="mt-0.5 h-4 w-4 rounded border-line text-brand-600 focus:ring-brand-600/30">
                    <span>
                        <span class="block text-sm font-semibold text-ink-700">Es periférico</span>
                        <span class="block text-xs text-ink-500">Se asigna junto a un equipo principal.</span>
                    </span>
                </label>
                <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-line px-3.5 py-3">
                    <input type="checkbox" wire:model="llevaMantenimiento"
                           class="mt-0.5 h-4 w-4 rounded border-line text-brand-600 focus:ring-brand-600/30">
                    <span>
                        <span class="block text-sm font-semibold text-ink-700">Lleva mantenimiento</span>
                        <span class="block text-xs text-ink-500">Aparece en la agenda de mantenimiento.</span>
                    </span>
                </label>
            </div>
        </form>

        <x-slot:footer>
            <x-ui.button variant="secondary" wire:click="cerrarModal">Cancelar</x-ui.button>
            <x-ui.button type="submit" form="tipo-form" icon="save" wire:loading.attr="disabled" wire:target="guardar">
                <span wire:loading.remove wire:target="guardar">{{ $editandoId ? 'Guardar cambios' : 'Crear tipo' }}</span>
                <span wire:loading wire:target="guardar">Guardando…</span>
            </x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
