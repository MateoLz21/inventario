@props(['color' => 'neutral', 'icon' => null])

@php
    $colors = [
        'success' => 'bg-success-soft text-success',
        'warning' => 'bg-warning-soft text-warning',
        'danger' => 'bg-danger-soft text-danger',
        'info' => 'bg-info-soft text-info',
        'brand' => 'bg-brand-100 text-brand-700',
        'neutral' => 'bg-line text-ink-500',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-semibold ' . ($colors[$color] ?? $colors['neutral'])]) }}>
    @if ($icon)
        <x-dynamic-component :component="'lucide-' . $icon" class="h-3.5 w-3.5 shrink-0" />
    @endif
    {{ $slot }}
</span>
