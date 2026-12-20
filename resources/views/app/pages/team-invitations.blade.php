@extends('app.layout')
@section('title','Undangan Tim')
@section('content')
@php
    $defaultOutlets = $outlets->pluck('id')->map(fn ($id) => (int) $id)->all();
    $defaultProducts = $products->pluck('slug')->values()->all();
@endphp
<div class="card">
    <h2>Undang anggota baru</h2>
    <p class="mut">Penerima mendapat tautan undangan 7 hari. Setelah diterima, akun operasional, hak akses role, cabang/outlet, dan aplikasi yang dipilih otomatis dibuat.</p>
    <div class="alert alert-info" style="padding:10px 12px;border-radius:8px;background:#eff6ff;border:1px solid #bfdbfe;color:#1e3a8a;margin-bottom:12px;font-size:13px">
        <strong>Untuk tiap toko, kirim undangan dari panel toko tersebut.</strong>
        Contoh: undang Karyawan A di Toko A dan pilih cabang Toko A; undang Karyawan B di Toko B dan pilih aplikasi B (mis. POS RestO). Anggota hanya akan melihat toko dan aplikasi yang diundang untuknya.
    </div>
    <form method="POST" action="{{ route('team.invitations.store') }}">
        @csrf
        <label>Email</label>
        <input type="email" name="email" required value="{{ old('email') }}" placeholder="nama@perusahaan.id">
        <label>Peran</label>
        <select name="role">
            @foreach($roles as $r)
                <option value="{{ $r->slug }}" @selected(old('role') === $r->slug)>{{ $r->name }}</option>
            @endforeach
        </select>

        <div style="margin:10px 0">
            <label>Cabang / Outlet yang boleh diakses <span class="mut">(kosongkan = semua outlet untuk non-owner)</span></label>
            @php
                $selectedOutlets = array_map('intval', (array) old('outlet_ids', $defaultOutlets));
            @endphp
            <div style="display:flex;flex-wrap:wrap;gap:10px 16px;margin-top:4px">
                @forelse($outlets as $o)
                    <label style="display:inline-flex;align-items:center;gap:6px;font-weight:normal;margin:0;color:var(--ink)">
                        <input type="checkbox" name="outlet_ids[]" value="{{ $o->id }}" style="width:auto;margin:0" @checked(in_array((int) $o->id, $selectedOutlets, true))>
                        {{ $o->code }} — {{ $o->name }}
                    </label>
                @empty
                    <span class="mut">Belum ada cabang/outlet aktif. Tambahkan cabang terlebih dahulu.</span>
                @endforelse
            </div>
        </div>

        <div style="margin:10px 0">
            <label>Aplikasi / Produk yang boleh diakses <span class="mut">(kosongkan = semua aplikasi aktif tenant)</span></label>
            @php
                $selectedProducts = array_map('strval', (array) old('product_scopes', $defaultProducts));
            @endphp
            <div style="display:flex;flex-wrap:wrap;gap:10px 16px;margin-top:4px">
                @forelse($products as $p)
                    <label style="display:inline-flex;align-items:center;gap:6px;font-weight:normal;margin:0;color:var(--ink)">
                        <input type="checkbox" name="product_scopes[]" value="{{ $p->slug }}" style="width:auto;margin:0" @checked(in_array((string) $p->slug, $selectedProducts, true))>
                        {{ $p->name }}
                    </label>
                @empty
                    <span class="mut">Belum ada aplikasi aktif/berlangganan untuk toko ini.</span>
                @endforelse
            </div>
            <p class="mut" style="margin:4px 0 0">Contoh: centang hanya <strong>POS RestO</strong> agar anggota tidak dapat membuka POS Retail atau aplikasi lain.</p>
        </div>

        <button class="btn" type="submit">Kirim undangan</button>
    </form>
</div>

<div class="card">
    <h2>Undangan terkirim</h2>
    <table>
        <tr>
            <th>Email</th><th>Peran</th><th>Cabang</th><th>Aplikasi</th><th>Kedaluwarsa</th><th>Status</th><th></th>
        </tr>
        @forelse($invites as $i)
            @php
                $inviteOutlets = collect((array) ($i->outlet_ids ?? []))
                    ->map(fn ($id) => $outlets->firstWhere('id', (int) $id)?->name ?? ('#'.$id))
                    ->filter()->implode(', ');
                $inviteProducts = collect((array) ($i->product_scopes ?? []))
                    ->map(fn ($slug) => $products->firstWhere('slug', $slug)?->name ?? $slug)
                    ->filter()->implode(', ');
            @endphp
            <tr>
                <td>{{ $i->email }}</td>
                <td>{{ $i->role }}</td>
                <td class="mut">{{ $inviteOutlets !== '' ? $inviteOutlets : 'Semua outlet' }}</td>
                <td class="mut">{{ $inviteProducts !== '' ? $inviteProducts : 'Semua aplikasi' }}</td>
                <td class="mut">{{ $i->expires_at }}</td>
                <td>{{ $i->accepted_at ? 'diterima' : ($i->expires_at->isPast() ? 'kedaluwarsa' : 'menunggu') }}</td>
                <td>
                    @if(!$i->accepted_at)
                        <form method="POST" action="{{ route('team.invitations.revoke', $i->getKey()) }}" class="inline">
                            @csrf
                            <button class="btn sec" type="submit" onclick="return confirm('Batalkan undangan?')">Batalkan</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="mut">Belum ada undangan.</td></tr>
        @endforelse
    </table>
    {{ $invites->links() }}
</div>
@endsection
