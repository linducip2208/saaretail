@extends('app.layout')
@section('title','Verifikasi Bukti Pembayaran')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Verifikasi Bukti Pembayaran</h1>
        <p class="page-subtitle">Bukti transfer yang diunggah pelanggan dari portal. Verifikasi akan mencatat pembayaran dan memperbarui status order.</p>
    </div>
</div>
@if($errors->any())<div class="alert-strip is-danger mb-4">{{ $errors->first() }}</div>@endif
<div class="card table-card">
    <div class="card-header"><div><h2 class="card-title">Daftar Bukti</h2><p class="card-subtitle">Menunggu verifikasi tampil paling atas.</p></div></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>#</th><th>Order</th><th>Pelanggan</th><th>Outlet</th><th>Metode</th><th class="table-num">Nominal</th><th>File</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($proofs as $proof)
            <tr>
                <td>{{ $proof->id }}</td>
                <td><strong>{{ $proof->order?->order_number }}</strong><br><span class="mut">Sisa Rp{{ number_format((float)($proof->order?->remaining_amount ?? 0),0,',','.') }}</span></td>
                <td>{{ $proof->order?->customer?->name ?? '-' }}<br><span class="mut">{{ $proof->order?->customer?->phone ?? '' }}</span></td>
                <td>{{ $proof->order?->outlet?->name ?? '-' }}</td>
                <td>{{ $proof->paymentMethod?->name ?? '-' }}</td>
                <td class="table-num">Rp{{ number_format((float) $proof->amount,0,',','.') }}</td>
                <td><a href="{{ asset('storage/'.$proof->file_path) }}" target="_blank" rel="noopener" class="btn btn-ghost btn-sm">Lihat</a></td>
                <td><span class="badge {{ $proof->status === 'verified' ? 'bg-green-lt' : ($proof->status === 'rejected' ? 'bg-red-lt' : 'bg-yellow-lt') }}">{{ $proof->status }}</span></td>
                <td style="min-width:230px">
                    @if($proof->status === 'pending')
                    <form method="POST" action="{{ route('payment-proofs.verify', $proof->id) }}" class="d-inline">@csrf
                        <input type="hidden" name="review_notes" value="">
                        <button class="btn btn-primary btn-sm" type="submit">Verifikasi</button>
                    </form>
                    <form method="POST" action="{{ route('payment-proofs.reject', $proof->id) }}" class="d-inline" data-confirm="Tolak bukti pembayaran ini?">@csrf
                        <input type="hidden" name="review_notes" value="Bukti tidak valid">
                        <button class="btn btn-ghost btn-sm text-danger" type="submit">Tolak</button>
                    </form>
                    @else
                    <span class="mut">{{ $proof->verified_at?->format('d M Y H:i') ?? '-' }}</span>
                    @endif
                </td>
            </tr>
            @empty
            <tr><td colspan="9" class="text-center text-muted py-4">Belum ada bukti pembayaran.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
