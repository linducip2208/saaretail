@extends('docs.layout')

@section('content')
<article class="docs-article">
    <header class="docs-article-header">
        <nav class="docs-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('docs') }}">Dokumentasi</a>
            <x-ti name="chevron-right" />
            <a href="{{ route('docs.section', $article['section']) }}">{{ $article['section_title'] }}</a>
            <x-ti name="chevron-right" />
            <span>{{ $article['title'] }}</span>
        </nav>

        <a class="docs-article-section-pill" href="{{ route('docs.section', $article['section']) }}">
            <x-ti :name="$article['section_icon'] ?? 'book'" /> {{ $article['section_title'] }}
        </a>

        <h1>{{ $article['title'] }}</h1>
        @if($article['description'])
            <p class="docs-article-lead">{{ $article['description'] }}</p>
        @endif

        <div class="docs-article-meta">
            <span><x-ti name="clock" /> {{ $article['reading_time'] }} menit baca</span>
            @if($article['updated'])
                <span><x-ti name="calendar" /> Diperbarui {{ $article['updated'] }}</span>
            @endif
            <span><x-ti name="book" /> {{ $article['section_title'] }}</span>
        </div>
    </header>

    <div class="doc-prose">
        {!! $article['html'] !!}
    </div>
</article>

<nav class="docs-pager" aria-label="Navigasi artikel sebelumnya dan berikutnya">
    @if(! empty($neighbors['prev']))
        <a class="prev" href="{{ $neighbors['prev']['url'] }}">
            <span><x-ti name="arrow-left" /> Sebelumnya</span>
            <strong>{{ $neighbors['prev']['title'] }}</strong>
        </a>
    @else
        <span class="docs-pager-empty"></span>
    @endif

    @if(! empty($neighbors['next']))
        <a class="next" href="{{ $neighbors['next']['url'] }}">
            <span>Berikutnya <x-ti name="arrow-right" /></span>
            <strong>{{ $neighbors['next']['title'] }}</strong>
        </a>
    @else
        <span class="docs-pager-empty"></span>
    @endif
</nav>
@endsection
