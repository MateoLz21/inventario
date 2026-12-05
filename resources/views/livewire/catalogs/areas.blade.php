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
                    <input type="search" wire:model.live.debounce.300ms="buscar" placeholder="Buscar área"
                           class="field pl-10">
                </div>
                <select wire:model.live="empresaFiltro" class="field sm:w-56">
                    <option value="">Todas las empresas</option>
                    @foreach ($empresas as $empresa)
                        <option value="{{ $empresa->id }}">{{ $empresa->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <x-ui.button wire:click="abrirCrear" icon="plus">Nueva área</x-ui.button>
        </div>

        @if ($areas->isEmpty())
            <div class="p-5">
                <x-ui.empty-state icon="layers" title="Sin áreas"
                                  description="Crea áreas como Administración, Ventas, TI o Almacén para agrupar a los responsables.">
                    <x-slot:action>
                        <x-ui.button wire:click="abrirCrear" icon="plus">Nueva área</x-ui.button>
                    </x-slot:action>
                </x-ui.empty-state>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Área</th>
                            <th>Empresa</th>
                            <th class="text-center">Empleados</th>
                            <th>Estado</th>
                            <th class="text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($areas as $area)
                            <tr wire:key="area-{{ $area->id }}">
                                <td class="font-semibold text-ink-900">{{ $area->nombre }}</td>
                                <td>
                                    <div class="flex items-center gap-2">
                                        <x-ui.logo :empresa="$area->empresa" size="sm" />
                                        <span class="text-sm text-ink-700">{{ $area->empresa?->nombre }}</span>
                                    </div>
                                </td>
                                <td class="text-center font-semibold text-ink-700">{{ $area->empleados_count }}</td>
                                <td>
                                    <x-ui.badge :color="$area->activo ? 'success' : 'neutral'">
                                        {{ $area->activo ? 'Activa' : 'Inactiva' }}
                                    </x-ui.badge>
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-1">
                                        <button type="button" wire:click="abrirEditar({{ $area->id }})"
                                                class="rounded-lg p-2 text-ink-400 hover:bg-page hover:text-brand-700" title="Editar">
                                            <x-lucide-pencil class="h-4 w-4" />
                                        </button>
                                        <button type="button" wire:click="alternarActivo({{ $area->id }})"
                                                class="rounded-lg p-2 text-ink-400 hover:bg-page hover:text-warning" title="{{ $area->activo ? 'Desactivar' : 'Activar' }}">
                                            <x-lucide-power class="h-4 w-4" />
                                        </button>
                                        <button type="button" wire:click="eliminar({{ $area->id }})"
                                                wire:confirm="¿Eliminar el área {{ $area->nombre }}?"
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

    <x-ui.modal :show="$showModal" :title="$editandoId ? 'Editar área' : 'Nueva área'"
                description="El área debe pertenecer a una empresa." close="cerrarModal" max-width="max-w-lg">
        <form id="area-form" wire:submit="guardar" class="space-y-4">
            <x-ui.select label="Empresa" name="empresaId" wire:model="empresaId">
                <option value="">Selecciona una empresa</option>
                @foreach ($empresas as $empresa)
                    <option value="{{ $empresa->id }}">{{ $empresa->nombre }}</option>
                @endforeach
            </x-ui.select>

            <x-ui.input label="Nombre del área" name="nombre" wire:model="nombre"
                        placeholder="Administración" maxlength="120" />
        </form>

        <x-slot:footer>
            <x-ui.button variant="secondary" wire:click="cerrarModal">Cancelar</x-ui.button>
            <x-ui.button type="submit" form="area-form" icon="save" wire:loading.attr="disabled" wire:target="guardar">
                <span wire:loading.remove wire:target="guardar">{{ $editandoId ? 'Guardar cambios' : 'Crear área' }}</span>
                <span wire:loading wire:target="guardar">Guardando…</span>
            </x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
