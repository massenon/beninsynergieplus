@props(['image', 'sizes' => '100vw', 'class' => '', 'loading' => 'lazy', 'priority' => false])
@php
    $widths = $image['widths'];
    $srcset = $widths === []
        ? null
        : collect($widths)->map(fn ($w) => $image['base'].'-'.$w.'.'.$image['ext'].' '.$w.'w')->implode(', ');
    $src = $widths === [] ? $image['base'].'.'.$image['ext'] : $image['base'].'-'.max($widths).'.'.$image['ext'];
@endphp
<picture>@if ($srcset)<source type="image/webp" srcset="{{ $srcset }}" sizes="{{ $sizes }}">@endif<img src="{{ $src }}" @if ($srcset) srcset="{{ $srcset }}" sizes="{{ $sizes }}" @endif @if ($image['width']) width="{{ $image['width'] }}" height="{{ $image['height'] }}" @endif alt="{{ $image['alt'] }}" @if ($image['alt'] === '') role="presentation" @elseif ($image['title']) title="{{ $image['title'] }}" @endif decoding="async" @if ($priority) fetchpriority="high" @else loading="{{ $loading }}" @endif @if ($class) class="{{ $class }}" @endif></picture>
