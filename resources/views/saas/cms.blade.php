@extends('saas.layout')
@section('title', 'CMS & Leads')
@section('content')
<div class="top">
    <div style="flex:1">
        <h1 style="margin:0">CMS &amp; Marketing Center</h1>
        <p class="mut" style="margin:2px 0 0">Halaman, artikel/blog, kategori, banner, FAQ, testimonial, menu builder, media library, pengaturan, dan pipeline leads. Semua konten publik tersedia via API Core v1.</p>
    </div>
    <a class="btn sec" href="{{ route('saas.cms.seo-audit') }}">Audit SEO</a>
    <a class="btn sec" href="{{ route('saas.cms.landing') }}">Landing Page Builder</a>
    <a class="btn sec" href="{{ route('saas.cms.landing.analytics') }}">Analitik Landing</a>
    <a class="btn sec" href="{{ route('saas.cms.leads.export') }}">Export Leads CSV</a>
</div>

{{-- PAGES --}}
<div class="card"><h2>Halaman Publik</h2>
<form method="POST" action="{{ route('saas.cms.pages.store') }}">@csrf
<div class="grid">
<div><label>Judul<input name="title" required></label></div>
<div><label>Alamat URL (opsional)<input name="slug" placeholder="otomatis dari judul"></label></div>
<div><label>Template<select name="template"><option value="default">default</option><option value="landing">landing</option><option value="faq">faq</option><option value="contact">contact</option><option value="legal">legal</option></select></label></div>
<div><label>Status<select name="status"><option value="draft">draft</option><option value="published">published</option><option value="scheduled">scheduled</option></select></label></div>
<div><label>Tanggal publish (scheduled)<input type="datetime-local" name="published_at"></label></div>
<div><label>Cover image URL<input name="cover_image_url"></label></div>
<div><label>Author<input name="author_name"></label></div>
<div><label>Tags (pisahkan koma)<input name="tags"></label></div>
<div><label>Urutan<input type="number" name="sort_order" value="0" min="0"></label></div>
<div><label>Meta title<input name="meta_title"></label></div>
<div><label>Meta description<input name="meta_description"></label></div>
</div>
<label>Konten HTML (disanitasi otomatis)<textarea name="content" rows="3"></textarea></label>
<label style="display:inline"><input type="checkbox" name="show_in_menu" value="1"> tampilkan di menu</label>
<button class="btn" type="submit">Tambah halaman</button></form>
<table style="margin-top:12px"><tr><th>Judul</th><th>Alamat URL</th><th>Template</th><th>Status</th><th>Ubah</th></tr>
@forelse($pages as $p)
<tr><td colspan="5" style="padding:10px 0">
<form method="POST" action="{{ route('saas.cms.pages.update', $p->getKey()) }}">@csrf @method('PATCH')
<div class="grid">
<div><label>Judul<input name="title" value="{{ $p->title }}" required></label></div>
<div><label>Alamat URL<input value="{{ $p->slug }}" disabled></label></div>
<div><label>Template<select name="template">@foreach(['default','landing','faq','contact','legal'] as $tpl)<option value="{{ $tpl }}" @selected($p->template===$tpl)>{{ $tpl }}</option>@endforeach</select></label></div>
<div><label>Status<select name="status">@foreach(['draft','published','scheduled'] as $st)<option value="{{ $st }}" @selected($p->status===$st)>{{ $st }}</option>@endforeach</select></label></div>
<div><label>Cover image URL<input name="cover_image_url" value="{{ $p->cover_image_url }}"></label></div>
<div><label>Author<input name="author_name" value="{{ $p->author_name }}"></label></div>
<div><label>Tags<input name="tags" value="{{ implode(', ', $p->tags ?? []) }}"></label></div>
<div><label>Urutan<input type="number" name="sort_order" value="{{ $p->sort_order }}" min="0"></label></div>
<div><label>Meta title<input name="meta_title" value="{{ $p->meta_title }}"></label></div>
<div><label>Meta description<input name="meta_description" value="{{ $p->meta_description }}"></label></div>
</div>
<textarea name="content" rows="2">{{ $p->content }}</textarea>
<label style="display:inline"><input type="checkbox" name="show_in_menu" value="1" @checked($p->show_in_menu)> tampilkan di menu</label>
<button class="btn sec" type="submit">Simpan</button></form>
<div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;margin-top:6px">
    <a class="btn sec sm" href="{{ route('saas.cms.pages.preview', $p->getKey()) }}" target="_blank" rel="noopener">Pratinjau</a>
    <span class="mut">{{ $p->revisions_count }} revisi</span>
    @if($p->revisions->isNotEmpty())
    <details style="margin-left:4px"><summary class="mut" style="cursor:pointer">Riwayat revisi</summary>
        @foreach($p->revisions as $rev)
        <div style="display:flex;gap:8px;align-items:center;margin-top:6px;font-size:12px">
            <span class="mut">#{{ $rev->getKey() }} · {{ $rev->created_at?->format('d/m H:i') }} · {{ \Illuminate\Support\Str::limit($rev->title, 30) }}</span>
            <form class="inline" method="POST" action="{{ route('saas.cms.pages.revisions.restore', [$p->getKey(), $rev->getKey()]) }}">@csrf<button class="btn sec sm" type="submit">Pulihkan</button></form>
        </div>
        @endforeach
    </details>
    @endif
