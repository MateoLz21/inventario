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
            <select wire:model.live="tipoFiltro" class="field sm:w-72">
                <option value="">Todos los tipos con mantenimiento</option>
                @foreach ($tipos as $tipo)
                    <option value="{{ $tipo->id }}">{{ $tipo->prefijo }} · {{ $tipo->nombre }}</option>
                @endforeach
            </select>
            <x-ui.button wire:click="abrirCrear" icon="plus">Nueva regla</x-ui.button>
        </div>

        @if ($reglas->isEmpty())
            <div class="p-5">
                <x-ui.empty-state icon="calendar-clock" title="Sin reglas de mantenimiento"
                                  description="Define cada cuántos meses se mantiene cada tipo de equipo según la modalidad: oficina, remoto o almacén.">
                    <x-slot:action>
                        <x-ui.button wire:click="abrirCrear" icon="plus">Nueva regla</x-ui.button>
                    </x-slot:action>
                </x-ui.empty-state>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Tipo de equipo</th>
                            <th>Modalidad</th>
                            <th>Frecuencia</th>
                            <th>Resumen</th>
                            <th class="text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reglas as $regla)
                            <tr wire:key="regla-{{ $regla->id }}">
                                <td>
                                    <div class="flex items-center gap-2.5">
                                        <span class="inline-flex rounded-lg bg-navy-900 px-2 py-1 font-mono text-xs font-bold text-white">
                                            {{ $regla->tipo?->prefijo }}
                                        </span>
                                        <span class="font-semibold text-ink-900">{{ $regla->tipo?->nombre }}</span>
                                    </div>
                                </td>
                                <td>
                                    <x-ui.badge :color="match ($regla->modalidad) {
                                        'oficina' => 'brand',
                                        'remoto' => 'info',
                                        'almacen' => 'warning',
                                        default => 'neutral',
                                    }">
                                        {{ $modalidades[$regla->modalidad] ?? $regla->modalidad }}
                                    </x-ui.badge>
                                </td>
                                <td class="font-semibold text-ink-900">Cada {{ $regla->frecuencia_meses }} meses</td>
                                <td class="text-sm text-ink-500">
                                    {{ $regla->frecuencia_meses <= 6 ? 'Mantenimiento frecuente' : 'Mantenimiento periódico' }}
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-1">
                                        <button type="button" wire:click="abrirEditar({{ $regla->id }})"
                                                class="rounded-lg p-2 text-ink-400 hover:bg-page hover:text-brand-700" title="Editar">
                                            <x-lucide-pencil class="h-4 w-4" />
                                        </button>
                                        <button type="button" wire:click="eliminar({{ $regla->id }})"
                                                wire:confirm="¿Eliminar esta regla de mantenimiento?"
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

    <x-ui.modal :show="$showModal" :title="$editandoId ? 'Editar regla' : 'Nueva regla de mantenimiento'"
                description="La frecuencia se usa para calcular la próxima fecha de mantenimiento." close="cerrarModal" max-width="max-w-lg">
        <form id="regla-form" wire:submit="guardar" class="space-y-4">
            <x-ui.select label="Tipo de equipo" name="tipoId" wire:model="tipoId">
                <option value="">Selecciona un tipo</option>
                @foreach ($tipos as $tipo)
                    <option value="{{ $tipo->id }}">{{ $tipo->prefijo }} · {{ $tipo->nombre }}</option>
                @endforeach
            </x-ui.select>

            <x-ui.select label="Modalidad" name="modalidad" wire:model="modalidad">
                @foreach ($modalidades as $valor => $etiqueta)
                    <option value="{{ $valor }}">{{ $etiqueta }}</option>
                @endforeach
            </x-ui.select>

            <div>
                <x-ui.input label="Frecuencia (meses)" name="frecuenciaMeses" type="number" wire:model="frecuenciaMeses"
                            min="1" max="60" />
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach ([2, 3, 4, 6, 12] as $meses)
                        <button type="button" wire:click="$set('frecuenciaMeses', '{{ $meses }}')"
                                class="rounded-lg border px-2.5 py-1 text-xs font-semibold transition
                                       {{ (int) $frecuenciaMeses === $meses ? 'border-brand-600 bg-brand-100 text-brand-700' : 'border-line bg-surface text-ink-500 hover:border-line-strong' }}">
                            Cada {{ $meses }} meses
                        </button>
                    @endforeach
                </div>
            </div>

            @if ($tipos->isEmpty())
                <div class="flex items-start gap-2 rounded-xl border border-warning/20 bg-warning-soft px-3.5 py-2.5 text-sm text-warning">
                    <x-lucide-triangle-alert class="mt-0.5 h-4 w-4 shrink-0" />
                    <p>
                        No hay tipos con mantenimiento activado.
                        <a href="{{ route('tipos.index') }}" class="font-semibold underline">Actívalo en Tipos de equipo</a>.
                    </p>
                </div>
            @endif
        </form>

        <x-slot:footer>
            <x-ui.button variant="secondary" wire:click="cerrarModal">Cancelar</x-ui.button>
            <x-ui.button type="submit" form="regla-form" icon="save" wire:loading.attr="disabled" wire:target="guardar">
                <span wire:loading.remove wire:target="guardar">{{ $editandoId ? 'Guardar cambios' : 'Crear regla' }}</span>
                <span wire:loading wire:target="guardar">Guardando…</span>
            </x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
