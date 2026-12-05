@props(['show' => false, 'title' => null, 'maxWidth' => 'max-w-lg', 'close' => 'cerrar'])

@if ($show)
    <div class="fixed inset-0 z-50 flex items-end justify-center bg-navy-950/55 p-3 backdrop-blur-sm sm:items-center sm:p-6">
        <div class="w-full {{ $maxWidth }} overflow-hidden rounded-2xl border border-line bg-surface shadow-pop">
            <div class="flex items-start justify-between gap-4 border-b border-line px-5 py-4">
                <div>
                    <h2 class="text-base font-bold text-navy-900">{{ $title }}</h2>
                    @isset($description)
                        <p class="mt-0.5 text-sm text-ink-500">{{ $description }}</p>
                    @endisset
                </div>
                <button type="button" wire:click="{{ $close }}"
                        class="rounded-lg p-1.5 text-ink-400 hover:bg-page hover:text-ink-900">
                    <x-lucide-x class="h-5 w-5" />
                    <span class="sr-only">Cerrar</span>
                </button>
            </div>

            <div class="max-h-[70vh] overflow-y-auto px-5 py-5">
                {{ $slot }}
            </div>

            @isset($footer)
                <div class="flex flex-wrap items-center justify-end gap-2 border-t border-line bg-page/50 px-5 py-4">
                    {{ $footer }}
                </div>
            @endisset
        </div>
    </div>
@endif
