<div class="flex h-full flex-col">
    <div class="px-4 pt-5">
        <div class="relative rounded-2xl bg-navy-800 p-3 ring-1 ring-white/5">
            <button type="button" @click="menu = false"
                    class="absolute right-2 top-2 rounded-lg p-1 text-white/50 hover:bg-white/10 hover:text-white lg:hidden">
                <x-lucide-x class="h-4 w-4" />
                <span class="sr-only">Cerrar menú</span>
            </button>

            <div class="flex items-center gap-3">
                <div class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-white/5 text-white/60 ring-1 ring-white/10">
                    <x-lucide-building-2 class="h-5 w-5" />
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-white/40">Empresa</p>
                    <livewire:company-selector />
                </div>
            </div>
        </div>
    </div>

    <nav class="mt-6 flex-1 space-y-1 overflow-y-auto px-3 pb-4">
        @php
            $items = [
                ['route' => 'dashboard', 'label' => 'Panel', 'icon' => 'layout-dashboard', 'active' => 'dashboard'],
                ['route' => 'equipos.index', 'label' => 'Equipos', 'icon' => 'monitor', 'active' => 'equipos.*'],
                ['route' => 'entregas.index', 'label' => 'Entregas', 'icon' => 'arrow-left-right', 'active' => 'entregas.*'],
                ['route' => 'mantenimiento.index', 'label' => 'Mantenimiento', 'icon' => 'wrench', 'active' => 'mantenimiento.*'],
                ['route' => 'piezas.index', 'label' => 'Piezas y almacén', 'icon' => 'package', 'active' => 'piezas.*'],
                ['route' => 'etiquetas.index', 'label' => 'Etiquetas', 'icon' => 'tag', 'active' => 'etiquetas.*'],
                ['route' => 'reportes.index', 'label' => 'Reportes', 'icon' => 'chart-column', 'active' => 'reportes.*'],
            ];
        @endphp

        @foreach ($items as $item)
            @php $activo = request()->routeIs($item['active'] ?? $item['route']); @endphp
            <a href="{{ route($item['route']) }}"
               class="group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition
                      {{ $activo ? 'bg-brand-600 text-white shadow-lg shadow-brand-700/20' : 'text-white/65 hover:bg-white/5 hover:text-white' }}">
                <x-dynamic-component :component="'lucide-' . $item['icon']" class="h-5 w-5 shrink-0" />
                <span class="truncate">{{ $item['label'] }}</span>
            </a>
        @endforeach

        <div class="mt-5 border-t border-white/10 pt-4">
            <p class="px-3 text-[10px] font-semibold uppercase tracking-[0.14em] text-white/35">Catálogos</p>

            @foreach ([
                ['route' => 'empresas.index', 'label' => 'Empresas', 'icon' => 'building-2'],
                ['route' => 'areas.index', 'label' => 'Áreas', 'icon' => 'layers'],
                ['route' => 'ubicaciones.index', 'label' => 'Ubicaciones', 'icon' => 'map-pin'],
                ['route' => 'empleados.index', 'label' => 'Empleados', 'icon' => 'users'],
                ['route' => 'tipos.index', 'label' => 'Tipos de equipo', 'icon' => 'monitor'],
                ['route' => 'reglas.index', 'label' => 'Reglas de mantenimiento', 'icon' => 'calendar-clock'],
                ['route' => 'tareas.index', 'label' => 'Tareas de mantenimiento', 'icon' => 'list-checks'],
            ] as $item)
                @php $activo = request()->routeIs($item['route']); @endphp
                <a href="{{ route($item['route']) }}"
                   class="mt-0.5 flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition
                          {{ $activo ? 'bg-white/10 text-white' : 'text-white/55 hover:bg-white/5 hover:text-white' }}">
                    <x-dynamic-component :component="'lucide-' . $item['icon']" class="h-4 w-4 shrink-0" />
                    <span class="truncate">{{ $item['label'] }}</span>
                </a>
            @endforeach
        </div>
    </nav>

    <div class="border-t border-white/10 p-3">
        <div class="rounded-xl bg-white/5 p-3">
            <div class="flex items-center gap-3">
                <div class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand-600 text-xs font-bold text-white">
                    {{ mb_substr(auth()->user()->nombre ?? 'A', 0, 1) }}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-white">{{ auth()->user()->nombre }}</p>
                    <p class="truncate text-xs text-white/45">Administrador general</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg p-1.5 text-white/50 hover:bg-white/10 hover:text-white" title="Cerrar sesión">
                        <x-lucide-log-out class="h-4 w-4" />
                        <span class="sr-only">Cerrar sesión</span>
                    </button>
                </form>
            </div>
            <a href="{{ route('password.change') }}"
               class="mt-2 flex items-center gap-2 rounded-lg px-2 py-1.5 text-xs font-medium text-white/55 hover:bg-white/5 hover:text-white">
                <x-lucide-key-round class="h-3.5 w-3.5" />
                Cambiar contraseña
            </a>
        </div>
    </div>
</div>
