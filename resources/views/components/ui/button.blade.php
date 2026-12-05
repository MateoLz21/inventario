@props(['variant' => 'primary', 'icon' => null, 'href' => null, 'type' => 'button'])

@php
    $base = 'inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-4 disabled:pointer-events-none disabled:opacity-60';
    $variants = [
        'primary' => 'bg-brand-600 text-white shadow-sm shadow-brand-700/10 hover:bg-brand-700 focus-visible:ring-brand-600/20',
        'secondary' => 'border border-line bg-surface text-ink-700 shadow-sm hover:border-line-strong hover:text-ink-900 focus-visible:ring-brand-600/10',
        'ghost' => 'text-ink-500 hover:bg-page hover:text-ink-900 focus-visible:ring-brand-600/10',
        'danger' => 'bg-danger text-white shadow-sm hover:bg-danger/90 focus-visible:ring-danger/20',
        'navy' => 'bg-navy-900 text-white shadow-sm hover:bg-navy-800 focus-visible:ring-navy-900/20',
    ];
    $classes = $base . ' ' . ($variants[$variant] ?? $variants['primary']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)
            <x-dynamic-component :component="'lucide-' . $icon" class="h-4 w-4 shrink-0" />
        @endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)
            <x-dynamic-component :component="'lucide-' . $icon" class="h-4 w-4 shrink-0" />
        @endif
        {{ $slot }}
    </button>
@endif
