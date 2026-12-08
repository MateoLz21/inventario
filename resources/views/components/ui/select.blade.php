@props(['label' => null, 'name' => null, 'error' => null])

@php
    $id = $attributes->get('id') ?? $name;
    $mensaje = $error ?? ($name ? $errors->first($name) : null);
@endphp

<div>
    @if ($label)
        <label for="{{ $id }}" class="label">{{ $label }}</label>
    @endif

    <select id="{{ $id }}" @if ($name) name="{{ $name }}" @endif
            {{ $attributes->merge(['class' => 'field ' . ($mensaje ? 'field-error' : '')]) }}>
        {{ $slot }}
    </select>

    @if ($mensaje)
        <p class="mt-1.5 text-xs font-medium text-danger">{{ $mensaje }}</p>
    @endif
</div>