</div>
<form class="inline" method="POST" action="{{ route('saas.cms.pages.destroy', $p->getKey()) }}">@csrf @method('DELETE')<button class="btn danger" type="submit" onclick="return confirm('Hapus halaman?')">Hapus {{ $p->slug }}</button></form>
</td></tr>
@empty<tr><td colspan="5" class="mut">Belum ada halaman.</td></tr>@endforelse</table></div>

{{-- CATEGORIES & POSTS --}}
<div class="card"><h2>Kategori Artikel</h2>
<form method="POST" action="{{ route('saas.cms.categories.store') }}">@csrf
<div class="grid">
<div><label>Nama<input name="name" required></label></div>
<div><label>Kode (opsional)<input name="slug" placeholder="otomatis dari nama"></label></div>
<div><label>Urutan<input type="number" name="sort_order" value="0" min="0"></label></div>
<div><label>Deskripsi<input name="description"></label></div>
</div>
<button class="btn sec" type="submit">Tambah kategori</button></form>
<table style="margin-top:10px"><tr><th>Nama</th><th>Kode</th><th>Urutan</th><th>Status</th><th>Ubah</th></tr>
@forelse($categories as $c)
<tr><td colspan="5" style="padding:8px 0">
<form method="POST" action="{{ route('saas.cms.categories.update', $c->getKey()) }}">@csrf @method('PATCH')
<div class="grid">
<div><label>Nama<input name="name" value="{{ $c->name }}" required></label></div>
<div><label>Kode<input value="{{ $c->slug }}" disabled></label></div>
<div><label>Urutan<input type="number" name="sort_order" value="{{ $c->sort_order }}" min="0"></label></div>
<div><label>Deskripsi<input name="description" value="{{ $c->description }}"></label></div>
</div>
<label style="display:inline"><input type="checkbox" name="active" value="1" @checked($c->active)> aktif</label>
<button class="btn sec sm" type="submit">Simpan</button></form>
<form class="inline" method="POST" action="{{ route('saas.cms.categories.destroy', $c->getKey()) }}">@csrf @method('DELETE')<button class="btn danger sm" type="submit">Hapus</button></form>
</td></tr>
@empty<tr><td colspan="5" class="mut">Belum ada kategori.</td></tr>@endforelse</table></div>

