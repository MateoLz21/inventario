@props(['label' => null, 'name' => null, 'error' => null, 'type' => 'text'])

@php
    $id = $attributes->get('id') ?? $name;
    $mensaje = $error ?? ($name ? $errors->first($name) : null);
@endphp

<div>
    @if ($label)
        <label for="{{ $id }}" class="label">{{ $label }}</label>
    @endif

    <input id="{{ $id }}" type="{{ $type }}" @if ($name) name="{{ $name }}" @endif
           {{ $attributes->merge(['class' => 'field ' . ($mensaje ? 'field-error' : '')]) }}>

    @if ($mensaje)
        <p class="mt-1.5 text-xs font-medium text-danger">{{ $mensaje }}</p>
    @endif
</div>
