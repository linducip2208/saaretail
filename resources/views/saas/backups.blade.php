@extends('saas.layout')
@section('title', 'Backup & Restore')
@section('content')
<h1>Backup &amp; Restore Tenant</h1>
<p class="mut">Backup terenkripsi streaming (AES-256-GCM, kunci dari APP_KEY). Restore membutuhkan konfirmasi slug tenant dan tidak dapat dibatalkan.</p>
<div class="card">
<table>
<tr><th>Tenant</th><th>Database</th><th>Backup</th><th>Terakhir</th><th>Aksi</th></tr>
@forelse($tenants as $t)
<tr>
<td>{{ $t->company_name }}<br><span class="mut"><code>{{ $t->slug }}</code></span></td>
<td class="mut"><code>{{ $t->database_name }}</code></td>
<td>{{ $t->backup_count }} file</td>
<td class="mut">@if($t->backup_latest){{ basename($t->backup_latest) }} ({{ number_format(filesize($t->backup_latest)) }} byte, {{ date('Y-m-d H:i', filemtime($t->backup_latest)) }})@else - @endif</td>
<td>
<form class="inline" method="POST" action="{{ route('saas.backups.run', $t->getKey()) }}">@csrf<button class="btn" type="submit">Backup sekarang</button></form>
<form method="POST" action="{{ route('saas.backups.restore', $t->getKey()) }}" style="margin-top:6px" onsubmit="return confirm('Restore backup terbaru untuk {{ $t->slug }}? Data saat ini akan ditimpa.')">@csrf
<input name="confirm_slug" placeholder="ketik {{ $t->slug }} untuk restore" required style="width:180px;display:inline-block;margin:0">
<button class="btn danger" type="submit">Restore terbaru</button></form>
</td>
</tr>
@empty<tr><td colspan="5" class="mut">Belum ada tenant.</td></tr>
@endforelse
</table>
</div>
@endsection
