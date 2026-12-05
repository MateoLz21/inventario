<div x-data="{ open: false }" class="relative">
    <button type="button" @click="open = ! open" @click.outside="open = false"
            class="relative grid h-11 w-11 place-items-center rounded-xl border border-line bg-surface text-ink-500 shadow-sm transition hover:border-line-strong hover:text-ink-900"
            aria-label="Recordatorios">
        <x-lucide-bell class="h-5 w-5" />
        @if ($total > 0)
            <span class="absolute -right-1 -top-1 grid h-5 min-w-5 place-items-center rounded-full bg-danger px-1 text-[10px] font-bold text-white">
                {{ $total }}
            </span>
        @endif
    </button>

    <div x-show="open" x-cloak x-transition
         class="absolute right-0 mt-2 w-80 overflow-hidden rounded-2xl border border-line bg-surface shadow-pop">
        <div class="flex items-center justify-between border-b border-line px-4 py-3">
            <div>
                <p class="text-sm font-bold text-navy-900">Recordatorios</p>
                <p class="text-xs text-ink-500">Mantenimientos próximos y vencidos</p>
            </div>
            <x-ui.badge color="neutral">{{ $total }}</x-ui.badge>
        </div>

        <div class="px-5 py-8 text-center">
            <div class="mx-auto grid h-11 w-11 place-items-center rounded-2xl bg-info-soft text-info">
                <x-lucide-bell-off class="h-5 w-5" />
            </div>
            <p class="mt-3 text-sm font-semibold text-ink-900">Sin recordatorios por ahora</p>
            <p class="mt-1 text-xs text-ink-500">La campana se activará con el módulo de mantenimiento (Fase 5).</p>
        </div>
    </div>
</div>
