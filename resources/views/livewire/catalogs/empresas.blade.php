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
                <input type="search" wire:model.live.debounce.300ms="buscar"
                       placeholder="Buscar por nombre, siglas o RUC"
                       class="field pl-10">
            </div>
            <x-ui.button wire:click="abrirCrear" icon="plus">Nueva empresa</x-ui.button>
        </div>

        @if ($empresas->isEmpty())
            <div class="p-5">
                <x-ui.empty-state icon="building-2" title="Sin empresas"
                                  description="Crea la primera empresa para empezar a organizar áreas, ubicaciones y empleados.">
                    <x-slot:action>
                        <x-ui.button wire:click="abrirCrear" icon="plus">Nueva empresa</x-ui.button>
                    </x-slot:action>
                </x-ui.empty-state>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Empresa</th>
                            <th>Razón social / RUC</th>
                            <th class="text-center">Áreas</th>
                            <th class="text-center">Empleados</th>
                            <th>Estado</th>
                            <th class="text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($empresas as $empresa)
                            <tr wire:key="empresa-{{ $empresa->id }}">
                                <td>
                                    <div class="flex items-center gap-3">
                                        <x-ui.logo :empresa="$empresa" size="sm" />
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold text-ink-900">{{ $empresa->nombre }}</p>
                                            <p class="text-xs text-ink-500">Siglas {{ $empresa->siglas }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <p class="text-sm text-ink-700">{{ $empresa->razon_social ?: '—' }}</p>
                                    <p class="text-xs text-ink-500">{{ $empresa->ruc ?: 'Sin RUC' }}</p>
                                </td>
                                <td class="text-center font-semibold text-ink-700">{{ $empresa->areas_count }}</td>
                                <td class="text-center font-semibold text-ink-700">{{ $empresa->empleados_count }}</td>
                                <td>
                                    <x-ui.badge :color="$empresa->activo ? 'success' : 'neutral'">
                                        {{ $empresa->activo ? 'Activa' : 'Inactiva' }}
                                    </x-ui.badge>
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-1">
                                        <button type="button" wire:click="abrirEditar({{ $empresa->id }})"
                                                class="rounded-lg p-2 text-ink-400 hover:bg-page hover:text-brand-700" title="Editar">
                                            <x-lucide-pencil class="h-4 w-4" />
                                        </button>
                                        <button type="button" wire:click="alternarActivo({{ $empresa->id }})"
                                                class="rounded-lg p-2 text-ink-400 hover:bg-page hover:text-warning" title="{{ $empresa->activo ? 'Desactivar' : 'Activar' }}">
                                            <x-lucide-power class="h-4 w-4" />
                                        </button>
                                        <button type="button" wire:click="eliminar({{ $empresa->id }})"
                                                wire:confirm="¿Eliminar la empresa {{ $empresa->nombre }}? Esta acción no se puede deshacer."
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

    <x-ui.modal :show="$showModal" :title="$editandoId ? 'Editar empresa' : 'Nueva empresa'"
                description="Las siglas se usan en los códigos de equipo, por ejemplo IS-LAP-0001."
                close="cerrarModal" max-width="max-w-xl">
        <form id="empresa-form" wire:submit="guardar" class="space-y-4">
            <div class="grid gap-4 sm:grid-cols-[1fr_120px]">
                <x-ui.input label="Nombre" name="nombre" wire:model="nombre" placeholder="ISOS GROUP" maxlength="120" />
                <x-ui.input label="Siglas" name="siglas" wire:model="siglas" placeholder="IS" maxlength="4"
                            class="uppercase" />
            </div>

            <x-ui.input label="Razón social" name="razon_social" wire:model="razon_social"
                        placeholder="ISOS GROUP SAC" maxlength="160" />

            <x-ui.input label="RUC" name="ruc" wire:model="ruc" placeholder="20XXXXXXXXX" maxlength="20" />

            <div class="rounded-xl border border-dashed border-line-strong bg-page/40 p-4">
                <div class="flex items-center gap-4">
                    @if ($logo)
                        <img src="{{ $logo->temporaryUrl() }}" alt="Vista previa del logo"
                             class="h-14 w-14 rounded-xl bg-white object-contain ring-1 ring-line">
                    @elseif ($logoActual)
                        <img src="{{ asset($logoActual) }}" alt="Logo actual"
                             class="h-14 w-14 rounded-xl bg-white object-contain ring-1 ring-line">
                    @else
                        <span class="grid h-14 w-14 place-items-center rounded-xl bg-navy-900 text-sm font-bold text-white">
                            {{ $siglas ?: 'TI' }}
                        </span>
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-ink-700">Logo de la empresa</p>
                        <p class="text-xs text-ink-500">PNG, JPG o WEBP. Máximo 2 MB.</p>
                        <input type="file" wire:model="logo" accept="image/png,image/jpeg,image/webp"
                               class="mt-2 block w-full text-xs text-ink-500 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-brand-700">
                    </div>
                </div>
                <div wire:loading wire:target="logo" class="mt-2 text-xs text-ink-500">Subiendo imagen…</div>
                @error('logo')
                    <p class="mt-2 text-xs font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>
        </form>

        <x-slot:footer>
            <x-ui.button variant="secondary" wire:click="cerrarModal">Cancelar</x-ui.button>
            <x-ui.button type="submit" form="empresa-form" icon="save" wire:loading.attr="disabled" wire:target="guardar">
                <span wire:loading.remove wire:target="guardar">{{ $editandoId ? 'Guardar cambios' : 'Crear empresa' }}</span>
                <span wire:loading wire:target="guardar">Guardando…</span>
            </x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
