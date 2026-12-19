<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'SaaS') — SAAS CORE</title>
@php
    $assetVer = static fn (string $rel): string => (string) (@filemtime(public_path($rel)) ?: '1');
@endphp
<link rel="stylesheet" href="{{ asset('vendor/tabler/css/tabler.min.css') }}?v={{ $assetVer('vendor/tabler/css/tabler.min.css') }}">
<link rel="stylesheet" href="{{ asset('app-assets/vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}?v={{ $assetVer('app-assets/vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
<style>
:root{--bg:#f4f6fb;--card:#fff;--ink:#1a2333;--mut:#67748a;--line:#e5e9f2;--pri:#2563eb;--ok:#16a34a;--warn:#d97706;--bad:#dc2626;--side:#0f172a;--side2:#1e293b;--sidemut:#94a3b8}
*{box-sizing:border-box}
body{margin:0;font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;background:var(--bg);color:var(--ink)}
a{color:var(--pri)}
.app-shell{display:flex;min-height:100vh}
.sidebar{width:252px;background:var(--side);color:#cbd5e1;position:fixed;inset:0 auto 0 0;z-index:1040;display:flex;flex-direction:column;overflow-y:auto;transition:transform .2s ease}
.sidebar-brand{display:flex;align-items:center;gap:10px;padding:18px 18px 14px;color:#fff;text-decoration:none;border-bottom:1px solid #1e293b}
.sidebar-brand .logo{width:34px;height:34px;border-radius:10px;background:linear-gradient(135deg,#3b82f6,#1d4ed8);display:inline-flex;align-items:center;justify-content:center;color:#fff;font-size:17px}
.sidebar-brand strong{font-size:15px;letter-spacing:.3px;display:block}
.sidebar-brand small{color:var(--sidemut);font-size:11px}
.side-group{padding:12px 12px 2px;font-size:10px;text-transform:uppercase;letter-spacing:.09em;color:#64748b;font-weight:700}
.side-link{display:flex;align-items:center;gap:10px;padding:9px 14px;margin:1px 8px;border-radius:9px;color:#cbd5e1;text-decoration:none;font-size:13.5px}
.side-link i{font-size:15px;width:18px;text-align:center}
.side-link:hover{background:#1e293b;color:#fff}
.side-link.active{background:#1d4ed8;color:#fff}
.sidebar-footer{padding:14px 16px;border-top:1px solid #1e293b;margin-top:auto;font-size:11.5px;color:#64748b}
.main{flex:1;margin-left:252px;min-width:0;display:flex;flex-direction:column}
.topbar{position:sticky;top:0;z-index:1020;background:rgba(255,255,255,.94);backdrop-filter:blur(6px);border-bottom:1px solid var(--line);padding:10px 22px;display:flex;align-items:center;gap:12px;min-height:58px}
.topbar h1{font-size:17px;margin:0;flex:1;min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.menu-toggle{display:none;border:1px solid var(--line);background:#fff;border-radius:8px;padding:6px 10px;font-size:18px;line-height:1;color:var(--ink)}
.topbar-user{display:flex;align-items:center;gap:10px;font-size:13px;color:var(--mut);white-space:nowrap}
.topbar-user strong{color:var(--ink);font-weight:600}
.content{padding:22px;max-width:1500px;width:100%}
.sidebar-backdrop{display:none;position:fixed;inset:0;background:rgba(15,23,42,.45);z-index:1030}
.sidebar-backdrop.show{display:block}
.auth-shell{min-height:100vh;display:flex;flex-direction:column;align-items:center;padding:28px 16px}
.auth-brand{font-weight:800;font-size:20px;color:var(--side);margin-bottom:18px;letter-spacing:.3px}
.auth-card{width:100%;max-width:520px}
.wrap{width:100%;max-width:1500px;margin:0 auto}
.card{background:var(--card);border:1px solid var(--line);border-radius:12px;padding:18px;margin-bottom:16px;overflow-x:auto}
.grid{display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(180px,1fr))}
.grid-2{display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(320px,1fr))}
.stat .n{font-size:26px;font-weight:700;line-height:1.15}
.stat .l{color:var(--mut);font-size:12.5px;margin-top:4px}
table{width:100%;border-collapse:collapse;font-size:13.5px}
th,td{text-align:left;padding:8px 10px;border-bottom:1px solid var(--line);vertical-align:top}
th{font-size:12px;text-transform:uppercase;letter-spacing:.03em;color:var(--mut);font-weight:600}
.table-responsive{overflow-x:auto}
.badge{display:inline-block;padding:2px 9px;border-radius:999px;font-size:11.5px;font-weight:600;background:#e8edf7;color:#334155;white-space:nowrap}
.badge.ok,.badge.pass{background:#dcfce7;color:#166534}
.badge.warn,.badge.warning{background:#fef3c7;color:#92400e}
.badge.bad,.badge.fail{background:#fee2e2;color:#991b1b}
.badge.muted,.badge.not_audited{background:#e5e7eb;color:#4b5563}
.btn{display:inline-flex;align-items:center;gap:6px;background:var(--pri);color:#fff;border:0;border-radius:8px;padding:8px 13px;font-size:13.5px;cursor:pointer;text-decoration:none;font-weight:500}
.btn:hover{filter:brightness(.96)}
.btn.sec{background:#e8edf7;color:var(--ink)}
.btn.danger{background:var(--bad)}
.btn.sm{padding:5px 10px;font-size:12px}
input,select,textarea{width:100%;padding:8px 10px;border:1px solid var(--line);border-radius:8px;font-size:13.5px;margin:4px 0 10px;background:#fff;color:var(--ink)}
input[type=checkbox],input[type=radio]{width:auto;margin:0 4px 0 0}
label{font-size:12.5px;color:var(--mut);font-weight:500}
form.inline{display:inline}
.alert{padding:10px 14px;border-radius:8px;margin-bottom:12px;font-size:13.5px}
.alert.ok{background:#dcfce7;color:#166534}.alert.err{background:#fee2e2;color:#991b1b}
.top{display:flex;align-items:center;gap:12px;margin-bottom:14px;flex-wrap:wrap}
.top a{color:var(--pri);text-decoration:none;font-size:13px}
.nav{display:flex;gap:12px;flex-wrap:wrap;margin-bottom:14px}
h1{font-size:21px;margin:0 0 4px}h2{font-size:16px;margin:0 0 10px}
.mut{color:var(--mut);font-size:12.5px}
code{background:#eef2f7;padding:1px 6px;border-radius:6px;font-size:12.5px;word-break:break-word}
.filters{display:grid;gap:8px;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));align-items:end}
.filters label{margin-bottom:2px;display:block}
.filters input,.filters select{margin:0}
.tabs{display:flex;gap:6px;flex-wrap:wrap;border-bottom:1px solid var(--line);margin-bottom:14px}
.tab-btn{background:transparent;border:0;border-bottom:2px solid transparent;padding:8px 12px;font-size:13.5px;color:var(--mut);cursor:pointer;font-weight:600}
.tab-btn.active{color:var(--pri);border-bottom-color:var(--pri)}
.tab-pane{display:none}.tab-pane.active{display:block}
.chart-row{display:grid;grid-template-columns:160px 1fr 54px;gap:10px;align-items:center;margin:7px 0;font-size:12.5px}
.chart-track{height:10px;border-radius:999px;background:#e8edf7;overflow:hidden}
.chart-fill{height:100%;border-radius:999px;background:var(--pri)}
.chart-fill.pass{background:var(--ok)}.chart-fill.warning{background:var(--warn)}.chart-fill.fail{background:var(--bad)}.chart-fill.not_audited{background:#94a3b8}
.kv{display:grid;grid-template-columns:170px 1fr;gap:6px 12px;font-size:13.5px}
.kv dt{color:var(--mut)}.kv dd{margin:0}
@media (max-width:991px){
  .sidebar{display:none}
  .sidebar.open{display:flex}
  .main{margin-left:0}
  .menu-toggle{display:inline-flex}
  .content{padding:14px}
  .topbar{padding:9px 14px}
  .topbar-user span.email{display:none}
  .kv{grid-template-columns:1fr}
}
@media (max-width:575px){
  .grid{grid-template-columns:repeat(auto-fit,minmax(140px,1fr))}
  .stat .n{font-size:22px}
  .chart-row{grid-template-columns:110px 1fr 44px}
}
</style>
@stack('styles')
</head>
<body>
@php($saasUser = auth('saas')->user())
@if($saasUser)
<div class="app-shell">
    <aside class="sidebar" id="saasSidebar" aria-label="Navigasi SAAS CORE">
        <a class="sidebar-brand" href="{{ route('saas.dashboard') }}">
            <span class="logo"><i class="bi bi-hexagon-fill"></i></span>
            <span><strong>SAAS CORE</strong><small>Platform Management</small></span>
        </a>
        <div class="side-group">Overview</div>
        <a class="side-link {{ request()->routeIs('saas.dashboard') ? 'active' : '' }}" href="{{ route('saas.dashboard') }}"><i class="bi bi-grid-1x2"></i><span>Dashboard</span></a>
        @if($saasUser->hasPermission('products.view'))
        <div class="side-group">Product &amp; Audit</div>
        <a class="side-link {{ request()->routeIs('saas.products') ? 'active' : '' }}" href="{{ route('saas.products') }}"><i class="bi bi-boxes"></i><span>Dashboard Produk</span></a>
        <a class="side-link {{ request()->routeIs('saas.products.list') || request()->routeIs('saas.products.show') ? 'active' : '' }}" href="{{ route('saas.products.list') }}"><i class="bi bi-list-ul"></i><span>Daftar Produk</span></a>
        <a class="side-link {{ request()->routeIs('saas.audits*') ? 'active' : '' }}" href="{{ route('saas.audits') }}"><i class="bi bi-clipboard2-check"></i><span>Audit Aplikasi</span></a>
        <a class="side-link {{ request()->routeIs('saas.product-blueprints*') ? 'active' : '' }}" href="{{ route('saas.product-blueprints') }}"><i class="bi bi-diagram-2"></i><span>Product Blueprints</span></a>
        @endif
        @if($saasUser->hasPermission('tenants.manage'))
        <div class="side-group">Platform</div>
        <a class="side-link {{ request()->routeIs('saas.tenants*') ? 'active' : '' }}" href="{{ route('saas.tenants') }}"><i class="bi bi-buildings"></i><span>Tenant / Company</span></a>
        <a class="side-link {{ request()->routeIs('saas.product-tenants*') ? 'active' : '' }}" href="{{ route('saas.product-tenants') }}"><i class="bi bi-diagram-3"></i><span>Product Tenant</span></a>
        @endif
        @if($saasUser->hasPermission('products.manage'))
        <a class="side-link {{ request()->routeIs('saas.licenses*') ? 'active' : '' }}" href="{{ route('saas.licenses') }}"><i class="bi bi-patch-check"></i><span>Lisensi</span></a>
        @endif
        @if($saasUser->hasPermission('plans.view'))
        <a class="side-link {{ request()->routeIs('saas.plans') ? 'active' : '' }}" href="{{ route('saas.plans') }}"><i class="bi bi-layers"></i><span>Plan &amp; Add-on</span></a>
        <a class="side-link {{ request()->routeIs('saas.product-plans*') ? 'active' : '' }}" href="{{ route('saas.product-plans') }}"><i class="bi bi-collection"></i><span>Plan Aplikasi &amp; Cabang</span></a>
        @endif
        @if($saasUser->hasPermission('billing.view'))
        <a class="side-link {{ request()->routeIs('saas.billing*') ? 'active' : '' }}" href="{{ route('saas.billing') }}"><i class="bi bi-receipt"></i><span>Billing</span></a>
        @endif
        @if($saasUser->hasPermission('billing.manage'))
        <a class="side-link {{ request()->routeIs('saas.gateways*') ? 'active' : '' }}" href="{{ route('saas.gateways') }}"><i class="bi bi-credit-card-2-front"></i><span>Payment Gateway</span></a>
        @endif
        @if($saasUser->hasPermission('servers.manage'))
        <a class="side-link {{ request()->routeIs('saas.servers*') ? 'active' : '' }}" href="{{ route('saas.servers') }}"><i class="bi bi-hdd-network"></i><span>Server DB</span></a>
        <a class="side-link {{ request()->routeIs('saas.backups*') ? 'active' : '' }}" href="{{ route('saas.backups') }}"><i class="bi bi-cloud-arrow-down"></i><span>Backup &amp; Restore</span></a>
        @endif
        <div class="side-group">Operasional</div>
        @if($saasUser->hasPermission('support.manage'))
        <a class="side-link {{ request()->routeIs('saas.support*') ? 'active' : '' }}" href="{{ route('saas.support') }}"><i class="bi bi-life-preserver"></i><span>Support Center</span></a>
        @endif
        @if($saasUser->hasPermission('resellers.manage'))
        <a class="side-link {{ request()->routeIs('saas.resellers*') ? 'active' : '' }}" href="{{ route('saas.resellers') }}"><i class="bi bi-people"></i><span>Reseller</span></a>
        @endif
        @if($saasUser->hasPermission('staff.manage'))
        <a class="side-link {{ request()->routeIs('saas.staff*') ? 'active' : '' }}" href="{{ route('saas.staff') }}"><i class="bi bi-person-badge"></i><span>Staf &amp; Role</span></a>
        <a class="side-link {{ request()->routeIs('saas.rbac*') ? 'active' : '' }}" href="{{ route('saas.rbac') }}"><i class="bi bi-shield-check"></i><span>RBAC Matrix</span></a>
        @endif
        @if($saasUser->hasPermission('cms.manage'))
        <a class="side-link {{ request()->routeIs('saas.cms*') ? 'active' : '' }}" href="{{ route('saas.cms') }}"><i class="bi bi-window"></i><span>CMS &amp; Leads</span></a>
        @endif
        @if($saasUser->hasPermission('monitoring.view'))
        <a class="side-link {{ request()->routeIs('saas.readiness*') ? 'active' : '' }}" href="{{ route('saas.readiness') }}"><i class="bi bi-clipboard2-pulse"></i><span>Finalization Readiness</span></a>
        <a class="side-link {{ request()->routeIs('saas.notifications*') ? 'active' : '' }}" href="{{ route('saas.notifications') }}"><i class="bi bi-bell"></i><span>Notifikasi</span></a>
        @endif
        @if($saasUser->hasPermission('reports.view'))
        <a class="side-link {{ request()->routeIs('saas.reports*') ? 'active' : '' }}" href="{{ route('saas.reports') }}"><i class="bi bi-file-earmark-bar-graph"></i><span>Report Center</span></a>
        @endif
        @if($saasUser->hasPermission('audit.view'))
        <a class="side-link {{ request()->routeIs('saas.audit') ? 'active' : '' }}" href="{{ route('saas.audit') }}"><i class="bi bi-journal-text"></i><span>Audit Log</span></a>
        @endif
        <a class="side-link {{ request()->routeIs('saas.security') ? 'active' : '' }}" href="{{ route('saas.security') }}"><i class="bi bi-shield-lock"></i><span>Keamanan &amp; MFA</span></a>
        @if($saasUser->role?->slug === 'reseller')
        <div class="side-group">Reseller</div>
        <a class="side-link" href="{{ route('reseller.dashboard') }}"><i class="bi bi-shop-window"></i><span>Dashboard Reseller</span></a>
        @endif
        <div class="sidebar-footer">SAAS CORE v{{ config('saas.app_version') }} · {{ $saasUser->role?->name ?? 'Admin' }}</div>
    </aside>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>
    <div class="main">
        <header class="topbar">
            <button class="menu-toggle" type="button" id="sidebarToggle" aria-label="Buka menu"><i class="bi bi-list"></i></button>
            <h1>@yield('title', 'SaaS')</h1>
            <div class="topbar-user">
                <span class="email">{{ $saasUser->email }}</span>
                <form class="inline" method="POST" action="{{ route('saas.logout') }}">@csrf<button class="btn sec sm" type="submit"><i class="bi bi-box-arrow-right"></i> Keluar</button></form>
            </div>
        </header>
        <main class="content">
            @if(session('success'))<div class="alert ok">{{ session('success') }}</div>@endif
            @if($errors->any())<div class="alert err">{{ implode(' ', $errors->all()) }}</div>@endif
            @yield('content')
        </main>
    </div>
</div>
@else
<div class="auth-shell">
    <div class="auth-brand"><i class="bi bi-hexagon-fill"></i> SAAS CORE</div>
    <div class="auth-card">
        @if(session('success'))<div class="alert ok">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="alert err">{{ implode(' ', $errors->all()) }}</div>@endif
        @yield('content')
    </div>
</div>
@endif
<script>
(function () {
    var sidebar = document.getElementById('saasSidebar');
    var backdrop = document.getElementById('sidebarBackdrop');
    var toggle = document.getElementById('sidebarToggle');
    function closeSidebar() { if (sidebar) sidebar.classList.remove('open'); if (backdrop) backdrop.classList.remove('show'); }
    if (toggle && sidebar) {
        toggle.addEventListener('click', function () {
            sidebar.classList.toggle('open');
            if (backdrop) backdrop.classList.toggle('show');
        });
    }
    if (backdrop) backdrop.addEventListener('click', closeSidebar);
    document.querySelectorAll('[data-tab]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = btn.getAttribute('data-tab');
            document.querySelectorAll('[data-tab]').forEach(function (b) { b.classList.remove('active'); });
            document.querySelectorAll('.tab-pane').forEach(function (p) { p.classList.remove('active'); });
            btn.classList.add('active');
            var pane = document.getElementById(target);
            if (pane) pane.classList.add('active');
        });
    });
})();
</script>
@stack('scripts')
</body>
</html>
