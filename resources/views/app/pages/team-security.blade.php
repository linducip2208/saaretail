@extends('app.layout')
@section('title','Riwayat Login Saya')

@section('content')
@php
    $eventLabels = [
        'login' => 'Login berhasil',
        'login_failed' => 'Login gagal',
        'login_mfa' => 'Login MFA',
        'logout' => 'Logout',
        'enter_tenant' => 'Masuk toko',
    ];
@endphp
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item">Admin</li>
            <li class="breadcrumb-item active" aria-current="page">Riwayat login</li>
        </ol></nav>
        <h1 class="page-title">Riwayat login saya</h1>
        <p class="page-subtitle">50 aktivitas login terakhir untuk {{ $user->email }}. Hubungi owner bila ada aktivitas yang tidak Anda kenali.</p>
    </div>
    <div class="page-actions">
        <a href="/app/team/users" class="btn btn-light"><i class="bi bi-people"></i>Users &amp; tim</a>
    </div>
</div>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Peristiwa</th>
                    <th>Perangkat</th>
                    <th>IP</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($histories as $h)
                <tr>
                    <td class="text-muted">{{ $h->created_at?->format('d M Y H:i:s') ?? '-' }}</td>
                    <td><span class="badge bg-secondary">{{ $eventLabels[$h->event] ?? $h->event }}</span></td>
                    <td>{{ $h->device ?: ($h->user_agent ? \Illuminate\Support\Str::limit($h->user_agent, 60) : '-') }}</td>
                    <td class="text-muted">{{ $h->ip ?: '-' }}</td>
                    <td>{!! $h->success ? '<span class="badge bg-success">Berhasil</span>' : '<span class="badge bg-danger">Gagal</span>' !!}</td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada riwayat login untuk akun ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
