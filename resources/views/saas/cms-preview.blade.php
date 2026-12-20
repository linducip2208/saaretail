<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Pratinjau: {{ $page->title }}</title>
<style>
*{box-sizing:border-box}body{margin:0;font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,sans-serif;color:#0f172a;line-height:1.65;background:#f4f6fb}
.bar{position:sticky;top:0;background:#0b1f4b;color:#fff;padding:12px 22px;display:flex;gap:12px;align-items:center;justify-content:space-between;flex-wrap:wrap;font-size:13px;z-index:10}.bar strong{font-size:14px}.badge{display:inline-flex;padding:4px 9px;border-radius:999px;background:#fef3c7;color:#92400e;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.05em}.bar a{color:#bfdbfe;text-decoration:none;font-weight:600}
.wrap{max-width:860px;margin:28px auto;padding:0 18px}.card{background:#fff;border:1px solid #e4ebf5;border-radius:18px;padding:34px}.card h1{margin:0 0 8px;font-size:34px;line-height:1.15;color:#0b1f4b}.meta{color:#64748b;font-size:12.5px;margin-bottom:22px}.prose{font-size:15px;color:#334155}.prose h2,.prose h3{color:#0b1f4b;line-height:1.25}.prose a{color:#1d4ed8}.prose img{max-width:100%;border-radius:12px}.prose table{width:100%;border-collapse:collapse}.prose th,.prose td{border:1px solid #e4ebf5;padding:8px;text-align:left}
@media(max-width:600px){.card{padding:22px}.card h1{font-size:27px}}
</style>
</head>
<body>
<div class="bar">
  <div><strong>{{ $page->title }}</strong> <span class="badge">{{ $page->status }}</span> <span style="color:#cbd5e1">· pratinjau internal, tidak diindeks</span></div>
  <a href="{{ route('saas.cms') }}">&larr; Kembali ke CMS</a>
</div>
<div class="wrap">
  <article class="card">
    <h1>{{ $page->title }}</h1>
    <div class="meta">
      <span>Alamat URL: <code>{{ $page->slug }}</code></span> · <span>Template: {{ $page->template }}</span>
      @if($page->meta_title) · <span>Meta: {{ $page->meta_title }}</span>@endif
      @if($page->published_at) · <span>Publish: {{ $page->published_at->format('d M Y H:i') }}</span>@endif
    </div>
    <div class="prose">{!! $page->content !!}</div>
  </article>
</div>
</body>
</html>
