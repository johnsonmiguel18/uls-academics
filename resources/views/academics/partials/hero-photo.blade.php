{{-- A hero photo filling the whole banner (Site settings: Home page / Global engagement → Hero photo).
     Placed first inside a section with the "has-photo" class; the photo is cropped to fit (object-fit: cover),
     never stretched, around the chosen focus. $image, $alt (empty: decorative), $position (center, top, bottom,
     left, right). --}}
@php($position = in_array($position ?? 'center', ['center', 'top', 'bottom', 'left', 'right'], true) ? $position : 'center')
<img class="ac-hero-bg is-focus-{{ $position }}" src="{{ \App\Support\Thumb::url($image, 960) }}"
     srcset="{{ \App\Support\Thumb::bannerSrcset($image) }}" sizes="100vw"
     alt="{{ $alt ?? '' }}" fetchpriority="high" decoding="async">
