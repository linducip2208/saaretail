@extends('docs.layout')

@section('content')
<section class="docs-hero">
    <span class="docs-hero-badge"><x-ti name="sparkles" /> Dokumentasi Resmi &middot; {{ $stats['sections'] }} Kategori &middot; {{ $stats['articles'] }} Artikel</span>
    <h1>Semua yang perlu Anda ketahui tentang SAARetail &amp; SAAS CORE</h1>
    <p>{{ config('docs.description') }}</p>

    <form class="docs-hero-search" action="{{ route('docs') }}" method="GET" role="search">
        <x-ti name="search" />
        <label class="docs-sr-only" for="docsHeroSearch">Cari artikel dokumentasi</label>
        <input id="docsHeroSearch" type="search" name="q" value="{{ $query }}" placeholder="Cari: payment gateway, section builder, tenant, stock opname..." autocomplete="off">
        <button type="submit">Cari Dokumentasi</button>
    </form>

    <div class="docs-hero-actions">
        <a class="docs-btn docs-btn-primary" href="{{ route('docs.show', ['start', 'ringkasan']) }}">
            Mulai dari Ringkasan Produk <x-ti name="arrow-right" />
        </a>
        <a class="docs-btn" href="{{ route('docs.show', ['saas-admin', 'masuk-dashboard']) }}">
            <x-ti name="layout-dashboard" /> Panduan Panel /saas
        </a>
        <a class="docs-btn" href="{{ route('docs.api') }}">
            <x-ti name="code" /> API Reference
        </a>
    </div>

    <div class="docs-hero-stats">
        <div class="docs-hero-stat"><strong>{{ $stats['articles'] }}</strong><span>Artikel panduan</span></div>
        <div class="docs-hero-stat"><strong>{{ $stats['screenshots'] }}+</strong><span>Screenshot asli aplikasi</span></div>
        <div class="docs-hero-stat"><strong>{{ $stats['sections'] }}</strong><span>Kategori dokumentasi</span></div>
        <div class="docs-hero-stat"><strong>6</strong><span>Produk &amp; panel dalam satu platform</span></div>
    </div>
</section>

@if($query !== '')
    <section class="docs-block" aria-label="Hasil pencarian">
        <div class="docs-search-summary">
            <span>
                Hasil untuk <strong>&ldquo;{{ $query }}&rdquo;</strong>:
                <strong>{{ count($results) }}</strong> artikel ditemukan.
            </span>
            <a class="docs-btn" href="{{ route('docs') }}"><x-ti name="x" /> Reset pencarian</a>
        </div>

        @if(count($results) > 0)
            <div class="docs-result-list">
                @foreach($results as $result)
                    <a class="docs-result" href="{{ $result['url'] }}">
                        <small>{{ $result['section_title'] }}</small>
                        <h3>{{ $result['title'] }}</h3>
                        <p>{{ $result['description'] ?: \Illuminate\Support\Str::limit($result['plain_text'], 150) }}</p>
                    </a>
                @endforeach
            </div>
        @else
            <div class="docs-card" style="text-align:center;padding:2.5rem 1.5rem">
                <div class="docs-card-icon" style="margin:0 auto 0.85rem"><x-ti name="search" /></div>
                <h3>Tidak ada artikel yang cocok</h3>
                <p>Coba kata kunci lain seperti <strong>tenant</strong>, <strong>CMS</strong>, <strong>billing</strong>, <strong>RestO</strong>, atau <strong>backup</strong>.</p>
                <div style="margin-top:1rem">
                    <a class="docs-btn docs-btn-primary" href="{{ route('docs') }}">Lihat semua dokumentasi</a>
                </div>
            </div>
        @endif
    </section>
