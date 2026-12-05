<div class="mx-auto max-w-5xl space-y-4">
    @if ($error)
        <div class="flex items-start gap-2 rounded-xl border border-danger/20 bg-danger-soft px-4 py-3 text-sm text-danger">
            <x-lucide-triangle-alert class="mt-0.5 h-4 w-4 shrink-0" />
            <span class="flex-1">{{ $error }}</span>
        </div>
    @endif

    <form wire:submit="guardar" class="space-y-4">
        <x-ui.card>
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-navy-900">Identificación del equipo</h2>
                    <p class="mt-0.5 text-sm text-ink-500">Código, tipo, marca y datos técnicos.</p>
                </div>

                @if ($editando)
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-page px-2.5 py-1 font-mono text-xs font-semibold text-ink-700">
                            <x-lucide-qr-code class="h-3.5 w-3.5" />
                            {{ $codigo }}
                        </span>
                        <x-ui.badge :color="$estado === 'asignado' ? 'success' : ($estado === 'en_almacen' ? 'info' : ($estado === 'en_mantenimiento' ? 'warning' : 'danger'))">
                            {{ ['asignado' => 'Asignado', 'en_almacen' => 'En almacén', 'en_mantenimiento' => 'En mantenimiento', 'descartado' => 'Descartado'][$estado] ?? $estado }}
                        </x-ui.badge>
                    </div>
                @else
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-brand-100 px-2.5 py-1 text-xs font-semibold text-brand-700">
                        <x-lucide-wand-sparkles class="h-3.5 w-3.5" />
                        Código automático
                    </span>
                @endif
            </div>

            <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @if ($editando)
                    <div>
                        <p class="label">Empresa</p>
                        <div class="field flex items-center gap-2 bg-page/60">
                            <x-ui.logo :empresa="$empresa" size="sm" />
                            <span class="truncate text-sm font-medium text-ink-700">{{ $empresa?->nombre }}</span>
                        </div>
                    </div>
                    <div>
                        <p class="label">Tipo de equipo</p>
                        <div class="field flex items-center gap-2 bg-page/60">
                            <x-lucide-monitor class="h-4 w-4 text-ink-400" />
                            <span class="truncate text-sm font-medium text-ink-700">{{ $equipo?->tipo?->nombre }}</span>
                        </div>
                    </div>
                @else
                    <x-ui.select label="Empresa" name="empresaId" wire:model.live="empresaId">
                        <option value="">Selecciona una empresa</option>
                        @foreach ($empresas as $item)
                            <option value="{{ $item->id }}">{{ $item->nombre }}</option>
                        @endforeach
                    </x-ui.select>

                    <x-ui.select label="Tipo de equipo" name="tipoId" wire:model.live="tipoId">
                        <option value="">Selecciona un tipo</option>
                        @foreach ($tipos as $item)
                            <option value="{{ $item->id }}">{{ $item->nombre }} ({{ $item->prefijo }})</option>
                        @endforeach
                    </x-ui.select>
                @endif

                <x-ui.input label="Fecha de alta" name="fechaAlta" type="date" wire:model="fechaAlta" />

                <x-ui.input label="Marca" name="marca" wire:model="marca" placeholder="Lenovo, HP, Epson…" maxlength="80" />

                <x-ui.input label="Modelo" name="modelo" wire:model="modelo" placeholder="ThinkCentre M70q" maxlength="80" />

                <x-ui.input label="Serie" name="serie" wire:model="serie" placeholder="Número de serie del fabricante" maxlength="80" />

                <x-ui.select label="Modalidad" name="modalidad" wire:model.live="modalidad">
                    <option value="oficina">Oficina</option>
                    <option value="remoto">Remoto</option>
                    <option value="almacen">Almacén</option>
                </x-ui.select>
            </div>

            <div class="mt-4">
                <x-ui.textarea label="Características" name="caracteristicas" wire:model="caracteristicas" rows="3"
                               placeholder="Procesador, memoria, disco, sistema operativo u otros detalles" />
            </div>
        </x-ui.card>

        <x-ui.card>
            <div>
                <h2 class="text-base font-bold text-navy-900">Asignación</h2>
                <p class="mt-0.5 text-sm text-ink-500">
                    Responsable, área y ubicación. Los periféricos heredan estos datos de su PC o laptop.
                </p>
            </div>

            @if ($esPeriferico)
                <div class="mt-4 rounded-xl border border-brand-600/20 bg-brand-100/40 p-4">
                    <x-ui.select label="Equipo padre (PC o laptop)" name="equipoPadreId" wire:model.live="equipoPadreId">
                        <option value="">Selecciona el equipo padre</option>
                        @foreach ($padres as $padre)
                            <option value="{{ $padre->id }}">
                                {{ $padre->codigo }} · {{ $padre->tipo?->nombre }} · {{ $padre->marca ?: 'Sin marca' }}
                            </option>
                        @endforeach
                    </x-ui.select>
                    <p class="mt-2 text-xs text-ink-500">
                        Si el periférico tiene responsable, el equipo padre es obligatorio. El responsable, área y ubicación se toman del padre.
                    </p>
                </div>
            @endif

            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div @class(['opacity-60 pointer-events-none' => $esPeriferico])>
                    <x-ui.select label="Responsable" name="responsableId" wire:model.live="responsableId">
                        <option value="">Sin responsable (almacén)</option>
                        @foreach ($responsables as $responsable)
                            <option value="{{ $responsable->id }}">{{ $responsable->nombres }}</option>
                        @endforeach
                    </x-ui.select>
                </div>

                <div @class(['opacity-60 pointer-events-none' => $esPeriferico])>
                    <x-ui.select label="Área" name="areaId" wire:model="areaId">
                        <option value="">Sin área</option>
                        @foreach ($areas as $area)
                            <option value="{{ $area->id }}">{{ $area->nombre }}</option>
                        @endforeach
                    </x-ui.select>
                </div>

                <div @class(['opacity-60 pointer-events-none' => $esPeriferico])>
                    <x-ui.select label="Ubicación" name="ubicacionId" wire:model="ubicacionId">
                        <option value="">Sin ubicación</option>
                        @foreach ($ubicaciones as $ubicacion)
                            <option value="{{ $ubicacion->id }}">
                                {{ $ubicacion->nombre }}{{ $ubicacion->empresa_id ? '' : ' (compartida)' }}
                            </option>
                        @endforeach
                    </x-ui.select>
                </div>
            </div>

            @if ($esPeriferico)
                <p class="mt-3 inline-flex items-center gap-1.5 text-xs font-medium text-brand-700">
                    <x-lucide-info class="h-3.5 w-3.5" />
                    Los campos heredados se actualizan automáticamente al elegir el equipo padre.
                </p>
            @endif
        </x-ui.card>

        <x-ui.card>
            <div>
                <h2 class="text-base font-bold text-navy-900">Estado y condición</h2>
                <p class="mt-0.5 text-sm text-ink-500">
                    El estado se calcula por la asignación. La condición refleja el estado físico del equipo.
                </p>
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <x-ui.select label="Condición" name="condicion" wire:model.live="condicion">
                    <option value="bueno">Bueno</option>
                    <option value="con_defecto">Con defecto</option>
                    <option value="inservible">Inservible</option>
                </x-ui.select>

                @if ($condicion !== 'bueno')
                    <x-ui.input label="Descripción del defecto" name="descripcionDefecto" wire:model="descripcionDefecto"
                                placeholder="Detalla el problema detectado" maxlength="255" />
                @endif
            </div>
        </x-ui.card>

        @unless ($esPeriferico)
            <x-ui.card>
                <div>
                    <h2 class="text-base font-bold text-navy-900">Mantenimiento</h2>
                    <p class="mt-0.5 text-sm text-ink-500">
                        El sistema propone la frecuencia según el tipo y la modalidad. La primera fecha se calcula desde la fecha de alta.
                    </p>
                </div>

                @if ($tipoSeleccionado && ! $tipoSeleccionado->lleva_mantenimiento)
                    <div class="mt-4 rounded-xl border border-line bg-page/60 px-4 py-3 text-sm text-ink-500">
                        El tipo <strong class="text-ink-700">{{ $tipoSeleccionado->nombre }}</strong> no lleva mantenimiento programado.
                    </div>
                @else
                    <div class="mt-4 space-y-4">
                        <label class="flex items-start gap-3 rounded-xl border border-line bg-page/40 p-4">
                            <input type="checkbox" wire:model.live="llevaMantenimiento"
                                   class="mt-0.5 h-4 w-4 rounded border-line text-brand-600 focus:ring-brand-600/30">
                            <span>
                                <span class="block text-sm font-semibold text-ink-700">Este equipo lleva mantenimiento</span>
                                <span class="block text-xs text-ink-500">Actívalo para generar la programación y los recordatorios.</span>
                            </span>
                        </label>

                        @if ($llevaMantenimiento)
                            <div class="grid gap-4 sm:grid-cols-2">
                                <x-ui.input label="Frecuencia (meses)" name="frecuenciaMeses" type="number" min="1" max="60"
                                            wire:model="frecuenciaMeses" placeholder="3" />
                                <div class="rounded-xl border border-line bg-page/40 px-4 py-3">
                                    <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-ink-400">Vista previa</p>
                                    <p class="mt-1 text-sm text-ink-600">
                                        Primera fecha sugerida:
                                        <strong class="text-ink-900">
                                            {{ $fechaAlta && $frecuenciaMeses !== '' ? \Carbon\Carbon::parse($fechaAlta)->addMonths((int) $frecuenciaMeses)->format('d/m/Y') : '—' }}
                                        </strong>
                                    </p>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif
            </x-ui.card>
        @endunless

        <x-ui.card>
            <x-ui.textarea label="Notas" name="notas" wire:model="notas" rows="3"
                           placeholder="Observaciones, accesorios entregados, datos adicionales" />
        </x-ui.card>

        <div class="flex flex-wrap items-center justify-end gap-2">
            <x-ui.button :href="$editando ? route('equipos.show', $equipoId) : route('equipos.index')" variant="secondary">
                Cancelar
            </x-ui.button>
            <x-ui.button type="submit" icon="save" wire:loading.attr="disabled" wire:target="guardar">
                <span wire:loading.remove wire:target="guardar">{{ $editando ? 'Guardar cambios' : 'Registrar equipo' }}</span>
                <span wire:loading wire:target="guardar">Guardando…</span>
            </x-ui.button>
        </div>
    </form>
</div>
