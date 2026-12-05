<div class="mx-auto max-w-6xl space-y-4">
    @if ($mensaje)
        <div class="flex items-start gap-2 rounded-xl border border-success/20 bg-success-soft px-4 py-3 text-sm text-success">
            <x-lucide-circle-check class="mt-0.5 h-4 w-4 shrink-0" />
            <span class="flex-1">{{ $mensaje }}</span>
        </div>
    @endif

    @if ($error)
        <div class="flex items-start gap-2 rounded-xl border border-danger/20 bg-danger-soft px-4 py-3 text-sm text-danger">
            <x-lucide-triangle-alert class="mt-0.5 h-4 w-4 shrink-0" />
            <span class="flex-1">{{ $error }}</span>
        </div>
    @endif

    <x-ui.card>
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="max-w-3xl">
                <h2 class="text-base font-bold text-navy-900">Cómo preparar el archivo</h2>
                <p class="mt-1 text-sm text-ink-500">
                    Usa la plantilla para conservar los encabezados. La primera hoja debe contener una fila de títulos y una fila por equipo.
                    Las columnas <strong>Empresa</strong> y <strong>Tipo</strong> son obligatorias; el código se genera si se deja vacío y la fecha de alta toma la fecha actual si no se indica.
                </p>
                <div class="mt-3 flex flex-wrap gap-1.5 text-xs">
                    @foreach (['Código', 'Empresa', 'Tipo', 'Marca', 'Modelo', 'Serie', 'Características', 'Modalidad', 'Condición', 'Descripción defecto', 'Área', 'Ubicación', 'Responsable', 'Equipo padre', 'Lleva mantenimiento', 'Frecuencia meses', 'Fecha alta', 'Notas'] as $columna)
                        <span class="rounded-lg border border-line bg-page/60 px-2 py-1 font-medium text-ink-600">{{ $columna }}</span>
                    @endforeach
                </div>
                <p class="mt-3 text-xs text-ink-500">
                    Modalidad: Oficina, Remoto o Almacén. · Condición: Bueno, Con defecto o Inservible. ·
                    Lleva mantenimiento: Sí o No. · Fecha: 15/01/2026 o 2026-01-15.
                </p>
            </div>

            <x-ui.button :href="route('equipos.plantilla')" variant="secondary" icon="file-down" class="shrink-0">
                Descargar plantilla
            </x-ui.button>
        </div>
    </x-ui.card>

    <x-ui.card>
        <h2 class="text-base font-bold text-navy-900">Subir archivo</h2>
        <p class="mt-0.5 text-sm text-ink-500">Formatos XLSX, XLS o CSV. Máximo 5 MB y 500 filas.</p>

        <div class="mt-4 rounded-xl border border-dashed border-line-strong bg-page/40 p-5">
            <input type="file" wire:model="archivo" accept=".xlsx,.xls,.csv"
                   class="block w-full text-sm text-ink-500 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-600 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-brand-700">
            <div wire:loading wire:target="archivo" class="mt-2 text-xs text-ink-500">Subiendo archivo…</div>
            @error('archivo')
                <p class="mt-2 text-xs font-medium text-danger">{{ $message }}</p>
            @enderror
        </div>

        <div class="mt-4 flex flex-wrap items-center gap-2">
            <x-ui.button wire:click="analizar" icon="file-spreadsheet" wire:loading.attr="disabled" wire:target="analizar">
                <span wire:loading.remove wire:target="analizar">Analizar archivo</span>
                <span wire:loading wire:target="analizar">Analizando…</span>
            </x-ui.button>

            @if ($preview)
                <x-ui.button wire:click="cancelar" variant="secondary">Cancelar</x-ui.button>
            @endif
        </div>
    </x-ui.card>

    @if ($preview)
        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="flex flex-col gap-3 border-b border-line px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-bold text-navy-900">Vista previa</h2>
                    <p class="text-sm text-ink-500">
                        {{ $validas }} listas para importar · {{ $invalidas }} con errores
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.badge color="success" icon="check">{{ $validas }} válidas</x-ui.badge>
                    @if ($invalidas > 0)
                        <x-ui.badge color="danger" icon="triangle-alert">{{ $invalidas }} con error</x-ui.badge>
                    @endif
                    @if ($validas > 0)
                        <x-ui.button wire:click="confirmar" icon="upload" wire:loading.attr="disabled" wire:target="confirmar">
                            <span wire:loading.remove wire:target="confirmar">Importar {{ $validas }} equipos</span>
                            <span wire:loading wire:target="confirmar">Importando…</span>
                        </x-ui.button>
                    @endif
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Fila</th>
                            <th>Estado</th>
                            <th>Código</th>
                            <th>Empresa / tipo</th>
                            <th>Equipo</th>
                            <th>Serie</th>
                            <th>Responsable</th>
                            <th>Padre</th>
                            <th>Errores</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($filas as $fila)
                            <tr wire:key="fila-{{ $fila['numero'] }}" class="{{ $fila['valido'] ? '' : 'bg-danger-soft/30' }}">
                                <td class="text-xs font-semibold text-ink-500">{{ $fila['numero'] }}</td>
                                <td>
                                    @if ($fila['valido'])
                                        <x-ui.badge color="success" icon="check">Lista</x-ui.badge>
                                    @else
                                        <x-ui.badge color="danger" icon="x">Con error</x-ui.badge>
                                    @endif
                                </td>
                                <td class="font-mono text-xs font-semibold text-ink-700">
                                    {{ $fila['codigo'] ?: 'Automático' }}
                                </td>
                                <td>
                                    <p class="text-sm font-medium text-ink-800">{{ $fila['empresa'] ?: '—' }}</p>
                                    <p class="text-xs text-ink-500">{{ $fila['tipo'] ?: '—' }}</p>
                                </td>
                                <td>
                                    <p class="text-sm text-ink-700">{{ trim(($fila['marca'] ?: '—').' '.($fila['modelo'] ?: '')) }}</p>
                                    <p class="text-xs text-ink-500">
                                        {{ ['oficina' => 'Oficina', 'remoto' => 'Remoto', 'almacen' => 'Almacén'][$fila['modalidad']] ?? $fila['modalidad'] }}
                                        · {{ ['bueno' => 'Bueno', 'con_defecto' => 'Con defecto', 'inservible' => 'Inservible'][$fila['condicion']] ?? $fila['condicion'] }}
                                    </p>
                                </td>
                                <td class="font-mono text-xs text-ink-600">{{ $fila['serie'] ?: '—' }}</td>
                                <td class="text-sm text-ink-600">{{ $fila['responsable'] ?: '—' }}</td>
                                <td class="font-mono text-xs text-ink-600">{{ $fila['equipo_padre'] ?: '—' }}</td>
                                <td>
                                    @if ($fila['errores'] === [])
                                        <span class="text-xs text-ink-400">Sin errores</span>
                                    @else
                                        <ul class="list-disc space-y-0.5 pl-4 text-xs text-danger">
                                            @foreach ($fila['errores'] as $mensajeError)
                                                <li>{{ $mensajeError }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    @endif
</div>
