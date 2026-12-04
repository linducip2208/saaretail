<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'SaaS') — POS Retail</title>
<style>
:root{--bg:#f4f6fb;--card:#fff;--ink:#1a2333;--mut:#67748a;--line:#e5e9f2;--pri:#2563eb;--ok:#16a34a;--warn:#d97706;--bad:#dc2626}
*{box-sizing:border-box}body{margin:0;font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;background:var(--bg);color:var(--ink)}
.wrap{max-width:1120px;margin:0 auto;padding:24px}
.top{display:flex;align-items:center;gap:16px;margin-bottom:20px}
.top a{color:var(--pri);text-decoration:none;font-size:14px}
.card{background:var(--card);border:1px solid var(--line);border-radius:12px;padding:20px;margin-bottom:16px}
.grid{display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(180px,1fr))}
.stat .n{font-size:28px;font-weight:700}.stat .l{color:var(--mut);font-size:13px}
table{width:100%;border-collapse:collapse;font-size:14px}th,td{text-align:left;padding:8px 10px;border-bottom:1px solid var(--line)}
.badge{display:inline-block;padding:2px 10px;border-radius:999px;font-size:12px;background:#e8edf7}
.badge.ok{background:#dcfce7;color:#166534}.badge.warn{background:#fef3c7;color:#92400e}.badge.bad{background:#fee2e2;color:#991b1b}
.btn{display:inline-block;background:var(--pri);color:#fff;border:0;border-radius:8px;padding:8px 14px;font-size:14px;cursor:pointer;text-decoration:none}
.btn.sec{background:#e8edf7;color:var(--ink)}.btn.danger{background:var(--bad)}
input,select,textarea{width:100%;padding:9px 11px;border:1px solid var(--line);border-radius:8px;font-size:14px;margin:4px 0 12px}
label{font-size:13px;color:var(--mut)}form.inline{display:inline}.alert{padding:10px 14px;border-radius:8px;margin-bottom:12px;font-size:14px}
.alert.ok{background:#dcfce7;color:#166534}.alert.err{background:#fee2e2;color:#991b1b}
.nav{display:flex;gap:14px;flex-wrap:wrap;margin-bottom:16px}.nav a{font-size:14px}
h1{font-size:22px;margin:0 0 4px}h2{font-size:17px;margin:0 0 10px}.mut{color:var(--mut);font-size:13px}
code{background:#eef2f7;padding:1px 6px;border-radius:6px;font-size:13px}
</style>
</head>
<body>
<div class="wrap">
<div class="top">
<strong>POS Retail · SaaS</strong>
@auth('saas')
<span class="mut">{{ auth('saas')->user()->email }}</span>
<a href="{{ route('saas.dashboard') }}">Dashboard</a>
@if(auth('saas')->user()->isSuperadmin())
<a href="{{ route('saas.tenants') }}">Tenant</a>
<a href="{{ route('saas.servers') }}">Server DB</a>
<a href="{{ route('saas.plans') }}">Plan</a>
<a href="{{ route('saas.billing') }}">Billing</a>
<a href="{{ route('saas.audit') }}">Audit</a>
@endif
<form class="inline" method="POST" action="{{ route('saas.logout') }}">@csrf<button class="btn sec" type="submit">Keluar</button></form>
@else
<a href="/saas/masuk">Masuk</a><a href="/daftar">Daftar</a>
@endauth
</div>
@if(session('success'))<div class="alert ok">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert err">{{ implode(' ', $errors->all()) }}</div>@endif
@yield('content')
</div>
</body>
</html>
