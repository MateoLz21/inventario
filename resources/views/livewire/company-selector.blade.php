<div class="relative" wire:key="company-selector">
    <select wire:model.live="empresaId"
            class="w-full cursor-pointer appearance-none truncate rounded-lg bg-transparent py-1 pr-5 text-sm font-semibold text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500/60">
        <option value="" class="bg-white text-ink-900">Todas las empresas</option>
        @foreach ($empresas as $empresa)
            <option value="{{ $empresa->id }}" class="bg-white text-ink-900">{{ $empresa->nombre }}</option>
        @endforeach
    </select>
    <x-lucide-chevrons-up-down class="pointer-events-none absolute right-0 top-1/2 h-4 w-4 -translate-y-1/2 text-white/45" />
</div>