<div class="card"><h2>Artikel / Blog</h2>
<form method="POST" action="{{ route('saas.cms.posts.store') }}">@csrf
<div class="grid">
<div><label>Judul<input name="title" required></label></div>
<div><label>Alamat URL (opsional)<input name="slug" placeholder="otomatis dari judul"></label></div>
<div><label>Kategori<select name="category_id"><option value="">-</option>@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></label></div>
<div><label>Status<select name="status"><option value="draft">draft</option><option value="published">published</option><option value="scheduled">scheduled</option></select></label></div>
<div><label>Tanggal publish (scheduled)<input type="datetime-local" name="published_at"></label></div>
<div><label>Cover image URL<input name="cover_image_url"></label></div>
<div><label>Author<input name="author_name"></label></div>
<div><label>Tags (pisahkan koma)<input name="tags"></label></div>
<div><label>Meta title<input name="meta_title"></label></div>
<div><label>Meta description<input name="meta_description"></label></div>
</div>
<label>Ringkasan / excerpt<textarea name="excerpt" rows="2"></textarea></label>
<label>Konten HTML (disanitasi otomatis)<textarea name="content" rows="3"></textarea></label>
<label style="display:inline"><input type="checkbox" name="featured" value="1"> featured</label>
<button class="btn" type="submit">Tambah artikel</button></form>
<table style="margin-top:12px"><tr><th>Judul</th><th>Kategori</th><th>Status</th><th>Views</th><th>Ubah</th></tr>
@forelse($posts as $post)
<tr><td colspan="5" style="padding:10px 0">
<form method="POST" action="{{ route('saas.cms.posts.update', $post->getKey()) }}">@csrf @method('PATCH')
<div class="grid">
<div><label>Judul<input name="title" value="{{ $post->title }}" required></label></div>
<div><label>Alamat URL<input value="{{ $post->slug }}" disabled></label></div>
<div><label>Kategori<select name="category_id"><option value="">-</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected($post->category_id===$c->id)>{{ $c->name }}</option>@endforeach</select></label></div>
<div><label>Status<select name="status">@foreach(['draft','published','scheduled'] as $st)<option value="{{ $st }}" @selected($post->status===$st)>{{ $st }}</option>@endforeach</select></label></div>
<div><label>Tanggal publish<input type="datetime-local" name="published_at" value="{{ $post->published_at?->format('Y-m-d\TH:i') }}"></label></div>
<div><label>Cover image URL<input name="cover_image_url" value="{{ $post->cover_image_url }}"></label></div>
<div><label>Author<input name="author_name" value="{{ $post->author_name }}"></label></div>
<div><label>Tags<input name="tags" value="{{ implode(', ', $post->tags ?? []) }}"></label></div>
<div><label>Meta title<input name="meta_title" value="{{ $post->meta_title }}"></label></div>
<div><label>Meta description<input name="meta_description" value="{{ $post->meta_description }}"></label></div>
</div>
<textarea name="excerpt" rows="1">{{ $post->excerpt }}</textarea>
<textarea name="content" rows="2">{{ $post->content }}</textarea>
<label style="display:inline"><input type="checkbox" name="featured" value="1" @checked($post->featured)> featured</label>
<button class="btn sec" type="submit">Simpan</button></form>
<form class="inline" method="POST" action="{{ route('saas.cms.posts.destroy', $post->getKey()) }}">@csrf @method('DELETE')<button class="btn danger" type="submit" onclick="return confirm('Hapus artikel?')">Hapus {{ $post->slug }}</button></form>
<span class="mut">{{ $post->views }} views &middot; {{ $post->revisions_count }} revisi</span>
@if($post->revisions->isNotEmpty())
<div style="margin-top:6px;font-size:11px">
@foreach($post->revisions as $rev)
<div style="display:flex;gap:6px;align-items:center;margin:3px 0">
    <span class="mut">#{{ $rev->getKey() }} &middot; {{ $rev->created_at?->format('d/m H:i') }} &middot; {{ $rev->status }}</span>
    <form class="inline" method="POST" action="{{ route('saas.cms.posts.revisions.restore', [$post->getKey(), $rev->getKey()]) }}">@csrf<button class="btn sec sm" type="submit">Pulihkan</button></form>
</div>
@endforeach
</div>
@endif
</td></tr>
@empty<tr><td colspan="5" class="mut">Belum ada artikel.</td></tr>@endforelse</table></div>

