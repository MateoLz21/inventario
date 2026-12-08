@props(['label' => null, 'name' => null, 'error' => null, 'rows' => 3])

@php
    $id = $attributes->get('id') ?? $name;
    $mensaje = $error ?? ($name ? $errors->first($name) : null);
@endphp

<div>
    @if ($label)
        <label for="{{ $id }}" class="label">{{ $label }}</label>
    @endif

    <textarea id="{{ $id }}" rows="{{ $rows }}" @if ($name) name="{{ $name }}" @endif
              {{ $attributes->merge(['class' => 'field resize-none ' . ($mensaje ? 'field-error' : '')]) }}>{{ $slot }}</textarea>

    @if ($mensaje)
        <p class="mt-1.5 text-xs font-medium text-danger">{{ $mensaje }}</p>
    @endif
</div>
