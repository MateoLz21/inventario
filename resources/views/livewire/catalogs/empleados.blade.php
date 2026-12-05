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
        <div class="flex flex-col gap-3 border-b border-line px-5 py-4 xl:flex-row xl:items-center xl:justify-between">
            <div class="flex flex-col gap-2 sm:flex-row">
                <div class="relative w-full sm:w-60">
                    <x-lucide-search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
                    <input type="search" wire:model.live.debounce.300ms="buscar" placeholder="Buscar empleado"
                           class="field pl-10">
                </div>
                <select wire:model.live="empresaFiltro" class="field sm:w-52">
                    <option value="">Todas las empresas</option>
                    @foreach ($empresas as $empresa)
                        <option value="{{ $empresa->id }}">{{ $empresa->nombre }}</option>
                    @endforeach
                </select>
                <select wire:model.live="areaFiltro" class="field sm:w-44">
                    <option value="">Todas las áreas</option>
                    @foreach ($areasFiltro as $area)
                        <option value="{{ $area->id }}">{{ $area->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <x-ui.button wire:click="abrirCrear" icon="plus">Nuevo empleado</x-ui.button>
        </div>

        @if ($empleados->isEmpty())
            <div class="p-5">
                <x-ui.empty-state icon="users" title="Sin empleados"
                                  description="Registra a las personas que recibirán equipos. Cada empleado pertenece a un área de una empresa.">
                    <x-slot:action>
                        <x-ui.button wire:click="abrirCrear" icon="plus">Nuevo empleado</x-ui.button>
                    </x-slot:action>
                </x-ui.empty-state>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Empleado</th>
                            <th>Empresa</th>
                            <th>Área</th>
                            <th>Contacto</th>
                            <th>Estado</th>
                            <th class="text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($empleados as $empleado)
                            <tr wire:key="empleado-{{ $empleado->id }}">
                                <td>
                                    <div class="flex items-center gap-2.5">
                                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand-100 text-xs font-bold text-brand-700">
                                            {{ mb_substr($empleado->nombres, 0, 1) }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold text-ink-900">{{ $empleado->nombres }}</p>
                                            <p class="text-xs text-ink-500">{{ $empleado->documento ?: 'Sin documento' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="flex items-center gap-2">
                                        <x-ui.logo :empresa="$empleado->empresa" size="sm" />
                                        <span class="text-sm text-ink-700">{{ $empleado->empresa?->nombre }}</span>
                                    </div>
                                </td>
                                <td class="text-sm text-ink-700">{{ $empleado->area?->nombre }}</td>
                                <td>
                                    <p class="text-sm text-ink-700">{{ $empleado->email ?: '—' }}</p>
                                    <p class="text-xs text-ink-500">{{ $empleado->telefono ?: 'Sin teléfono' }}</p>
                                </td>
                                <td>
                                    <x-ui.badge :color="$empleado->activo ? 'success' : 'neutral'">
                                        {{ $empleado->activo ? 'Activo' : 'Inactivo' }}
                                    </x-ui.badge>
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-1">
                                        <button type="button" wire:click="abrirEditar({{ $empleado->id }})"
                                                class="rounded-lg p-2 text-ink-400 hover:bg-page hover:text-brand-700" title="Editar">
                                            <x-lucide-pencil class="h-4 w-4" />
                                        </button>
                                        <button type="button" wire:click="alternarActivo({{ $empleado->id }})"
                                                class="rounded-lg p-2 text-ink-400 hover:bg-page hover:text-warning" title="{{ $empleado->activo ? 'Desactivar' : 'Activar' }}">
                                            <x-lucide-power class="h-4 w-4" />
                                        </button>
                                        <button type="button" wire:click="eliminar({{ $empleado->id }})"
                                                wire:confirm="¿Eliminar a {{ $empleado->nombres }}?"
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

    <x-ui.modal :show="$showModal" :title="$editandoId ? 'Editar empleado' : 'Nuevo empleado'"
                description="El empleado es el responsable directo del equipo entregado."
                close="cerrarModal" max-width="max-w-2xl">
        <form id="empleado-form" wire:submit="guardar" class="space-y-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.select label="Empresa" name="empresaId" wire:model.live="empresaId">
                    <option value="">Selecciona una empresa</option>
                    @foreach ($empresas as $empresa)
                        <option value="{{ $empresa->id }}">{{ $empresa->nombre }}</option>
                    @endforeach
                </x-ui.select>

                <x-ui.select label="Área" name="areaId" wire:model="areaId">
                    <option value="">Selecciona un área</option>
                    @foreach ($areasFormulario as $area)
                        <option value="{{ $area->id }}">{{ $area->nombre }}</option>
                    @endforeach
                </x-ui.select>
            </div>

            @if ($empresaId !== '' && $areasFormulario->isEmpty())
                <div class="flex items-start gap-2 rounded-xl border border-warning/20 bg-warning-soft px-3.5 py-2.5 text-sm text-warning">
                    <x-lucide-triangle-alert class="mt-0.5 h-4 w-4 shrink-0" />
                    <p>
                        Esta empresa todavía no tiene áreas.
                        <a href="{{ route('areas.index') }}" class="font-semibold underline">Crea un área primero</a>.
                    </p>
                </div>
            @endif

            <x-ui.input label="Nombres y apellidos" name="nombres" wire:model="nombres"
                        placeholder="María Fernanda López" maxlength="120" />

            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input label="Documento" name="documento" wire:model="documento" placeholder="DNI o CE" maxlength="20" />
                <x-ui.input label="Teléfono" name="telefono" type="tel" wire:model="telefono" placeholder="+51 999 999 999" maxlength="30" />
            </div>

            <x-ui.input label="Correo" name="email" type="email" wire:model="email"
                        placeholder="persona@empresa.com" maxlength="160" />

            <x-ui.textarea label="Domicilio" name="domicilio" wire:model="domicilio" rows="2"
                           placeholder="Dirección de entrega o referencia" />
        </form>

        <x-slot:footer>
            <x-ui.button variant="secondary" wire:click="cerrarModal">Cancelar</x-ui.button>
            <x-ui.button type="submit" form="empleado-form" icon="save" wire:loading.attr="disabled" wire:target="guardar">
                <span wire:loading.remove wire:target="guardar">{{ $editandoId ? 'Guardar cambios' : 'Registrar empleado' }}</span>
                <span wire:loading wire:target="guardar">Guardando…</span>
            </x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
