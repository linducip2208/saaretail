@extends('saas.layout')
@section('title', 'Produk: '.$product->name)
@section('content')
@php($canManage = auth('saas')->user()->hasPermission('products.manage'))
@php($canAudit = auth('saas')->user()->hasPermission('products.audit'))
<div class="top">
    <div style="flex:1">
        <h1 style="margin:0">{{ $product->name }}
            <span class="badge {{ in_array($product->status, ['published','active']) ? 'ok' : ($product->status === 'archived' ? 'bad' : 'warn') }}">{{ $product->status }}</span>
            @if($product->is_platform)<span class="badge">PLATFORM INDUK</span>@endif
            @if($product->is_related_repository)<span class="badge warn">REPOSITORY TERKAIT</span>@endif
        </h1>
        <p class="mut" style="margin:2px 0 0"><code>{{ $product->product_code ?? $product->slug }}</code> · slug <code>{{ $product->slug }}</code> · {{ $product->category ?? '-' }} · v{{ $product->version ?? '-' }}</p>
    </div>
    <a class="btn sec" href="{{ route('saas.products.list') }}">← Daftar Produk</a>
    @if($canManage)
    <form class="inline" method="POST" action="{{ route('saas.products.sync', $product->getKey()) }}">@csrf<button class="btn" type="submit"><i class="bi bi-github"></i> Sync Repository</button></form>
    @endif
    @if($canAudit)
    <form class="inline" method="POST" action="{{ route('saas.products.audit.run', $product->getKey()) }}">@csrf<button class="btn" type="submit"><i class="bi bi-clipboard2-check"></i> Jalankan Audit</button></form>
    @endif
</div>

<div class="grid">
    <div class="card stat"><div class="n">{{ $latestAudit?->overall_score !== null ? $latestAudit->overall_score.'/100' : 'N/A' }}</div><div class="l">Skor kesiapan terakhir <span class="badge {{ $latestAudit?->overall_status ?? 'not_audited' }}">{{ strtoupper($latestAudit?->overall_status ?? 'NOT AUDITED') }}</span></div></div>
    <div class="card stat"><div class="n">{{ $product->active_entitlements_count }}</div><div class="l">Tenant mengaktifkan produk</div></div>
    <div class="card stat"><div class="n">{{ $product->audits->count() }}</div><div class="l">Riwayat audit</div></div>
    <div class="card stat"><div class="n">{{ $product->versions->count() }}</div><div class="l">Versi terdaftar</div></div>
</div>

<div class="tabs">
    <button type="button" class="tab-btn active" data-tab="tab-overview">Ringkasan</button>
    <button type="button" class="tab-btn" data-tab="tab-repository">Repository</button>
    <button type="button" class="tab-btn" data-tab="tab-versions">Product Version</button>
    <button type="button" class="tab-btn" data-tab="tab-integration">Integration Status</button>
    <button type="button" class="tab-btn" data-tab="tab-audits">Audit History</button>
</div>

