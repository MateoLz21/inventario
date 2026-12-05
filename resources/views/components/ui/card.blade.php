@props(['padding' => 'p-5'])

<div {{ $attributes->merge(['class' => 'rounded-card border border-line bg-surface shadow-card ' . $padding]) }}>
    {{ $slot }}
</div>
