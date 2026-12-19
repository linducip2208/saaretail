@php
    $siteName = $settings['site_name'] ?? 'SAAS CORE';
    $brand = $landingBrand ?? [];
    $brandPrimary = $brand['primary_color'] ?? '#1668e8';
    $brandFavicon = $brand['favicon_url'] ?? null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Wawasan — {{ $siteName }}</title>
<meta name="description" content="Artikel, panduan, dan update produk {{ $siteName }}.">
<link rel="canonical" href="{{ route('saas.insights') }}">
@if($brandFavicon)<link rel="icon" href="{{ $brandFavicon }}">@else<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">@endif
<link rel="manifest" href="{{ route('pwa.manifest') }}">
<meta name="theme-color" content="{{ $brandPrimary }}">
<meta name="mobile-web-app-capable" content="yes">
<link rel="apple-touch-icon" href="{{ asset('pwa/apple-touch-icon.png') }}">
<link rel="stylesheet" href="{{ asset('app-assets/vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
<style>
:root{--navy:#0b1f4b;--blue:#1d4ed8;--sky:#eaf2ff;--mut:#5b6b82;--line:#e4ebf5}
*{box-sizing:border-box}body{margin:0;font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,sans-serif;color:#0f172a;line-height:1.55;background:#fff}a{color:inherit;text-decoration:none}.wrap{max-width:1120px;margin:0 auto;padding:0 22px}
header.site{border-bottom:1px solid var(--line);background:#fff;position:sticky;top:0;z-index:20}header.site .wrap{display:flex;align-items:center;gap:20px;min-height:72px}.brand{display:flex;align-items:center;gap:10px;font-weight:800;color:var(--navy);font-size:18px}.brand .logo{width:38px;height:38px;border-radius:12px;background:linear-gradient(135deg,#3b82f6,#1d4ed8);color:#fff;display:grid;place-items:center}.nav{margin-left:auto;display:flex;align-items:center;gap:20px;font-size:14px;font-weight:600;color:#334155;flex-wrap:wrap}.nav a:hover{color:var(--blue)}.btn{display:inline-flex;align-items:center;gap:8px;border-radius:999px;padding:11px 18px;font-weight:700;font-size:13.5px;background:var(--blue);color:#fff}.btn.ghost{background:#fff;color:var(--navy);border:1px solid #cfdcf0}
.hero{background:linear-gradient(180deg,#f5f9ff,#fff);padding:52px 0 34px}.hero h1{margin:0 0 10px;font-size:40px;letter-spacing:-1px;color:var(--navy);line-height:1.1}.hero p{margin:0;color:var(--mut);max-width:640px}.search{display:flex;gap:8px;margin-top:20px;flex-wrap:wrap}.search input{flex:1;min-width:220px;border:1px solid #cfd9e8;border-radius:10px;padding:10px 12px;font:inherit;font-size:14px}.search button{border:0;border-radius:10px;padding:10px 16px;font-weight:700;background:var(--navy);color:#fff;cursor:pointer}
main{padding:14px 0 56px}.grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}.card{border:1px solid var(--line);border-radius:16px;padding:20px;background:#fff;display:flex;flex-direction:column;gap:8px;transition:.15s}.card:hover{box-shadow:0 16px 34px rgba(15,23,42,.08);border-color:#bfd4ff;transform:translateY(-2px)}.meta{font-size:11.5px;color:#64748b;display:flex;gap:8px;flex-wrap:wrap}.card h2{margin:0;font-size:18px;line-height:1.3;color:var(--navy)}.card p{margin:0;color:var(--mut);font-size:13.5px}.card .more{margin-top:auto;color:var(--blue);font-weight:700;font-size:12.5px}.pager{display:flex;justify-content:space-between;align-items:center;margin-top:26px;font-size:13px;color:var(--mut)}.empty{border:1px dashed #cbd5e1;border-radius:14px;padding:28px;text-align:center;color:var(--mut)}footer{border-top:1px solid var(--line);padding:26px 0;color:var(--mut);font-size:12.5px}footer .wrap{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap}
@media(max-width:860px){.grid{grid-template-columns:repeat(2,1fr)}.hero h1{font-size:32px}}@media(max-width:560px){.grid{grid-template-columns:1fr}.wrap{padding:0 16px}.nav{gap:12px;font-size:12.5px}}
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
<section class="hero"><div class="wrap">
  <span style="color:var(--blue);font-weight:800;font-size:11px;text-transform:uppercase;letter-spacing:.12em">Wawasan</span>
  <h1>Artikel &amp; Update {{ $siteName }}</h1>
  <p>Konten yang dipublikasikan melalui CMS: panduan operasional, fitur produk, dan informasi bisnis.</p>
  <form class="search" method="GET" action="{{ route('saas.insights') }}">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari artikel..." aria-label="Cari artikel">
    <button type="submit"><i class="bi bi-search"></i> Cari</button>
  </form>
</div></section>
<main><div class="wrap">
  @if($posts->isEmpty())
    <div class="empty">Belum ada artikel yang dipublikasikan.</div>
  @else
    <div class="grid">
      @foreach($posts as $post)
      <a class="card" href="{{ route('saas.insight', ['slug' => $post->slug]) }}">
        <div class="meta">
          @if($post->published_at)<span>{{ $post->published_at->format('d M Y') }}</span>@endif
          @if($post->category)<span>· {{ $post->category->name }}</span>@endif
        </div>
        <h2>{{ $post->title }}</h2>
        <p>{{ \Illuminate\Support\Str::limit($post->excerpt ?: strip_tags((string) $post->content), 150) }}</p>
        <span class="more">Baca artikel <i class="bi bi-arrow-right"></i></span>
      </a>
      @endforeach
    </div>
    <div class="pager">
      <div>@if($posts->previousPageUrl())<a class="btn ghost" href="{{ $posts->previousPageUrl() }}"><i class="bi bi-arrow-left"></i> Sebelumnya</a>@endif</div>
      <span>Halaman {{ $posts->currentPage() }} dari {{ $posts->lastPage() }}</span>
      <div>@if($posts->nextPageUrl())<a class="btn ghost" href="{{ $posts->nextPageUrl() }}">Berikutnya <i class="bi bi-arrow-right"></i></a>@endif</div>
    </div>
  @endif
</div></main>
<footer><div class="wrap">
  <span>&copy; {{ date('Y') }} {{ $siteName }}.</span>
  <div>
    @if($footerMenuItems->isNotEmpty())
      @foreach($footerMenuItems as $item)<a href="{{ $item->url }}" style="margin-left:12px">{{ $item->label }}</a>@endforeach
    @else
      <a href="{{ route('saas.page', ['slug' => 'tentang']) }}">Tentang</a><a href="{{ route('saas.pricing') }}" style="margin-left:12px">Harga</a><a href="{{ route('saas.page', ['slug' => 'kontak']) }}" style="margin-left:12px">Kontak</a>
    @endif
  </div>
</div></footer>
</body>
</html>