{{-- BANNERS --}}
<div class="card"><h2>Banner</h2>
<form method="POST" action="{{ route('saas.cms.banners.store') }}">@csrf
<div class="grid">
<div><label>Judul<input name="title" required></label></div>
<div><label>Subjudul<input name="subtitle"></label></div>
<div><label>URL gambar<input name="image_url"></label></div>
<div><label>URL link<input name="link_url"></label></div>
<div><label>Posisi<input type="number" name="position" value="0" min="0"></label></div>
</div>
<button class="btn" type="submit">Tambah banner</button></form>
<table style="margin-top:12px"><tr><th>Judul</th><th>Posisi</th><th>Status</th><th>Ubah</th></tr>
@forelse($banners as $b)
<tr><td colspan="4" style="padding:8px 0">
<form method="POST" action="{{ route('saas.cms.banners.update', $b->getKey()) }}">@csrf @method('PATCH')
<div class="grid">
<div><label>Judul<input name="title" value="{{ $b->title }}" required></label></div>
<div><label>Subjudul<input name="subtitle" value="{{ $b->subtitle }}"></label></div>
<div><label>Gambar<input name="image_url" value="{{ $b->image_url }}"></label></div>
<div><label>Link<input name="link_url" value="{{ $b->link_url }}"></label></div>
<div><label>Posisi<input type="number" name="position" value="{{ $b->position }}" min="0"></label></div>
</div>
<label style="display:inline"><input type="checkbox" name="active" value="1" @checked($b->active)> aktif</label>
<button class="btn sec sm" type="submit">Simpan</button></form>
<form class="inline" method="POST" action="{{ route('saas.cms.banners.destroy', $b->getKey()) }}">@csrf @method('DELETE')<button class="btn danger sm" type="submit">Hapus</button></form>
</td></tr>
@empty<tr><td colspan="4" class="mut">Belum ada banner.</td></tr>@endforelse</table></div>

{{-- FAQ & TESTIMONIALS --}}
<div class="grid-2">
<div class="card"><h2>FAQ</h2>
<form method="POST" action="{{ route('saas.cms.faqs.store') }}">@csrf
<div class="grid">
<div><label>Kategori<input name="category"></label></div>
<div><label>Urutan<input type="number" name="sort_order" value="0" min="0"></label></div>
</div>
<label>Pertanyaan<input name="question" required></label>
<label>Jawaban<textarea name="answer" rows="2" required></textarea></label>
<button class="btn sec" type="submit">Tambah FAQ</button></form>
@forelse($faqs as $faq)
<form method="POST" action="{{ route('saas.cms.faqs.update', $faq->getKey()) }}" style="border-top:1px solid var(--line);padding-top:8px;margin-top:8px">@csrf @method('PATCH')
<div class="grid"><div><label>Kategori<input name="category" value="{{ $faq->category }}"></label></div><div><label>Urutan<input type="number" name="sort_order" value="{{ $faq->sort_order }}" min="0"></label></div></div>
<input name="question" value="{{ $faq->question }}" required>
<textarea name="answer" rows="2" required>{{ $faq->answer }}</textarea>
<label style="display:inline"><input type="checkbox" name="active" value="1" @checked($faq->active)> aktif</label>
<button class="btn sec sm" type="submit">Simpan</button></form>
<form class="inline" method="POST" action="{{ route('saas.cms.faqs.destroy', $faq->getKey()) }}">@csrf @method('DELETE')<button class="btn danger sm" type="submit">Hapus</button></form>
@empty<p class="mut">Belum ada FAQ.</p>@endforelse</div>

<div class="card"><h2>Testimonial</h2>
<form method="POST" action="{{ route('saas.cms.testimonials.store') }}">@csrf
<div class="grid">
<div><label>Nama<input name="name" required></label></div>
<div><label>Role<input name="role"></label></div>
<div><label>Perusahaan<input name="company"></label></div>
<div><label>Rating (1-5)<input type="number" name="rating" value="5" min="1" max="5"></label></div>
<div><label>Avatar URL<input name="avatar_url"></label></div>
<div><label>Urutan<input type="number" name="sort_order" value="0" min="0"></label></div>
</div>
<label>Kutipan<textarea name="quote" rows="2" required></textarea></label>
<button class="btn sec" type="submit">Tambah testimonial</button></form>
@forelse($testimonials as $t)
<form method="POST" action="{{ route('saas.cms.testimonials.update', $t->getKey()) }}" style="border-top:1px solid var(--line);padding-top:8px;margin-top:8px">@csrf @method('PATCH')
<div class="grid">
<div><label>Nama<input name="name" value="{{ $t->name }}" required></label></div>
<div><label>Role<input name="role" value="{{ $t->role }}"></label></div>
<div><label>Perusahaan<input name="company" value="{{ $t->company }}"></label></div>
<div><label>Rating<input type="number" name="rating" value="{{ $t->rating }}" min="1" max="5"></label></div>
<div><label>Avatar URL<input name="avatar_url" value="{{ $t->avatar_url }}"></label></div>
<div><label>Urutan<input type="number" name="sort_order" value="{{ $t->sort_order }}" min="0"></label></div>
</div>
<textarea name="quote" rows="2" required>{{ $t->quote }}</textarea>
<label style="display:inline"><input type="checkbox" name="active" value="1" @checked($t->active)> aktif</label>
<button class="btn sec sm" type="submit">Simpan</button></form>
<form class="inline" method="POST" action="{{ route('saas.cms.testimonials.destroy', $t->getKey()) }}">@csrf @method('DELETE')<button class="btn danger sm" type="submit">Hapus</button></form>
@empty<p class="mut">Belum ada testimonial.</p>@endforelse</div>
</div>

