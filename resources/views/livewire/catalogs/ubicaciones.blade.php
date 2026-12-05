@php
    $iconos = [
        'oficina' => 'building',
        'almacen' => 'warehouse',
        'remoto' => 'house',
        'datacenter' => 'server',
        'otro' => 'map-pin',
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

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div class="flex flex-col gap-3 border-b border-line px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-col gap-2 sm:flex-row">
                <div class="relative w-full sm:w-64">
                    <x-lucide-search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
                    <input type="search" wire:model.live.debounce.300ms="buscar" placeholder="Buscar ubicación"
                           class="field pl-10">
                </div>
                <select wire:model.live="empresaFiltro" class="field sm:w-56">
                    <option value="">Todas las empresas</option>
                    @foreach ($empresas as $empresa)
                        <option value="{{ $empresa->id }}">{{ $empresa->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <x-ui.button wire:click="abrirCrear" icon="plus">Nueva ubicación</x-ui.button>
        </div>

        @if ($ubicaciones->isEmpty())
            <div class="p-5">
                <x-ui.empty-state icon="map-pin" title="Sin ubicaciones"
                                  description="Registra oficinas, almacenes o ubicaciones remotas. Puedes crear ubicaciones compartidas entre empresas.">
                    <x-slot:action>
                        <x-ui.button wire:click="abrirCrear" icon="plus">Nueva ubicación</x-ui.button>
                    </x-slot:action>
                </x-ui.empty-state>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Ubicación</th>
                            <th>Empresa</th>
                            <th>Tipo</th>
                            <th>Dirección</th>
                            <th>Estado</th>
                            <th class="text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($ubicaciones as $ubicacion)
                            <tr wire:key="ubicacion-{{ $ubicacion->id }}">
                                <td>
                                    <div class="flex items-center gap-2.5">
                                        <span class="grid h-9 w-9 place-items-center rounded-lg bg-info-soft text-info">
                                            <x-dynamic-component :component="'lucide-' . ($iconos[$ubicacion->tipo] ?? 'map-pin')" class="h-4 w-4" />
                                        </span>
                                        <span class="font-semibold text-ink-900">{{ $ubicacion->nombre }}</span>
                                    </div>
                                </td>
                                <td>
                                    @if ($ubicacion->empresa)
                                        <div class="flex items-center gap-2">
                                            <x-ui.logo :empresa="$ubicacion->empresa" size="sm" />
                                            <span class="text-sm text-ink-700">{{ $ubicacion->empresa->nombre }}</span>
                                        </div>
                                    @else
                                        <x-ui.badge color="info" icon="share-2">Compartida</x-ui.badge>
                                    @endif
                                </td>
                                <td class="text-sm text-ink-700">{{ $tipos[$ubicacion->tipo] ?? $ubicacion->tipo }}</td>
                                <td class="max-w-xs truncate text-sm text-ink-500">{{ $ubicacion->direccion ?: '—' }}</td>
                                <td>
                                    <x-ui.badge :color="$ubicacion->activo ? 'success' : 'neutral'">
                                        {{ $ubicacion->activo ? 'Activa' : 'Inactiva' }}
                                    </x-ui.badge>
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-1">
                                        <button type="button" wire:click="abrirEditar({{ $ubicacion->id }})"
                                                class="rounded-lg p-2 text-ink-400 hover:bg-page hover:text-brand-700" title="Editar">
                                            <x-lucide-pencil class="h-4 w-4" />
                                        </button>
                                        <button type="button" wire:click="alternarActivo({{ $ubicacion->id }})"
                                                class="rounded-lg p-2 text-ink-400 hover:bg-page hover:text-warning" title="{{ $ubicacion->activo ? 'Desactivar' : 'Activar' }}">
                                            <x-lucide-power class="h-4 w-4" />
                                        </button>
                                        <button type="button" wire:click="eliminar({{ $ubicacion->id }})"
                                                wire:confirm="¿Eliminar la ubicación {{ $ubicacion->nombre }}?"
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

    <x-ui.modal :show="$showModal" :title="$editandoId ? 'Editar ubicación' : 'Nueva ubicación'"
                description="Usa una ubicación compartida para espacios comunes a todas las empresas."
                close="cerrarModal" max-width="max-w-lg">
        <form id="ubicacion-form" wire:submit="guardar" class="space-y-4">
            <x-ui.select label="Empresa" name="empresaId" wire:model="empresaId">
                <option value="">Compartida (todas las empresas)</option>
                @foreach ($empresas as $empresa)
                    <option value="{{ $empresa->id }}">{{ $empresa->nombre }}</option>
                @endforeach
            </x-ui.select>

            <div class="grid gap-4 sm:grid-cols-[1fr_160px]">
                <x-ui.input label="Nombre" name="nombre" wire:model="nombre" placeholder="Oficina Lima" maxlength="120" />
                <x-ui.select label="Tipo" name="tipo" wire:model="tipo">
                    @foreach ($tipos as $valor => $etiqueta)
                        <option value="{{ $valor }}">{{ $etiqueta }}</option>
                    @endforeach
                </x-ui.select>
            </div>

            <x-ui.input label="Dirección" name="direccion" wire:model="direccion"
                        placeholder="Av. Ejemplo 123, Lima" maxlength="200" />
        </form>

        <x-slot:footer>
            <x-ui.button variant="secondary" wire:click="cerrarModal">Cancelar</x-ui.button>
            <x-ui.button type="submit" form="ubicacion-form" icon="save" wire:loading.attr="disabled" wire:target="guardar">
                <span wire:loading.remove wire:target="guardar">{{ $editandoId ? 'Guardar cambios' : 'Crear ubicación' }}</span>
                <span wire:loading wire:target="guardar">Guardando…</span>
            </x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
