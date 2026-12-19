@extends('saas.layout')
@section('title', 'Analitik Landing')
@section('content')
<div class="top" style="margin-bottom:14px">
    <div style="flex:1">
        <h1 style="margin:0">Analitik Landing</h1>
        <p class="mut" style="margin:3px 0 0">Page view, unique visitor, sumber UTM, dan konversi lead landing page. Data {{ $days }} hari terakhir (mulai {{ $from->format('d M Y') }}).</p>
    </div>
    <a class="btn sec" href="{{ route('saas.cms.landing') }}">Landing Builder</a>
    <a class="btn sec" href="{{ route('saas.cms') }}">CMS &amp; Leads</a>
</div>

<div class="card">
    <form method="GET" action="{{ route('saas.cms.landing.analytics') }}" style="display:flex;gap:8px;align-items:end;flex-wrap:wrap">
        <div><label>Periode</label>
            <select name="days">
                @foreach([7 => '7 hari', 30 => '30 hari', 90 => '90 hari', 365 => '1 tahun'] as $val => $label)
                    <option value="{{ $val }}" @selected($days === $val)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn sec" type="submit">Terapkan</button>
    </form>
</div>

<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:14px">
    <div class="card"><span class="mut">Page View</span><div style="font-size:28px;font-weight:800">{{ number_format($metrics['page_views']) }}</div></div>
    <div class="card"><span class="mut">Unique Visitor</span><div style="font-size:28px;font-weight:800">{{ number_format($metrics['unique_visitors']) }}</div></div>
    <div class="card"><span class="mut">Lead Baru</span><div style="font-size:28px;font-weight:800">{{ number_format($metrics['leads']) }}</div><span class="mut" style="font-size:11px">{{ number_format($metrics['attributed_leads']) }} dengan atribusi</span></div>
    <div class="card"><span class="mut">Konversi (event / view)</span><div style="font-size:28px;font-weight:800">{{ number_format((float) $metrics['conversion_rate'], 2) }}%</div><span class="mut" style="font-size:11px">{{ number_format($metrics['lead_events']) }} event submit</span></div>
</div>

<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(320px,1fr))">
    <div class="card">
        <h2 style="margin-top:0">Sumber UTM</h2>
        <div class="table-responsive"><table>
            <tr><th>utm_source</th><th>Page View</th></tr>
            @forelse($topSources as $row)<tr><td>{{ $row->utm_source }}</td><td>{{ number_format((int) $row->total) }}</td></tr>
            @empty<tr><td colspan="2" class="mut">Belum ada traffic dengan UTM.</td></tr>@endforelse
        </table></div>
    </div>
    <div class="card">
        <h2 style="margin-top:0">Kampanye (utm_campaign)</h2>
        <div class="table-responsive"><table>
            <tr><th>utm_campaign</th><th>Page View</th></tr>
            @forelse($topCampaigns as $row)<tr><td>{{ $row->utm_campaign }}</td><td>{{ number_format((int) $row->total) }}</td></tr>
            @empty<tr><td colspan="2" class="mut">Belum ada traffic kampanye.</td></tr>@endforelse
        </table></div>
    </div>
    <div class="card">
        <h2 style="margin-top:0">Halaman Terpopuler</h2>
        <div class="table-responsive"><table>
            <tr><th>Path</th><th>Page View</th></tr>
            @forelse($topPages as $row)<tr><td><code>{{ $row->path }}</code></td><td>{{ number_format((int) $row->total) }}</td></tr>
            @empty<tr><td colspan="2" class="mut">Belum ada page view.</td></tr>@endforelse
        </table></div>
    </div>
    <div class="card">
        <h2 style="margin-top:0">Referrer</h2>
        <div class="table-responsive"><table>
            <tr><th>Referrer</th><th>Page View</th></tr>
            @forelse($topReferrers as $row)<tr><td style="word-break:break-all">{{ $row->referrer }}</td><td>{{ number_format((int) $row->total) }}</td></tr>
            @empty<tr><td colspan="2" class="mut">Belum ada referrer.</td></tr>@endforelse
        </table></div>
    </div>
    <div class="card">
        <h2 style="margin-top:0">Lead per Sumber / UTM</h2>
        <div class="table-responsive"><table>
            <tr><th>Sumber</th><th>Lead</th></tr>
            @forelse($leadSources as $row)<tr><td>{{ $row->label }}</td><td>{{ number_format((int) $row->total) }}</td></tr>
            @empty<tr><td colspan="2" class="mut">Belum ada lead pada periode ini.</td></tr>@endforelse
        </table></div>
    </div>
</div>

<div class="card">
    <h2 style="margin-top:0">Lead Terbaru &amp; Atribusi</h2>
    <div class="table-responsive"><table>
        <tr><th>Waktu</th><th>Nama / Email</th><th>Sumber</th><th>UTM</th><th>Landing Page / Referrer</th><th>Status</th></tr>
        @forelse($recentLeads as $l)
        <tr>
            <td class="mut">{{ $l->created_at }}</td>
            <td>{{ $l->name }}<br><span class="mut">{{ $l->email }}</span></td>
            <td>{{ $l->source }}</td>
            <td style="font-size:11px">
                @if($l->utm_source || $l->utm_medium || $l->utm_campaign)
                    {{ $l->utm_source ?: '-' }} / {{ $l->utm_medium ?: '-' }}<br>
                    <span class="mut">{{ $l->utm_campaign ?: '-' }}</span>
                @else
                    <span class="mut">-</span>
                @endif
            </td>
            <td style="font-size:11px;word-break:break-all">{{ $l->landing_page ?: '-' }}<br><span class="mut">{{ $l->referrer ?: '-' }}</span></td>
            <td>{{ $l->status }}</td>
        </tr>
        @empty<tr><td colspan="6" class="mut">Belum ada lead.</td></tr>@endforelse
    </table></div>
</div>
@endsection
