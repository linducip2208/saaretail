@extends('docs.layout')

@section('content')
<section class="docs-section-head">
    <span class="docs-card-icon"><x-ti :name="$section['icon'] ?? 'book'" /></span>
    <div>
        <nav class="docs-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('docs') }}">Dokumentasi</a>
            <x-ti name="chevron-right" />
            <span>{{ $section['title'] }}</span>
        </nav>
        <h1>{{ $section['title'] }}</h1>
        <p>{{ $section['description'] ?? 'Panduan lengkap kategori ini.' }}</p>
        <div class="docs-article-meta" style="margin-top:0.85rem">
            <span><x-ti name="book" /> {{ count($section['articles']) }} artikel</span>
            <span><x-ti name="photo" /> Screenshot asli aplikasi</span>
        </div>
    </div>
</section>

@if(count($section['articles']) > 0)
    <div class="docs-article-list">
        @foreach($section['articles'] as $article)
            <a class="docs-article-card" href="{{ $article['url'] }}">
                <h2>{{ $article['title'] }}</h2>
                <p>{{ $article['description'] ?: \Illuminate\Support\Str::limit($article['plain_text'], 140) }}</p>
                <div class="docs-article-card-foot">
                    <span>
                        <x-ti name="clock" /> {{ $article['reading_time'] }} menit baca
                    </span>
                    <span class="docs-read-more">Baca &rarr;</span>
                </div>
            </a>
        @endforeach
    </div>
@else
    <div class="docs-card" style="margin-top:1.25rem">
        <h3>Belum ada artikel</h3>
        <p>Dokumentasi untuk kategori ini sedang disiapkan.</p>
    </div>
@endif

<div style="margin-top:1.5rem">
    <a class="docs-btn" href="{{ route('docs') }}"><x-ti name="arrow-left" /> Kembali ke ringkasan dokumentasi</a>
</div>
@endsection
