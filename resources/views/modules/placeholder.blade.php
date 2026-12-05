@php
    $catalogos = [
        ['route' => 'empresas.index', 'label' => 'Empresas', 'icon' => 'building-2'],
        ['route' => 'areas.index', 'label' => 'Áreas', 'icon' => 'layers'],
        ['route' => 'ubicaciones.index', 'label' => 'Ubicaciones', 'icon' => 'map-pin'],
        ['route' => 'empleados.index', 'label' => 'Empleados', 'icon' => 'users'],
        ['route' => 'tipos.index', 'label' => 'Tipos de equipo', 'icon' => 'monitor'],
        ['route' => 'reglas.index', 'label' => 'Reglas de mantenimiento', 'icon' => 'calendar-clock'],
        ['route' => 'tareas.index', 'label' => 'Tareas', 'icon' => 'list-checks'],
    ];
@endphp

<div class="mx-auto max-w-4xl space-y-6">
    @if (request()->filled('buscar'))
        <div class="flex items-start gap-2 rounded-xl border border-info/20 bg-info-soft px-4 py-3 text-sm text-info">
            <x-lucide-search class="mt-0.5 h-4 w-4 shrink-0" />
            <p>
                Buscaste «{{ request('buscar') }}». La búsqueda global por código, serie o persona se habilitará con el módulo de equipos.
            </p>
        </div>
    @endif

    <x-ui.card padding="p-6 sm:p-8">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-start">
            <span class="grid h-16 w-16 shrink-0 place-items-center rounded-2xl bg-brand-100 text-brand-700">
                <x-dynamic-component :component="'lucide-' . $icon" class="h-8 w-8" />
            </span>
            <div class="min-w-0 flex-1">
                <x-ui.badge color="brand" icon="hammer">{{ $fase }}</x-ui.badge>
                <h2 class="mt-2 text-2xl font-bold tracking-tight text-navy-900">{{ $title }}</h2>
                <p class="mt-2 text-sm leading-relaxed text-ink-500">{{ $description }}</p>
            </div>
        </div>

        <div class="mt-7 border-t border-line pt-5">
            <h3 class="text-sm font-bold text-navy-900">Qué incluirá este módulo</h3>
            <ul class="mt-3 grid gap-2.5 sm:grid-cols-2">
                @foreach ($features as $feature)
                    <li class="flex items-start gap-2.5 rounded-xl bg-page/60 px-3.5 py-3 text-sm text-ink-700">
                        <x-lucide-circle-check class="mt-0.5 h-4 w-4 shrink-0 text-brand-600" />
                        {{ $feature }}
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="mt-7 flex flex-wrap gap-2 border-t border-line pt-5">
            <x-ui.button :href="route('dashboard')" variant="secondary" icon="layout-dashboard">Volver al panel</x-ui.button>
            <x-ui.button :href="route('empresas.index')" icon="settings-2">Configurar catálogos</x-ui.button>
        </div>
    </x-ui.card>

    <x-ui.card>
        <div class="flex items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-navy-900">Disponible ahora · Fase 1</h2>
                <p class="text-sm text-ink-500">Completa la base mientras se habilitan los demás módulos.</p>
            </div>
            <x-ui.badge color="success" icon="check">Activo</x-ui.badge>
        </div>

        <div class="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($catalogos as $catalogo)
                <a href="{{ route($catalogo['route']) }}"
                   class="group flex items-center gap-2.5 rounded-xl border border-line bg-surface px-3.5 py-3 text-sm font-medium text-ink-700 transition hover:border-brand-600/30 hover:bg-brand-100/30 hover:text-brand-700">
                    <x-dynamic-component :component="'lucide-' . $catalogo['icon']" class="h-4 w-4 text-ink-400 group-hover:text-brand-600" />
                    {{ $catalogo['label'] }}
                    <x-lucide-arrow-right class="ml-auto h-4 w-4 text-ink-400 group-hover:text-brand-600" />
                </a>
            @endforeach
        </div>
    </x-ui.card>
</div>
