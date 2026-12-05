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
        <div class="flex flex-col gap-3 border-b border-line px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="relative w-full sm:max-w-xs">
                <x-lucide-search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
                <input type="search" wire:model.live.debounce.300ms="buscar" placeholder="Buscar tarea"
                       class="field pl-10">
            </div>
            <x-ui.button wire:click="abrirCrear" icon="plus">Nueva tarea</x-ui.button>
        </div>

        @if ($tareas->isEmpty())
            <div class="p-5">
                <x-ui.empty-state icon="list-checks" title="Sin tareas registradas"
                                  description="Agrega tareas como limpieza interna, cambio de pasta térmica o revisión de batería.">
                    <x-slot:action>
                        <x-ui.button wire:click="abrirCrear" icon="plus">Nueva tarea</x-ui.button>
                    </x-slot:action>
                </x-ui.empty-state>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Tarea</th>
                            <th>Estado</th>
                            <th class="text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tareas as $tarea)
                            <tr wire:key="tarea-{{ $tarea->id }}">
                                <td>
                                    <div class="flex items-center gap-2.5">
                                        <span class="grid h-8 w-8 place-items-center rounded-lg bg-brand-100 text-brand-700">
                                            <x-lucide-check-check class="h-4 w-4" />
                                        </span>
                                        <span class="font-semibold text-ink-900">{{ $tarea->nombre }}</span>
                                    </div>
                                </td>
                                <td>
                                    <x-ui.badge :color="$tarea->activo ? 'success' : 'neutral'">
                                        {{ $tarea->activo ? 'Activa' : 'Inactiva' }}
                                    </x-ui.badge>
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-1">
                                        <button type="button" wire:click="abrirEditar({{ $tarea->id }})"
                                                class="rounded-lg p-2 text-ink-400 hover:bg-page hover:text-brand-700" title="Editar">
                                            <x-lucide-pencil class="h-4 w-4" />
                                        </button>
                                        <button type="button" wire:click="alternarActivo({{ $tarea->id }})"
                                                class="rounded-lg p-2 text-ink-400 hover:bg-page hover:text-warning" title="{{ $tarea->activo ? 'Desactivar' : 'Activar' }}">
                                            <x-lucide-power class="h-4 w-4" />
                                        </button>
                                        <button type="button" wire:click="eliminar({{ $tarea->id }})"
                                                wire:confirm="¿Eliminar la tarea {{ $tarea->nombre }}?"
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

    <x-ui.modal :show="$showModal" :title="$editandoId ? 'Editar tarea' : 'Nueva tarea'"
                description="Se usará como lista de verificación en los mantenimientos." close="cerrarModal" max-width="max-w-lg">
        <form id="tarea-form" wire:submit="guardar" class="space-y-4">
            <x-ui.input label="Nombre de la tarea" name="nombre" wire:model="nombre"
                        placeholder="Limpieza interna" maxlength="120" />
        </form>

        <x-slot:footer>
            <x-ui.button variant="secondary" wire:click="cerrarModal">Cancelar</x-ui.button>
            <x-ui.button type="submit" form="tarea-form" icon="save" wire:loading.attr="disabled" wire:target="guardar">
                <span wire:loading.remove wire:target="guardar">{{ $editandoId ? 'Guardar cambios' : 'Crear tarea' }}</span>
                <span wire:loading wire:target="guardar">Guardando…</span>
            </x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