<div class="tab-pane active" id="tab-overview">
    <div class="grid-2">
        <div class="card">
            <h2>Informasi Produk</h2>
            <dl class="kv">
                <dt>Kode produk</dt><dd><code>{{ $product->product_code ?? '-' }}</code></dd>
                <dt>Deskripsi</dt><dd>{{ $product->description ?? '-' }}</dd>
                <dt>Repository</dt><dd>@if($product->repository_url)<a href="{{ $product->repository_url }}" target="_blank" rel="noopener">{{ $product->repository_url }}</a>@else - @endif</dd>
                <dt>Visibilitas / status repo</dt><dd><span class="badge {{ $product->repository_visibility === 'public' ? 'ok' : 'muted' }}">{{ $product->repository_visibility }}</span> <span class="badge {{ $product->repository_status === 'accessible' ? 'ok' : 'warn' }}">{{ $product->repository_status }}</span></dd>
                <dt>Framework</dt><dd>{{ $product->framework ?? '-' }}</dd>
                <dt>Tech stack</dt><dd>{{ $product->tech_stack ?? '-' }}</dd>
                <dt>Companion Flutter</dt><dd>@if($product->flutter_repo_url)<a href="{{ $product->flutter_repo_url }}" target="_blank" rel="noopener">{{ $product->flutter_repo_url }}</a>@else - @endif</dd>
                <dt>Status pengembangan</dt><dd><span class="badge {{ $product->development_status === 'stable' ? 'ok' : 'warn' }}">{{ $product->development_status }}</span></dd>
                <dt>Status produksi</dt><dd><span class="badge {{ in_array($product->production_status, ['ready','live']) ? 'ok' : 'muted' }}">{{ $product->production_status }}</span></dd>
                <dt>Integrasi SAAS CORE</dt><dd><span class="badge {{ $product->integration_status === 'integrated' ? 'ok' : ($product->integration_status === 'blocked' ? 'bad' : 'warn') }}">{{ $product->integration_status }}</span></dd>
                <dt>API base / app route</dt><dd><code>{{ $product->api_base_path ?? '-' }}</code> · <code>{{ $product->app_route ?? '-' }}</code></dd>
                <dt>Audit terakhir</dt><dd>{{ $product->last_audit_at?->format('Y-m-d H:i') ?? '-' }}</dd>
                <dt>Catatan audit</dt><dd>{{ $product->audit_notes ?? '-' }}</dd>
                <dt>Status relasi</dt><dd>
                    @if($product->is_related_repository)
                        <span class="badge warn">REPOSITORY TERKAIT</span>
                        @if($product->relatedTo) dari <a href="{{ route('saas.products.show', $product->relatedTo->getKey()) }}">{{ $product->relatedTo->name }}</a>@endif
                        <br><span class="mut">Tipe: {{ $product->relation_type ?? '-' }}</span>
                        <br>{{ $product->relation_notes ?? '-' }}
                    @elseif($product->relatedRepositories->isNotEmpty())
                        Repository terkait: @foreach($product->relatedRepositories as $rel)<a href="{{ route('saas.products.show', $rel->getKey()) }}">{{ $rel->name }}</a>@if(!$loop->last), @endif @endforeach
                    @else
                        -
                    @endif
                </dd>
            </dl>
        </div>
        <div class="card">
            <h2>Ringkasan Audit Terakhir</h2>
            @if($latestAudit)
            <p><strong>{{ $latestAudit->title }}</strong><br><span class="mut">{{ $latestAudit->audited_at?->format('Y-m-d H:i') }} · {{ $latestAudit->source }} · commit {{ $latestAudit->repository_commit_sha ? substr($latestAudit->repository_commit_sha, 0, 7) : '-' }}</span></p>
            <p>{{ $latestAudit->summary }}</p>
            <p><span class="badge {{ $latestAudit->overall_status }}">{{ strtoupper($latestAudit->overall_status) }}</span> {{ $latestAudit->overall_score !== null ? $latestAudit->overall_score.'/100' : 'tanpa skor' }}</p>
            <a class="btn sec sm" href="{{ route('saas.audits.show', $latestAudit->getKey()) }}">Lihat detail audit</a>
            @else
            <p class="mut">Produk ini belum memiliki audit. Gunakan tombol <strong>Jalankan Audit</strong> untuk audit repository berbasis bukti atau buat audit manual.</p>
            @endif
            @if($canAudit)
            <p style="margin-top:12px"><a class="btn sm" href="{{ route('saas.audits.create', ['product_id' => $product->getKey()]) }}">Buat audit manual</a></p>
            @endif
        </div>
    </div>
</div>

