@props(['label', 'value', 'icon' => 'circle', 'tone' => 'brand', 'hint' => null])

@php
    $tones = [
        'danger' => ['border' => 'border-t-danger', 'icon' => 'bg-danger-soft text-danger'],
        'warning' => ['border' => 'border-t-warning', 'icon' => 'bg-warning-soft text-warning'],
        'info' => ['border' => 'border-t-info', 'icon' => 'bg-info-soft text-info'],
        'brand' => ['border' => 'border-t-brand-600', 'icon' => 'bg-brand-100 text-brand-700'],
        'navy' => ['border' => 'border-t-navy-900', 'icon' => 'bg-navy-900/5 text-navy-900'],
        'success' => ['border' => 'border-t-success', 'icon' => 'bg-success-soft text-success'],
    ];
    $tono = $tones[$tone] ?? $tones['brand'];
@endphp

<div class="rounded-card border border-line border-t-4 bg-surface p-5 shadow-card {{ $tono['border'] }}">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-3xl font-bold tracking-tight text-navy-900">{{ $value }}</p>
            <p class="mt-1 text-sm font-semibold text-ink-700">{{ $label }}</p>
            @if ($hint)
                <p class="mt-1 text-xs text-ink-500">{{ $hint }}</p>
            @endif
        </div>
        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl {{ $tono['icon'] }}">
            <x-dynamic-component :component="'lucide-' . $icon" class="h-5 w-5" />
        </span>
    </div>
</div>
