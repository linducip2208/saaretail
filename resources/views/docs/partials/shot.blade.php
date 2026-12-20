@php
    $shotSrc = $src ?? '';
    if ($shotSrc !== '' && ! str_starts_with($shotSrc, '/')) {
        $shotSrc = str_starts_with($shotSrc, 'docs/screenshots/')
            ? '/' . $shotSrc
            : '/docs/screenshots/' . $shotSrc . '.jpg';
    }
    $shotCaption = $caption ?? 'Tampilan aplikasi SAARetail';
    $shotUrl = $url ?? ('/' . ltrim($shotSrc, '/'));
    $shotDims = $shotSrc !== '' ? @getimagesize(public_path(ltrim($shotSrc, '/'))) : false;
    $shotW = is_array($shotDims) ? ($shotDims[0] ?? 1440) : 1440;
    $shotH = is_array($shotDims) ? ($shotDims[1] ?? 900) : 900;
@endphp
<figure class="doc-shot {{ $class ?? '' }}">
    <div class="doc-shot-window">
        <div class="doc-shot-bar">
            <span class="doc-shot-dots" aria-hidden="true"><i></i><i></i><i></i></span>
            <span class="doc-shot-url">{{ $shotUrl }}</span>
        </div>
        <button type="button" class="doc-shot-open" data-zoom-src="{{ $shotSrc }}" data-zoom-alt="{{ $shotCaption }}" aria-label="Perbesar screenshot: {{ $shotCaption }}">
            <img src="{{ $shotSrc }}" alt="{{ $shotCaption }}" width="{{ $shotW }}" height="{{ $shotH }}" loading="lazy" decoding="async">
        </button>
    </div>
    @if(! empty($hideCaption))
        {{-- caption hidden for compact cards --}}
    @else
        <figcaption>{{ $shotCaption }}</figcaption>
    @endif
</figure>
