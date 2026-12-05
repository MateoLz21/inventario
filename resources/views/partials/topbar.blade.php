<header class="sticky top-0 z-20 border-b border-line/80 bg-page/90 backdrop-blur">
    <div class="flex flex-col gap-4 px-4 py-4 sm:px-6 lg:flex-row lg:items-center lg:justify-between lg:px-8">
        <div class="flex min-w-0 items-start gap-3">
            <button type="button" @click="menu = true"
                    class="mt-0.5 rounded-xl border border-line bg-surface p-2 text-ink-500 shadow-sm hover:text-ink-900 lg:hidden">
                <x-lucide-menu class="h-5 w-5" />
                <span class="sr-only">Abrir menú</span>
            </button>
            <div class="min-w-0">
                <h1 class="truncate text-xl font-bold tracking-tight text-navy-900 sm:text-2xl">{{ $title }}</h1>
                @if (! empty($subtitle))
                    <p class="mt-0.5 truncate text-sm text-ink-500">{{ $subtitle }}</p>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 sm:gap-3">
            <form action="{{ route('equipos.index') }}" method="GET" class="relative order-2 w-full sm:order-none sm:w-72 lg:w-80">
                <x-lucide-search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
                <input type="search" name="buscar" value="{{ request('buscar') }}"
                       placeholder="Buscar por código, serie o persona"
                       class="h-11 w-full rounded-xl border border-line bg-surface pl-10 pr-3 text-sm text-ink-900 shadow-sm placeholder:text-ink-400 focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-600/10">
            </form>

            <div class="order-1 flex items-center gap-2 sm:order-none">
                <livewire:notification-bell />

                <x-ui.button :href="route('equipos.create')" icon="plus" class="h-11">
                    Nuevo equipo
                </x-ui.button>

                <div x-data="{ open: false }" class="relative">
                    <button type="button" @click="open = ! open" @click.outside="open = false"
                            class="flex h-11 items-center gap-2 rounded-xl border border-line bg-surface px-2.5 text-sm shadow-sm hover:border-line-strong">
                        <span class="grid h-7 w-7 place-items-center rounded-full bg-navy-900 text-[11px] font-bold text-white">
                            {{ mb_substr(auth()->user()->nombre ?? 'A', 0, 1) }}
                        </span>
                        <x-lucide-chevron-down class="h-4 w-4 text-ink-400" />
                    </button>

                    <div x-show="open" x-cloak x-transition
                         class="absolute right-0 mt-2 w-56 overflow-hidden rounded-2xl border border-line bg-surface shadow-pop">
                        <div class="border-b border-line px-4 py-3">
                            <p class="truncate text-sm font-semibold text-ink-900">{{ auth()->user()->nombre }}</p>
                            <p class="truncate text-xs text-ink-500">{{ auth()->user()->email }}</p>
                        </div>
                        <a href="{{ route('password.change') }}"
                           class="flex items-center gap-2 px-4 py-2.5 text-sm text-ink-700 hover:bg-page">
                            <x-lucide-key-round class="h-4 w-4 text-ink-400" />
                            Cambiar contraseña
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                    class="flex w-full items-center gap-2 px-4 py-2.5 text-left text-sm text-danger hover:bg-danger-soft/60">
                                <x-lucide-log-out class="h-4 w-4" />
                                Cerrar sesión
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