{{-- MENUS --}}
<div class="card"><h2>Menu Builder</h2>
<form method="POST" action="{{ route('saas.cms.menus.store') }}">@csrf
<div class="grid">
<div><label>Key menu<input name="key" required placeholder="main"></label></div>
<div><label>Nama<input name="name" required placeholder="Menu Utama"></label></div>
</div>
<button class="btn sec" type="submit">Tambah menu</button></form>
@forelse($menus as $menu)
<div style="border-top:1px solid var(--line);padding:10px 0">
<div class="top" style="margin-bottom:6px">
    <div style="flex:1"><strong>{{ $menu->name }}</strong> <code>{{ $menu->key }}</code> <span class="badge {{ $menu->active ? 'ok' : 'muted' }}">{{ $menu->active ? 'aktif' : 'nonaktif' }}</span></div>
    <form method="POST" action="{{ route('saas.cms.menus.update', $menu->getKey()) }}">@csrf @method('PATCH')
    <input name="name" value="{{ $menu->name }}" style="width:auto;display:inline-block;margin:0">
    <label style="display:inline"><input type="checkbox" name="active" value="1" @checked($menu->active)> aktif</label>
    <button class="btn sec sm" type="submit">Simpan</button></form>
    <form class="inline" method="POST" action="{{ route('saas.cms.menus.destroy', $menu->getKey()) }}">@csrf @method('DELETE')<button class="btn danger sm" type="submit">Hapus</button></form>
