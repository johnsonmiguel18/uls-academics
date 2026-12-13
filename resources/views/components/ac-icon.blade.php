@props(['name'])
{{-- Site icons, drawn like the other inline SVGs here (24 x 24 grid, 2px round strokes) and sized and colored by
     the text around them (.ac-icon in academics.css), so they stay sharp at any screen density and look the same
     on every device. Never use emoji or symbol characters as icons. Decorative: the text next to an icon says what
     it means, so screen readers skip it. Usage: <x-ac-icon name="arrow-right" /> --}}
@php
    $paths = [
        'arrow-right' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
        'arrow-left' => '<path d="M19 12H5"/><path d="m12 19-7-7 7-7"/>',
        'arrow-up-right' => '<path d="M7 17 17 7"/><path d="M7 7h10v10"/>', // opens another website
        'chevrons-right' => '<path d="m6 17 5-5-5-5"/><path d="m13 17 5-5-5-5"/>', // "Visit now" (a partner's website)
        'star' => '<path d="m12 2.5 2.94 5.96 6.56.95-4.75 4.63 1.12 6.54L12 17.49l-5.87 3.09 1.12-6.54L2.5 9.41l6.56-.95z"/>',
    ];
@endphp
<svg {{ $attributes->class(['ac-icon', 'ac-icon-'.$name]) }} viewBox="0 0 24 24" aria-hidden="true" focusable="false">{!! $paths[$name] !!}</svg>