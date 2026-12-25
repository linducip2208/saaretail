@extends('saas.layout')
@section('title', 'Audit SEO CMS')
@section('content')
<div class="top">
    <div style="flex:1">
        <h1 style="margin:0">Audit SEO Konten</h1>
        <p class="mut" style="margin:2px 0 0">Pemeriksaan kelengkapan meta title, meta description, gambar cover/OG, panjang konten, dan duplikasi judul SEO untuk halaman &amp; artikel.</p>
    </div>
    <a class="btn sec" href="{{ route('saas.cms') }}">Kembali ke CMS</a>
</div>

<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr));margin-bottom:12px">
    <div class="card"><div class="mut">Total konten</div><h2 style="margin:4px 0 0">{{ $summary['total'] }}</h2></div>
    <div class="card"><div class="mut">Skor rata-rata</div><h2 style="margin:4px 0 0">{{ $summary['average'] }}/100</h2></div>
    <div class="card"><div class="mut">Sudah optimal</div><h2 style="margin:4px 0 0">{{ $summary['perfect'] }}</h2></div>
    <div class="card"><div class="mut">Perlu perbaikan</div><h2 style="margin:4px 0 0">{{ $summary['with_issues'] }}</h2></div>
</div>

<div class="card">
<div class="table-responsive">
<table>
<thead><tr><th>Tipe</th><th>Judul</th><th>Alamat URL</th><th>Status</th><th>Skor</th><th>Meta title</th><th>Meta desc</th><th>Kata</th><th>Temuan</th></tr></thead>
<tbody>
@forelse($items as $item)
<tr>
    <td><span class="badge">{{ $item['type'] }}</span></td>
    <td><strong>{{ $item['title'] }}</strong>@if($item['meta_title'] !== '')<br><span class="mut">SEO: {{ $item['meta_title'] }}</span>@endif</td>
    <td><code>{{ $item['slug'] }}</code></td>
    <td class="mut">{{ $item['status'] }}</td>
    <td><span class="badge {{ $item['score'] >= 90 ? 'pass' : ($item['score'] >= 70 ? 'warning' : 'fail') }}">{{ $item['score'] }}/100</span></td>
    <td class="mut">{{ $item['meta_title_length'] }} kar.</td>
    <td class="mut">{{ $item['meta_description_length'] }} kar.</td>
    <td class="mut">{{ $item['word_count'] }}</td>
    <td>
        @if($item['issues'] === [])
            <span class="mut">Tidak ada temuan.</span>
        @else
            <ul style="margin:0;padding-left:18px">
                @foreach($item['issues'] as $issue)
                <li>{{ $issue }}</li>
                @endforeach
            </ul>
        @endif
    </td>
</tr>
@empty
<tr><td colspan="9" class="mut">Belum ada konten CMS untuk diaudit.</td></tr>
@endforelse
</tbody>
</table>
</div>
</div>
@endsection