</div>
<table><tr><th>Label</th><th>URL</th><th>Parent</th><th>Target</th><th>Urutan</th><th>Status</th><th></th></tr>
@forelse($menu->items as $item)
<tr><td>{{ $item->label }}</td><td><code>{{ $item->url }}</code></td><td class="mut">{{ $item->parent_id ?? '-' }}</td><td>{{ $item->target }}</td><td>{{ $item->sort_order }}</td><td>{{ $item->active ? 'aktif' : 'nonaktif' }}</td>
<td><form class="inline" method="POST" action="{{ route('saas.cms.menu-items.destroy', $item->getKey()) }}">@csrf @method('DELETE')<button class="btn danger sm" type="submit">Hapus</button></form></td></tr>
@empty<tr><td colspan="7" class="mut">Belum ada item menu.</td></tr>@endforelse</table>
<form method="POST" action="{{ route('saas.cms.menu-items.store') }}">@csrf
<input type="hidden" name="menu_id" value="{{ $menu->id }}">
<div class="grid">
<div><label>Label<input name="label" required></label></div>
<div><label>URL (/path atau https://)<input name="url" required></label></div>
<div><label>Parent (opsional)<select name="parent_id"><option value="">-</option>@foreach($menu->items as $it)<option value="{{ $it->id }}">{{ $it->label }}</option>@endforeach</select></label></div>
<div><label>Target<select name="target"><option value="_self">_self</option><option value="_blank">_blank</option></select></label></div>
<div><label>Urutan<input type="number" name="sort_order" value="0" min="0"></label></div>
</div>
<button class="btn sec sm" type="submit">Tambah item</button></form>
</div>
@empty<p class="mut">Belum ada menu.</p>@endforelse</div>

{{-- MEDIA & SETTINGS --}}
<div class="grid-2">
<div class="card"><h2>Media Library</h2>
<form method="POST" action="{{ route('saas.cms.media.store') }}" enctype="multipart/form-data">@csrf
<div class="grid">
<div><label>Upload file (jpg/png/webp/pdf, maks 5MB)<input type="file" name="file"></label></div>
<div><label>atau URL asset<input name="url" placeholder="https://... atau /path"></label></div>
<div><label>Alt text<input name="alt"></label></div>
</div>
<button class="btn sec" type="submit">Tambah media</button></form>
<table style="margin-top:10px"><tr><th>File</th><th>URL</th><th>MIME</th><th>Ukuran</th><th></th></tr>
@forelse($media as $m)
<tr><td>{{ $m->filename }}</td><td><code>{{ \Illuminate\Support\Str::limit($m->url, 40) }}</code></td><td class="mut">{{ $m->mime }}</td><td class="mut">{{ number_format($m->size) }} B</td>
<td><form class="inline" method="POST" action="{{ route('saas.cms.media.destroy', $m->getKey()) }}">@csrf @method('DELETE')<button class="btn danger sm" type="submit">Hapus</button></form></td></tr>
@empty<tr><td colspan="5" class="mut">Belum ada media.</td></tr>@endforelse</table></div>

<div class="card"><h2>Pengaturan CMS</h2>
<form method="POST" action="{{ route('saas.cms.settings.update') }}">@csrf
@foreach(['site_name' => 'Nama situs', 'tagline' => 'Tagline', 'default_meta_title' => 'Default meta title', 'default_meta_description' => 'Default meta description', 'contact_email' => 'Email kontak', 'whatsapp' => 'WhatsApp', 'social_links' => 'Social links (JSON/teks)', 'maintenance_banner' => 'Banner maintenance', 'saas_landing_enabled' => 'Aktifkan landing SAAS CORE (1/0)', 'landing_badge' => 'Landing badge', 'landing_title' => 'Landing headline', 'landing_subtitle' => 'Landing deskripsi', 'landing_cta_primary' => 'Landing CTA utama', 'landing_cta_secondary' => 'Landing CTA sekunder', 'landing_meta_title' => 'Landing meta title', 'landing_meta_description' => 'Landing meta description', 'pricing_title' => 'Judul bagian harga', 'pricing_subtitle' => 'Deskripsi bagian harga', 'enterprise_title' => 'Nama paket Enterprise', 'enterprise_tag' => 'Label paket Enterprise', 'enterprise_description' => 'Deskripsi paket Enterprise', 'enterprise_features' => 'Fitur Enterprise (pisahkan dengan |)'] as $key => $label)
<div><label>{{ $label }}<input name="settings[{{ $key }}]" value="{{ $settings[$key] ?? '' }}"></label></div>
@endforeach
<button class="btn sec" type="submit">Simpan pengaturan</button></form></div>
</div>

{{-- REDIRECT MANAGER --}}
<div class="card"><h2>Redirect Manager</h2>
<p class="mut" style="margin-top:0;font-size:12px">Atur redirect URL lama/ kampanye ke halaman tujuan (301 permanen / 302 sementara / 307 / 308). Query string asli dipertahankan; area admin, auth, API, dan aset sistem tidak dapat di-redirect. Hitung hit tercatat.</p>
<form method="POST" action="{{ route('saas.cms.redirects.store') }}">@csrf
<div class="grid">
    <div><label>Path sumber<input name="source_path" placeholder="/promo-lama" required maxlength="255"></label></div>
    <div><label>Target URL<input name="target_url" placeholder="/harga/pos-retail atau https://..." required maxlength="500"></label></div>
    <div><label>Status code<select name="status_code"><option value="301">301 Permanen</option><option value="302">302 Sementara</option><option value="307">307 Temporary</option><option value="308">308 Permanent</option></select></label></div>
    <div><label>Status<input type="hidden" name="active" value="0"></label><label style="display:inline-flex;align-items:center;gap:6px;font-weight:700"><input type="checkbox" name="active" value="1" style="width:auto" checked> Aktif</label></div>
</div>
<button class="btn" type="submit">Tambah Redirect</button></form>
@if($redirects->isNotEmpty())
<div class="table-responsive">
<table style="margin-top:12px"><tr><th>Path</th><th>Target</th><th>Edit</th><th>Hits</th><th></th></tr>
@foreach($redirects as $r)
<tr>
    <td><code>{{ $r->source_path }}</code></td>
    <td colspan="4">
        <form method="POST" action="{{ route('saas.cms.redirects.update', $r->getKey()) }}">@csrf @method('PATCH')
        <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(140px,1fr))">
            <input name="source_path" aria-label="Path sumber" value="{{ $r->source_path }}" required maxlength="255">
            <input name="target_url" aria-label="URL tujuan" value="{{ $r->target_url }}" required maxlength="500">
            <select name="status_code" aria-label="Status code">@foreach([301,302,307,308] as $code)<option value="{{ $code }}" @selected($r->status_code === $code)>{{ $code }}</option>@endforeach</select>
            <span><input type="hidden" name="active" value="0"><label style="display:inline-flex;align-items:center;gap:5px"><input type="checkbox" name="active" value="1" style="width:auto" @checked($r->active)> aktif</label></span>
            <button class="btn sec sm" type="submit">Simpan</button>
        </div>
        </form>
        <form class="inline" method="POST" action="{{ route('saas.cms.redirects.destroy', $r->getKey()) }}">@csrf @method('DELETE')<button class="btn danger sm" type="submit" onclick="return confirm('Hapus redirect {{ $r->source_path }}?')">Hapus</button></form>
        <span class="mut" style="font-size:11px">{{ number_format((int) $r->hits) }} hits</span>
    </td>
