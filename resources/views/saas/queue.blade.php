@extends('saas.layout')
@section('title', 'Antrian & Job')
@section('content')
<div class="top">
    <div style="flex:1">
        <h1 style="margin:0">Antrian &amp; Failed Jobs</h1>
        <p class="mut" style="margin:2px 0 0">Monitor job antrian database. Connection: <code>{{ $connection }}</code> &middot; queue: <code>{{ $queueName }}</code> &middot; pending: <strong>{{ number_format($pending) }}</strong>.</p>
    </div>
</div>

@if(session('success'))<div class="alert ok">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert bad">{{ $errors->first() }}</div>@endif

<div class="card">
    <form method="GET" action="{{ route('saas.queue') }}" style="display:flex;gap:8px;margin-bottom:10px">
        <input name="q" value="{{ request('q') }}" placeholder="Cari UUID / pesan error..." style="max-width:320px">
        <button class="btn" type="submit">Cari</button>
    </form>
    <div class="table-responsive">
        <table>
            <thead><tr><th>UUID</th><th>Queue</th><th>Gagal pada</th><th>Error</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($failed as $job)
                <tr>
                    <td><code>{{ $job->uuid }}</code></td>
                    <td>{{ $job->queue }}</td>
                    <td class="mut">{{ $job->failed_at }}</td>
                    <td class="mut">{{ \Illuminate\Support\Str::limit($job->exception, 160) }}</td>
                    <td>
                        <form class="inline" method="POST" action="{{ route('saas.queue.retry', $job->uuid) }}">@csrf
                            <button class="btn sm" type="submit">Retry</button>
                        </form>
                        <form class="inline" method="POST" action="{{ route('saas.queue.forget', $job->uuid) }}">@csrf @method('DELETE')
                            <button class="btn danger sm" type="submit" onclick="return confirm('Hapus job gagal ini?')">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="mut">Tidak ada failed job.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if(method_exists($failed, 'links'))
        {{ $failed->links() }}
    @endif
</div>
@endsection
