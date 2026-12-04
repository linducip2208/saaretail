@extends('app.layout')
@section('title','Retur Supplier')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/purchase-orders">Purchasing</a></li>
            <li class="breadcrumb-item active" aria-current="page">Retur Supplier</li>
        </ol></nav>
        <h1 class="page-title">Retur Supplier</h1>
        <p class="page-subtitle">Pengembalian barang ke supplier · data asli.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary" href="/app/sales/supplier-returns/baru"><i class="bi bi-plus-lg"></i>Buat retur</a>
    </div>
</div>

<div class="row g-app mb-4">
    <div class="col-6 col-xl-4">
        <div class="card kpi-card grad-amber">
            <div class="kpi-top"><div class="min-w-0"><div class="kpi-label">Total nilai retur</div><div class="kpi-value">{{ tillora_rp($totalValue) }}</div></div><span class="icon-box tone-warning"><i class="bi bi-arrow-return-left"></i></span></div>
            <div class="kpi-foot"><span>100 terbaru</span></div>
        </div>
    </div>
    <div class="col-12 col-xl-8">
        <div class="card"><div class="card-body">
            <h6 class="card-title mb-3">Retur per status</h6>
            <ul class="legend-list">
                @forelse($statusSummary as $st => $count)
                <li><span class="legend-dot"></span><span class="legend-label">{{ ucfirst($st) }}</span><span class="legend-value">{{ number_format($count) }}</span></li>
                @empty
                <li class="text-muted">Belum ada retur supplier.</li>
                @endforelse
            </ul>
        </div></div>
    </div>
</div>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Nomor</th><th>Supplier</th><th>PO</th><th>Outlet</th><th class="table-num">Total</th><th>Status</th><th>Tanggal</th><th></th></tr></thead>
            <tbody>
                @forelse($returns as $rt)
                <tr>
                    <td><span class="table-id">{{ $rt->return_number }}</span></td>
                    <td>{{ $rt->supplier?->name ?? '—' }}</td>
                    <td>{{ $rt->purchaseOrder?->po_number ?? '—' }}</td>
                    <td>{{ $rt->outlet?->name ?? '—' }}</td>
                    <td class="table-num fw-semibold">{{ tillora_rp($rt->total_amount) }}</td>
                    <td><span class="status-badge">{{ ucfirst($rt->status) }}</span></td>
                    <td class="text-muted small">{{ $rt->created_at?->format('d M Y') }}</td>
                    <td class="text-end text-nowrap">
                        @if($rt->status === 'draft')
                        <form method="POST" action="{{ route('sales.supplier-returns.receive', $rt) }}" class="d-inline" onsubmit="return confirm('Tandai {{ $rt->return_number }} diterima? Stok berkurang.') ">
                            @csrf<button class="btn btn-ghost btn-sm text-success" type="submit" title="Terima"><i class="bi bi-box-arrow-in-down"></i></button>
                        </form>
                        <form method="POST" action="{{ route('sales.supplier-returns.destroy', $rt) }}" class="d-inline" onsubmit="return confirm('Hapus draft {{ $rt->return_number }}?')">
                            @csrf @method('DELETE')<button class="btn btn-ghost btn-sm text-danger" type="submit" title="Hapus"><i class="bi bi-trash"></i></button>
                        </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center text-muted py-4">Belum ada retur supplier. <a href="/app/sales/supplier-returns/baru">Buat retur pertama</a>.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