</tr>
@endforeach
</table>
</div>
@endif
</div>

{{-- LEADS --}}
<div class="card"><h2>Leads / Demo Request</h2>
<form method="GET" action="{{ route('saas.cms') }}">
<div class="filters">
    <div><label>Cari<input name="lead_q" value="{{ $leadFilters['lead_q'] ?? '' }}" placeholder="nama / email / perusahaan"></label></div>
    <div><label>Status<select name="lead_status"><option value="">Semua</option>@foreach(['new','contacted','qualified','won','lost'] as $s)<option value="{{ $s }}" @selected(($leadFilters['lead_status'] ?? '')===$s)>{{ $s }}</option>@endforeach</select></label></div>
    <div><button class="btn sec" type="submit">Filter</button></div>
</div>
</form>
<div class="table-responsive">
<table><tr><th>Waktu</th><th>Nama</th><th>Email</th><th>Perusahaan</th><th>Sumber / UTM</th><th>Pesan</th><th>Status / Catatan</th></tr>
@forelse($leads as $l)
<tr>
    <td class="mut">{{ $l->created_at }}</td>
    <td>{{ $l->name }}<br><span class="mut">{{ $l->phone }}</span></td>
    <td>{{ $l->email }}</td>
    <td class="mut">{{ $l->company }}</td>
    <td class="mut" style="font-size:11px">{{ $l->source }}
        @if($l->utm_source || $l->utm_medium || $l->utm_campaign)<br>{{ $l->utm_source ?: '-' }} / {{ $l->utm_medium ?: '-' }}<br>{{ $l->utm_campaign ?: '-' }}@endif
        @if($l->landing_page)<br><span title="{{ $l->referrer }}">{{ $l->landing_page }}</span>@endif
    </td>
    <td class="mut">{{ \Illuminate\Support\Str::limit($l->message, 80) }}</td>
    <td>
        <form method="POST" action="{{ route('saas.cms.leads.update', $l->getKey()) }}">@csrf @method('PATCH')
        <select name="status" aria-label="Status lead" style="margin:0 0 4px">@foreach(['new','contacted','qualified','won','lost'] as $s)<option value="{{ $s }}" @selected($l->status===$s)>{{ $s }}</option>@endforeach</select>
        <input name="notes" aria-label="Catatan lead" value="{{ $l->notes }}" placeholder="catatan" style="margin:0 0 4px">
        <button class="btn sec sm" type="submit">Simpan</button></form>
        @if($l->contacted_at)<span class="mut">dihubungi {{ $l->contacted_at }}</span>@endif
    </td>
</tr>
@empty<tr><td colspan="7" class="mut">Belum ada lead.</td></tr>@endforelse</table>
</div>
{{ $leads->links() }}</div>
@endsection
