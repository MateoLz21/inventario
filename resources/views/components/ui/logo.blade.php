@props(['empresa' => null, 'size' => 'md'])

@php
    $dimensiones = match ($size) {
        'sm' => 'h-8 w-8 rounded-lg text-[10px]',
        'lg' => 'h-14 w-14 rounded-2xl text-base',
        default => 'h-11 w-11 rounded-xl text-xs',
    };
    $logo = $empresa?->logoUrl();
@endphp

@if ($logo)
    <img src="{{ $logo }}" alt="Logo de {{ $empresa->nombre }}"
         class="{{ $dimensiones }} shrink-0 bg-white object-contain ring-1 ring-line">
@else
    <span class="{{ $dimensiones }} grid shrink-0 place-items-center bg-navy-900 font-bold tracking-wide text-white ring-1 ring-navy-800">
        {{ $empresa ? strtoupper($empresa->siglas) : 'TI' }}
    </span>
@endif