@else
    <section class="docs-block" aria-labelledby="quick-start-title">
        <div class="docs-block-head">
            <div>
                <div class="docs-eyebrow">Quick Start</div>
                <h2 id="quick-start-title">Mulai dalam 3 langkah</h2>
                <p>Dari pendaftaran trial sampai membuka panel admin dan workspace perusahaan.</p>
            </div>
        </div>
        <div class="docs-steps">
            <div class="docs-step">
                <h3>Daftar &amp; pilih paket trial</h3>
                <p>Isi data perusahaan, pilih aplikasi pertama dan plan langganan. Tenant, database terisolasi, dan langganan trial dibuat otomatis.</p>
                <a href="{{ route('docs.show', ['start', 'pendaftaran-trial']) }}">Baca panduan pendaftaran <x-ti name="arrow-right" /></a>
            </div>
            <div class="docs-step">
                <h3>Masuk ke panel admin</h3>
                <p>Superadmin mengelola seluruh tenant, produk, plan, billing, payment gateway, CMS, dan keamanan dari panel Metronic <strong>/saas</strong>.</p>
                <a href="{{ route('docs.show', ['saas-admin', 'masuk-dashboard']) }}">Panduan panel /saas <x-ti name="arrow-right" /></a>
            </div>
            <div class="docs-step">
                <h3>Kelola toko &amp; operasional</h3>
                <p>Pemilik toko masuk ke aplikasi POS Retail, mengelola cabang, langganan produk, API key, webhook, serta aplikasi vertikal.</p>
                <a href="{{ route('docs.show', ['tenant', 'workspace-tenant']) }}">Panduan workspace tenant <x-ti name="arrow-right" /></a>
            </div>
        </div>
    </section>

    @if(count($featured) > 0)
    <section class="docs-block" aria-labelledby="featured-shots-title">
        <div class="docs-block-head">
            <div>
                <div class="docs-eyebrow">Screenshot Asli</div>
                <h2 id="featured-shots-title">Tampilan nyata aplikasi</h2>
                <p>Semua gambar di dokumentasi ini diambil langsung dari aplikasi yang berjalan — bukan mockup.</p>
            </div>
            <a class="docs-btn" href="{{ route('docs.section', 'saas-admin') }}"><x-ti name="layout-dashboard" /> Jelajahi Panel /saas</a>
        </div>
        <div class="docs-featured-grid">
            @foreach($featured as $featuredName => $featuredItem)
                @php($featuredUrl = ! empty($featuredItem['doc']) ? route('docs.show', explode('/', $featuredItem['doc'])) : route('docs'))
                <a class="docs-featured-card" href="{{ $featuredUrl }}">
                    @include('docs.partials.shot', [
                        'src' => $featuredName,
                        'caption' => $featuredItem['title'],
                        'url' => $featuredItem['path'] ?? '/',
                        'hideCaption' => true,
                    ])
                    <div class="docs-featured-meta">
                        <div>
                            <strong>{{ $featuredItem['title'] }}</strong>
                            <span>{{ $featuredItem['desc'] ?? '' }}</span>
                        </div>
                        <x-ti name="arrow-up-right" />
                    </div>
                </a>
            @endforeach
        </div>
    </section>
    @endif

    <section class="docs-block" aria-labelledby="docs-sections-title">
        <div class="docs-block-head">
            <div>
                <div class="docs-eyebrow">Kategori</div>
                <h2 id="docs-sections-title">Jelajahi semua dokumentasi</h2>
                <p>Panduan lengkap untuk setiap panel, aplikasi, integrasi, dan proses operasional.</p>
            </div>
        </div>
        <div class="docs-grid">
            @foreach($sections as $section)
                @php($sectionFirst = $section['articles'][0] ?? null)
                <div class="docs-card">
                    <div class="docs-card-top">
                        <span class="docs-card-icon"><x-ti :name="$section['icon'] ?? 'book'" /></span>
                        <span class="docs-card-count">{{ count($section['articles']) }} artikel</span>
                    </div>
                    <h3>
                        @if($sectionFirst)
                            <a href="{{ $sectionFirst['url'] }}">{{ $section['title'] }}</a>
                        @else
                            {{ $section['title'] }}
                        @endif
                    </h3>
                    <p>{{ $section['description'] ?? '' }}</p>
                    <div class="docs-card-links">
                        @foreach(array_slice($section['articles'], 0, 4) as $article)
                            <a href="{{ $article['url'] }}">
                                <span>{{ $article['title'] }}</span>
                                <x-ti name="chevron-right" />
                            </a>
                        @endforeach
                    </div>
                    @if(count($section['articles']) > 4)
                        <a class="docs-card-more" href="{{ route('docs.section', $section['key']) }}">Lihat semua {{ count($section['articles']) }} artikel &rarr;</a>
                    @elseif(! empty($section['key']))
                        <a class="docs-card-more" href="{{ route('docs.section', $section['key']) }}">Buka kategori &rarr;</a>
                    @endif
                </div>
            @endforeach
        </div>
    </section>

    @if(count($demoAccounts) > 0)
    <section class="docs-block" aria-labelledby="demo-accounts-title">
        <div class="docs-demo">
            <h3 id="demo-accounts-title">Akun Demo — 5 Role</h3>
            <p>Instance ini berjalan dalam mode demo/local. Password semua akun: <code>password</code>. Jangan gunakan kredensial ini di produksi.</p>
            <table>
                <thead>
                    <tr><th>Role</th><th>Email</th><th>Password</th><th>Cakupan</th></tr>
                </thead>
                <tbody>
                    @foreach($demoAccounts as $account)
                        <tr>
                            <td><span class="docs-role-pill">{{ $account['role'] }}</span></td>
                            <td><code>{{ $account['email'] }}</code></td>
                            <td><code>{{ $account['password'] }}</code></td>
                            <td>{{ $account['scope'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
    @endif

    <section class="docs-block" aria-label="Bantuan">
        <div class="docs-card" style="flex-direction:row;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;background:linear-gradient(135deg,#eff6ff,#ffffff)">
            <div style="max-width:620px">
                <div class="docs-eyebrow">Butuh bantuan lain?</div>
                <h3 style="margin-bottom:0.25rem">Tanya tim, baca FAQ, atau cek status kesiapan platform</h3>
                <p>Kami menyediakan kanal kontak, pusat bantuan di panel SaaS, dan halaman FAQ untuk pertanyaan umum.</p>
            </div>
            <div style="display:flex;gap:0.55rem;flex-wrap:wrap">
                <a class="docs-btn" href="{{ route('faq') }}"><x-ti name="help" /> FAQ</a>
                <a class="docs-btn" href="{{ route('contact') }}"><x-ti name="message" /> Kontak</a>
                <a class="docs-btn docs-btn-primary" href="{{ route('saas.register') }}"><x-ti name="rocket" /> Mulai Trial</a>
            </div>
        </div>
    </section>
@endif
@endsection