<div class="tab-pane" id="tab-repository">
    <div class="card">
        <h2>Repository Management</h2>
        <dl class="kv">
            <dt>URL repository</dt><dd>@if($product->repository_url)<a href="{{ $product->repository_url }}" target="_blank" rel="noopener">{{ $product->repository_url }}</a>@else - @endif</dd>
            <dt>Provider / visibilitas</dt><dd>{{ $product->repository_provider }} / {{ $product->repository_visibility }}</dd>
            <dt>Status akses</dt><dd><span class="badge {{ $product->repository_status === 'accessible' ? 'ok' : 'warn' }}">{{ $product->repository_status }}</span></dd>
            <dt>Default branch</dt><dd><code>{{ $product->repository_default_branch ?? '-' }}</code></dd>
            <dt>Commit terakhir</dt><dd>@if($product->repository_last_commit_sha)<code>{{ substr($product->repository_last_commit_sha, 0, 12) }}</code> — {{ $product->repository_last_commit_message }} <span class="mut">({{ $product->repository_last_commit_at?->format('Y-m-d H:i') }})</span>@else - @endif</dd>
            <dt>Release / tag terakhir</dt><dd>{{ $product->repository_latest_release ?? '-' }}</dd>
            <dt>Sinkron terakhir</dt><dd>{{ $product->repository_last_synced_at?->format('Y-m-d H:i') ?? 'belum pernah' }}</dd>
            <dt>Error terakhir</dt><dd class="mut">{{ $product->repository_last_error ?? '-' }}</dd>
        </dl>
        @if($canManage)
        <hr style="border:0;border-top:1px solid var(--line);margin:14px 0">
        <h2>Ubah Metadata Repository &amp; Produk</h2>
        <form method="POST" action="{{ route('saas.products.update', $product->getKey()) }}">@csrf @method('PATCH')
        <div class="grid">
            <div><label>Nama</label><input name="name" value="{{ $product->name }}" required></div>
            <div><label>Kode produk</label><input name="product_code" value="{{ $product->product_code }}"></div>
            <div><label>URL repository</label><input name="repository_url" value="{{ $product->repository_url }}"></div>
            <div><label>Visibilitas repo</label><select name="repository_visibility">@foreach(['public','private','unknown'] as $v)<option value="{{ $v }}" @selected($product->repository_visibility===$v)>{{ $v }}</option>@endforeach</select></div>
            <div><label>Framework</label><input name="framework" value="{{ $product->framework }}"></div>
            <div><label>Versi</label><input name="version" value="{{ $product->version }}"></div>
            <div><label>URL repo Flutter</label><input name="flutter_repo_url" value="{{ $product->flutter_repo_url }}"></div>
            <div><label>Status pengembangan</label><select name="development_status">@foreach(\App\Models\Saas\Product::DEVELOPMENT_STATUSES as $s)<option value="{{ $s }}" @selected($product->development_status===$s)>{{ $s }}</option>@endforeach</select></div>
            <div><label>Status produksi</label><select name="production_status">@foreach(\App\Models\Saas\Product::PRODUCTION_STATUSES as $s)<option value="{{ $s }}" @selected($product->production_status===$s)>{{ $s }}</option>@endforeach</select></div>
            <div><label>Integrasi SAAS CORE</label><select name="integration_status">@foreach(\App\Models\Saas\Product::INTEGRATION_STATUSES as $s)<option value="{{ $s }}" @selected($product->integration_status===$s)>{{ $s }}</option>@endforeach</select></div>
        </div>
        <label>Tech stack</label><input name="tech_stack" value="{{ $product->tech_stack }}">
        <label>Deskripsi</label><textarea name="description" rows="2">{{ $product->description }}</textarea>
        <button class="btn" type="submit">Simpan metadata</button>
        </form>
        @endif
    </div>
    <div class="card">
        <h2>Riwayat sinkronisasi repository</h2>
        <div class="table-responsive">
        <table><thead><tr><th>Waktu</th><th>Status</th><th>Branch</th><th>Commit</th><th>Pesan</th><th>Error</th></tr></thead><tbody>
        @forelse($product->repositorySyncs as $s)
        <tr><td class="mut">{{ $s->created_at?->format('Y-m-d H:i') }}</td><td><span class="badge {{ $s->status === 'accessible' ? 'ok' : 'warn' }}">{{ $s->status }}</span></td><td><code>{{ $s->default_branch ?? '-' }}</code></td><td><code>{{ $s->commit_sha ? substr($s->commit_sha, 0, 10) : '-' }}</code></td><td class="mut">{{ $s->commit_message ?? '-' }}</td><td class="mut">{{ $s->error ?? '-' }}</td></tr>
        @empty
        <tr><td colspan="6" class="mut">Belum ada riwayat sync.</td></tr>
        @endforelse
        </tbody></table>
        </div>
    </div>
</div>

<div class="tab-pane" id="tab-versions">
    <div class="card">
        <h2>Product Version</h2>
        <div class="table-responsive">
        <table><thead><tr><th>Versi</th><th>Channel</th><th>Status</th><th>Min Core</th><th>Max Core</th><th>Rilis</th><th>Catatan</th></tr></thead><tbody>
        @forelse($product->versions as $v)
        <tr><td><strong>{{ $v->version }}</strong></td><td>{{ $v->release_channel }}</td><td><span class="badge {{ $v->status === 'published' ? 'ok' : ($v->status === 'deprecated' ? 'warn' : 'muted') }}">{{ $v->status }}</span></td><td class="mut">{{ $v->min_core_version ?? '-' }}</td><td class="mut">{{ $v->max_core_version ?? '-' }}</td><td class="mut">{{ $v->released_at?->format('Y-m-d') ?? '-' }}</td><td class="mut">{{ $v->notes ?? '-' }}</td></tr>
        @empty
        <tr><td colspan="7" class="mut">Belum ada versi.</td></tr>
        @endforelse
        </tbody></table>
        </div>
    </div>
    @if($canManage)
    <div class="card">
        <h2>Tambah / perbarui versi</h2>
        <form method="POST" action="{{ route('saas.products.versions.store', $product->getKey()) }}">@csrf
        <div class="grid">
            <div><label>Versi</label><input name="version" required placeholder="1.1.0"></div>
            <div><label>Channel</label><select name="release_channel"><option value="stable">stable</option><option value="beta">beta</option><option value="alpha">alpha</option><option value="rc">rc</option></select></div>
            <div><label>Status</label><select name="status"><option value="draft">draft</option><option value="published">published</option><option value="deprecated">deprecated</option><option value="archived">archived</option></select></div>
            <div><label>Min core version</label><input name="min_core_version"></div>
            <div><label>Max core version</label><input name="max_core_version"></div>
            <div><label>Tanggal rilis</label><input type="date" name="released_at"></div>
        </div>
        <label>Catatan rilis</label><textarea name="notes" rows="2"></textarea>
        <button class="btn" type="submit">Simpan versi</button>
        </form>
    </div>
    @endif
