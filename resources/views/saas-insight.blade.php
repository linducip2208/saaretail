@php
  $siteName = $settings['site_name'] ?? 'SAAS CORE';
  $metaTitle = $post->meta_title ?: $post->title.' — '.$siteName;
  $metaDescription = $post->meta_description ?: ($post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags((string) $post->content), 150));
  $brand = $landingBrand ?? [];
  $brandPrimary = $brand['primary_color'] ?? '#1668e8';
  $brandFavicon = $brand['favicon_url'] ?? null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $metaTitle }}</title>
<meta name="description" content="{{ $metaDescription }}">
<link rel="canonical" href="{{ route('saas.insight', ['slug' => $post->slug]) }}">
<meta property="og:title" content="{{ $metaTitle }}">
<meta property="og:description" content="{{ $metaDescription }}">
<meta property="og:type" content="article">
@if($brandFavicon)<link rel="icon" href="{{ $brandFavicon }}">@else<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">@endif
<link rel="manifest" href="{{ route('pwa.manifest') }}">
<meta name="theme-color" content="{{ $brandPrimary }}">
<meta name="mobile-web-app-capable" content="yes">
<link rel="apple-touch-icon" href="{{ asset('pwa/apple-touch-icon.png') }}">
<link rel="stylesheet" href="{{ asset('app-assets/vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
<script nonce="{{ csp_nonce() }}" type="application/ld+json">{!! $articleSchema !!}</script>
<style>
:root{--navy:#0b1f4b;--blue:#1d4ed8;--mut:#5b6b82;--line:#e4ebf5}
*{box-sizing:border-box}body{margin:0;font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,sans-serif;color:#0f172a;line-height:1.6;background:#fff}a{color:inherit;text-decoration:none}.wrap{max-width:920px;margin:0 auto;padding:0 22px}
header.site{border-bottom:1px solid var(--line);background:#fff;position:sticky;top:0;z-index:20}header.site .wrap{display:flex;align-items:center;gap:20px;min-height:72px;max-width:1120px}.brand{display:flex;align-items:center;gap:10px;font-weight:800;color:var(--navy);font-size:18px}.brand .logo{width:38px;height:38px;border-radius:12px;background:linear-gradient(135deg,#3b82f6,#1d4ed8);color:#fff;display:grid;place-items:center}.nav{margin-left:auto;display:flex;align-items:center;gap:18px;font-size:13.5px;font-weight:600;color:#334155;flex-wrap:wrap}.nav a:hover{color:var(--blue)}.btn{display:inline-flex;align-items:center;gap:8px;border-radius:999px;padding:10px 16px;font-weight:700;font-size:13px;background:var(--blue);color:#fff}.btn.ghost{background:#fff;color:var(--navy);border:1px solid #cfdcf0}
 article{padding:44px 0 30px}article .meta{font-size:12px;color:#64748b;display:flex;gap:10px;flex-wrap:wrap;margin-bottom:10px}article h1{margin:0 0 12px;font-size:40px;line-height:1.12;letter-spacing:-1px;color:var(--navy)}article .lead{font-size:17px;color:#475569;margin:0 0 24px}.prose{font-size:15.5px;color:#334155;line-height:1.75}.prose h2,.prose h3{color:var(--navy);line-height:1.25}.prose a{color:var(--blue);text-decoration:underline}.prose img{border-radius:14px;max-width:100%;height:auto}.prose table{width:100%;border-collapse:collapse}.prose th,.prose td{border:1px solid var(--line);padding:8px;text-align:left}.related{margin-top:40px;border-top:1px solid var(--line);padding-top:26px}.related h2{font-size:20px;color:var(--navy);margin:0 0 14px}.related .grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}.related a{border:1px solid var(--line);border-radius:14px;padding:16px;display:block}.related a:hover{border-color:#bfd4ff;box-shadow:0 12px 26px rgba(15,23,42,.07)}.related strong{display:block;color:var(--navy);font-size:15px;line-height:1.35;margin-bottom:4px}.related span{font-size:12px;color:var(--mut)}.back{display:inline-block;margin-bottom:16px;color:var(--blue);font-weight:700;font-size:13px}
 footer{border-top:1px solid var(--line);padding:26px 0;color:var(--mut);font-size:12.5px;margin-top:34px}footer .wrap{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;max-width:1120px}
 @media(max-width:760px){article h1{font-size:30px}.related .grid{grid-template-columns:1fr}.wrap{padding:0 16px}}
</style>
</head>
<body>
<header class="site"><div class="wrap">
  <a class="brand" href="{{ route('home') }}"><span class="logo"><i class="bi bi-boxes"></i></span>{{ $siteName }}</a>
  <nav class="nav" aria-label="Navigasi">
    @if($mainMenuItems->isNotEmpty())
      @foreach($mainMenuItems as $item)<a href="{{ $item->url }}">{{ $item->label }}</a>@endforeach
    @else
      <a href="{{ route('home') }}">Beranda</a><a href="{{ route('saas.products') }}">Produk</a><a href="{{ route('saas.pricing') }}">Harga</a><a href="{{ route('saas.page', ['slug' => 'kontak']) }}">Kontak</a>
    @endif
    <a class="btn" href="/daftar">Mulai Gratis</a>
  </nav>
</div></header>
<div class="wrap">
  <article>
    <a class="back" href="{{ route('saas.insights') }}"><i class="bi bi-arrow-left"></i> Semua artikel</a>
    <div class="meta">
      @if($post->published_at)<span>{{ $post->published_at->format('d M Y') }}</span>@endif
      @if($post->category)<span>· {{ $post->category->name }}</span>@endif
      @if($post->author_name)<span>· {{ $post->author_name }}</span>@endif
      <span>· {{ number_format((int) $post->views) }} views</span>
    </div>
    <h1>{{ $post->title }}</h1>
    @if($post->excerpt)<p class="lead">{{ $post->excerpt }}</p>@endif
    @if($post->tags && count($post->tags))
    <div class="meta">@foreach($post->tags as $tag)<span>#{{ $tag }}</span>@endforeach</div>
    @endif
    <div class="prose">{!! $post->content !!}</div>

    @if($related->isNotEmpty())
    <div class="related">
      <h2>Artikel Terkait</h2>
      <div class="grid">
        @foreach($related as $r)
        <a href="{{ route('saas.insight', ['slug' => $r->slug]) }}"><strong>{{ $r->title }}</strong><span>{{ $r->published_at?->format('d M Y') }}</span></a>
        @endforeach
      </div>
    </div>
    @endif
  </article>
</div>
<footer><div class="wrap">
  <span>&copy; {{ date('Y') }} {{ $siteName }}.</span>
  <div><a href="{{ route('saas.insights') }}">Wawasan</a><a href="{{ route('saas.pricing') }}" style="margin-left:12px">Harga</a><a href="{{ route('saas.page', ['slug' => 'kontak']) }}" style="margin-left:12px">Kontak</a></div>
</div></footer>
</body>
</html>
