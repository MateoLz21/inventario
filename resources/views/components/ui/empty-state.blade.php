@props(['icon' => 'inbox', 'title' => 'Sin registros', 'description' => null])

<div class="flex flex-col items-center justify-center rounded-card border border-dashed border-line-strong bg-surface px-6 py-12 text-center">
    <div class="grid h-12 w-12 place-items-center rounded-2xl bg-info-soft text-info">
        <x-dynamic-component :component="'lucide-' . $icon" class="h-6 w-6" />
    </div>
    <h3 class="mt-4 text-sm font-semibold text-ink-900">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1 max-w-sm text-sm text-ink-500">{{ $description }}</p>
    @endif
    @isset($action)
        <div class="mt-4">{{ $action }}</div>
    @endisset
</div>