</div>

<div class="tab-pane" id="tab-integration">
    <div class="card">
        <h2>Integration Status</h2>
        <dl class="kv">
            <dt>Status integrasi</dt><dd><span class="badge {{ $product->integration_status === 'integrated' ? 'ok' : ($product->integration_status === 'blocked' ? 'bad' : 'warn') }}">{{ $product->integration_status }}</span></dd>
            <dt>Catatan integrasi</dt><dd>{{ $product->integration_notes ?? '-' }}</dd>
            <dt>Kontrak API</dt><dd><code>{{ $product->api_base_path ?? '-' }}</code> · route <code>{{ $product->app_route ?? '-' }}</code></dd>
            <dt>Min/Max core version</dt><dd>{{ $product->min_core_version ?? '-' }} / {{ $product->max_core_version ?? '-' }}</dd>
            <dt>Tenant aktif</dt><dd>{{ $product->active_entitlements_count }} tenant</dd>
        </dl>
        @if($canManage)
        <hr style="border:0;border-top:1px solid var(--line);margin:14px 0">
        <form method="POST" action="{{ route('saas.products.integration', $product->getKey()) }}">@csrf
        <div class="grid">
            <div><label>Status integrasi</label><select name="integration_status">@foreach(\App\Models\Saas\Product::INTEGRATION_STATUSES as $s)<option value="{{ $s }}" @selected($product->integration_status===$s)>{{ $s }}</option>@endforeach</select></div>
            <div><label>Status pengembangan</label><select name="development_status">@foreach(\App\Models\Saas\Product::DEVELOPMENT_STATUSES as $s)<option value="{{ $s }}" @selected($product->development_status===$s)>{{ $s }}</option>@endforeach</select></div>
            <div><label>Status produksi</label><select name="production_status">@foreach(\App\Models\Saas\Product::PRODUCTION_STATUSES as $s)<option value="{{ $s }}" @selected($product->production_status===$s)>{{ $s }}</option>@endforeach</select></div>
        </div>
        <label>Catatan integrasi</label><textarea name="integration_notes" rows="3">{{ $product->integration_notes }}</textarea>
        <button class="btn" type="submit">Simpan status integrasi</button>
        </form>
        @endif
    </div>
</div>

<div class="tab-pane" id="tab-audits">
    <div class="card">
        <div class="top" style="margin-bottom:8px">
            <h2 style="flex:1;margin:0">Audit History</h2>
            @if($canAudit)<a class="btn sec sm" href="{{ route('saas.audits.create', ['product_id' => $product->getKey()]) }}">Buat audit manual</a>@endif
        </div>
        <div class="table-responsive">
        <table><thead><tr><th>Waktu</th><th>Judul</th><th>Skor</th><th>Status</th><th>Tipe / Sumber</th><th>Commit</th><th>Auditor</th><th></th></tr></thead><tbody>
        @forelse($product->audits as $a)
        <tr>
            <td class="mut">{{ $a->audited_at?->format('Y-m-d H:i') }}</td>
            <td>{{ $a->title }}</td>
            <td>{{ $a->overall_score !== null ? $a->overall_score.'/100' : 'N/A' }}</td>
            <td><span class="badge {{ $a->overall_status }}">{{ str_replace('_', ' ', strtoupper($a->overall_status)) }}</span></td>
            <td class="mut">{{ $a->audit_type }} / {{ $a->source }}</td>
            <td><code>{{ $a->repository_commit_sha ? substr($a->repository_commit_sha, 0, 7) : '-' }}</code></td>
            <td class="mut">{{ $a->auditor?->name ?? 'sistem' }}</td>
            <td><a href="{{ route('saas.audits.show', $a->getKey()) }}">Detail</a></td>
        </tr>
        @empty
        <tr><td colspan="8" class="mut">Belum ada riwayat audit untuk produk ini.</td></tr>
        @endforelse
        </tbody></table>
        </div>
    </div>
</div>
@endsection
