@props(['href' => null, 'bahaya' => false])

@php
    $kelas = 'block w-full rounded-xl px-3 py-2 text-left text-sm font-medium '
        .($bahaya ? 'text-red-600 hover:bg-red-50' : 'text-marian-800 hover:bg-marian-50');
@endphp

@if ($href)
    <a href="{{ $href }}" role="menuitem" {{ $attributes->merge(['class' => $kelas]) }}>{{ $slot }}</a>
@else
    <button type="button" role="menuitem" {{ $attributes->merge(['class' => $kelas]) }}>{{ $slot }}</button>
@endif
