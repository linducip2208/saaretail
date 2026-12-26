<!DOCTYPE html>
<html class="h-full" data-kt-theme="true" data-kt-theme-mode="light" dir="ltr" lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'SaaS') — SAAS CORE</title>
@php
    $assetVer = static fn (string $rel): string => (string) (@filemtime(public_path($rel)) ?: '1');
    $saasUser = auth('saas')->user();
@endphp
<link rel="icon" href="{{ asset('favicon.ico') }}">
<link rel="stylesheet" href="{{ asset('metronic/keenicons/styles.bundle.css') }}?v={{ $assetVer('metronic/keenicons/styles.bundle.css') }}">
<link rel="stylesheet" href="{{ asset('app-assets/vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}?v={{ $assetVer('app-assets/vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
<link rel="stylesheet" href="{{ asset('metronic/css/styles.css') }}?v={{ $assetVer('metronic/css/styles.css') }}">
<link rel="stylesheet" href="{{ asset('metronic/css/saas-bridge.css') }}?v={{ $assetVer('metronic/css/saas-bridge.css') }}">
@stack('styles')
</head>
@if($saasUser)
<body class="antialiased flex h-full text-base text-foreground bg-background demo1 kt-sidebar-fixed kt-header-fixed saas-admin">
@php
    $roleName = $saasUser->role?->name ?? 'Admin';
    $is = static fn (...$patterns): bool => request()->routeIs(...$patterns);
    $menuItem = static fn (bool $active): string => 'kt-menu-item'.($active ? ' active' : '');
    $menuLink = 'kt-menu-link gap-[10px] ps-[10px] pe-[10px] py-[6px] border border-transparent kt-menu-item-active:bg-accent/60 dark:menu-item-active:border-border kt-menu-item-active:rounded-lg hover:bg-accent/60 hover:rounded-lg';
    $menuIcon = 'kt-menu-icon items-start text-muted-foreground kt-menu-item-active:text-primary kt-menu-link-hover:!text-primary w-[20px]';
    $menuTitle = 'kt-menu-title text-sm font-medium text-foreground kt-menu-item-active:text-primary kt-menu-link-hover:!text-primary';
    $initials = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($saasUser->name ?: 'A', 0, 1));
@endphp
<!-- Page -->
<div class="flex grow">
    <!-- Sidebar -->
    <aside class="kt-sidebar bg-background border-e border-e-border fixed top-0 bottom-0 z-20 hidden lg:flex flex-col items-stretch shrink-0" id="saasSidebar" aria-label="Navigasi SAAS CORE">
        <div class="kt-sidebar-header hidden lg:flex items-center relative justify-between px-3 lg:px-6 shrink-0" id="sidebar_header">
            <div class="kt-sidebar-logo min-w-0">
                <a class="saas-sidebar-logo" href="{{ route('saas.dashboard') }}" aria-label="SAAS CORE Platform Admin — Dashboard">
                    <span class="saas-logo-default">
                        <span class="saas-logo-mark"><i class="ki-filled ki-element-11 text-lg"></i></span>
                        <span class="saas-logo-text">
                            <strong>SAAS CORE</strong>
                            <small>Platform Admin</small>
                        </span>
                    </span>
                    <span class="saas-logo-mini">
                        <span class="saas-logo-mark"><i class="ki-filled ki-element-11 text-lg"></i></span>
                    </span>
                </a>
            </div>
            <button class="kt-btn kt-btn-outline kt-btn-icon size-[30px] absolute start-full top-2/4 z-40 -translate-x-2/4 -translate-y-2/4 rtl:translate-x-2/4" data-kt-toggle="body" data-kt-toggle-class="kt-sidebar-collapse" id="sidebar_collapse_toggle" type="button" aria-label="Ciutkan sidebar" title="Ciutkan sidebar">
                <i class="ki-filled ki-black-left-line kt-toggle-active:rotate-180 transition-all duration-300 rtl:translate rtl:rotate-180 rtl:kt-toggle-active:rotate-0"></i>
            </button>
            <button type="button" id="sidebarClose" class="kt-btn kt-btn-ghost kt-btn-icon lg:hidden" aria-label="Tutup menu">
                <i class="ki-filled ki-cross text-lg"></i>
            </button>
        </div>
        <div class="kt-sidebar-content flex grow shrink-0 py-5 pe-2" id="sidebar_content">
            <div class="kt-scrollable-y-hover grow shrink-0 flex ps-2 lg:ps-5 pe-1 lg:pe-3" data-kt-scrollable="true" data-kt-scrollable-dependencies="#sidebar_header" data-kt-scrollable-height="auto" data-kt-scrollable-offset="0px" data-kt-scrollable-wrappers="#sidebar_content" id="sidebar_scrollable">
                <!-- Sidebar Menu -->
                <div class="kt-menu flex flex-col grow gap-1" data-kt-menu="true" id="sidebar_menu">
                    <div class="{{ $menuItem($is('saas.dashboard')) }}">
                        <a class="{{ $menuLink }}" href="{{ route('saas.dashboard') }}" tabindex="0">
                            <span class="{{ $menuIcon }}"><i class="ki-filled ki-element-11 text-lg"></i></span>
                            <span class="{{ $menuTitle }}">Dashboard</span>
                        </a>
                    </div>

                    @if($saasUser->hasPermission('products.view'))
                    <div class="kt-menu-item pt-2.25 pb-px">
                        <span class="kt-menu-heading uppercase text-xs font-medium text-muted-foreground ps-[10px] pe-[10px]">Product &amp; Audit</span>
                    </div>
                    <div class="{{ $menuItem($is('saas.products')) }}">
                        <a class="{{ $menuLink }}" href="{{ route('saas.products') }}" tabindex="0">
                            <span class="{{ $menuIcon }}"><i class="ki-filled ki-element-4 text-lg"></i></span>
                            <span class="{{ $menuTitle }}">Dashboard Produk</span>
                        </a>
                    </div>
                    <div class="{{ $menuItem($is('saas.products.list', 'saas.products.show')) }}">
                        <a class="{{ $menuLink }}" href="{{ route('saas.products.list') }}" tabindex="0">
                            <span class="{{ $menuIcon }}"><i class="ki-filled ki-files text-lg"></i></span>
                            <span class="{{ $menuTitle }}">Daftar Produk</span>
                        </a>
                    </div>
                    <div class="{{ $menuItem($is('saas.audits*')) }}">
                        <a class="{{ $menuLink }}" href="{{ route('saas.audits') }}" tabindex="0">
                            <span class="{{ $menuIcon }}"><i class="ki-filled ki-questionnaire-tablet text-lg"></i></span>
                            <span class="{{ $menuTitle }}">Audit Aplikasi</span>
                        </a>
                    </div>
                    <div class="{{ $menuItem($is('saas.product-blueprints*')) }}">
                        <a class="{{ $menuLink }}" href="{{ route('saas.product-blueprints') }}" tabindex="0">
                            <span class="{{ $menuIcon }}"><i class="ki-filled ki-document text-lg"></i></span>
                            <span class="{{ $menuTitle }}">Product Blueprints</span>
                        </a>
                    </div>
                    @endif

                    @if($saasUser->hasPermission('tenants.manage') || $saasUser->hasPermission('products.manage') || $saasUser->hasPermission('plans.view') || $saasUser->hasPermission('billing.view') || $saasUser->hasPermission('billing.manage') || $saasUser->hasPermission('servers.manage'))
                    <div class="kt-menu-item pt-2.25 pb-px">
                        <span class="kt-menu-heading uppercase text-xs font-medium text-muted-foreground ps-[10px] pe-[10px]">Platform</span>
                    </div>
                    @endif
                    @if($saasUser->hasPermission('tenants.manage'))
                    <div class="{{ $menuItem($is('saas.tenants*')) }}">
                        <a class="{{ $menuLink }}" href="{{ route('saas.tenants') }}" tabindex="0">
                            <span class="{{ $menuIcon }}"><i class="ki-filled ki-office-bag text-lg"></i></span>
                            <span class="{{ $menuTitle }}">Tenant / Company</span>
                        </a>
                    </div>
                    <div class="{{ $menuItem($is('saas.product-tenants*')) }}">
                        <a class="{{ $menuLink }}" href="{{ route('saas.product-tenants') }}" tabindex="0">
                            <span class="{{ $menuIcon }}"><i class="ki-filled ki-abstract-41 text-lg"></i></span>
                            <span class="{{ $menuTitle }}">Product Tenant</span>
                        </a>
                    </div>
                    @endif
                    @if($saasUser->hasPermission('products.manage'))
                    <div class="{{ $menuItem($is('saas.licenses*')) }}">
                        <a class="{{ $menuLink }}" href="{{ route('saas.licenses') }}" tabindex="0">
                            <span class="{{ $menuIcon }}"><i class="ki-filled ki-verify text-lg"></i></span>
                            <span class="{{ $menuTitle }}">Lisensi</span>
                        </a>
                    </div>
                    @endif
                    @if($saasUser->hasPermission('plans.view'))
                    <div class="{{ $menuItem($is('saas.plans')) }}">
                        <a class="{{ $menuLink }}" href="{{ route('saas.plans') }}" tabindex="0">
                            <span class="{{ $menuIcon }}"><i class="ki-filled ki-badge text-lg"></i></span>
                            <span class="{{ $menuTitle }}">Plan &amp; Add-on</span>
                        </a>
                    </div>
                    <div class="{{ $menuItem($is('saas.product-plans*')) }}">
                        <a class="{{ $menuLink }}" href="{{ route('saas.product-plans') }}" tabindex="0">
                            <span class="{{ $menuIcon }}"><i class="ki-filled ki-book text-lg"></i></span>
                            <span class="{{ $menuTitle }}">Plan Aplikasi &amp; Cabang</span>
                        </a>
                    </div>
                    @endif
                    @if($saasUser->hasPermission('billing.view'))
                    <div class="{{ $menuItem($is('saas.billing*')) }}">
                        <a class="{{ $menuLink }}" href="{{ route('saas.billing') }}" tabindex="0">
                            <span class="{{ $menuIcon }}"><i class="ki-filled ki-cheque text-lg"></i></span>
                            <span class="{{ $menuTitle }}">Billing</span>
                        </a>
                    </div>
                    @endif
                    @if($saasUser->hasPermission('billing.manage'))
                    <div class="{{ $menuItem($is('saas.gateways*')) }}">
                        <a class="{{ $menuLink }}" href="{{ route('saas.gateways') }}" tabindex="0">
                            <span class="{{ $menuIcon }}"><i class="ki-filled ki-wallet text-lg"></i></span>
                            <span class="{{ $menuTitle }}">Payment Gateway</span>
                        </a>
                    </div>
                    @endif
                    @if($saasUser->hasPermission('servers.manage'))
                    <div class="{{ $menuItem($is('saas.servers*')) }}">
                        <a class="{{ $menuLink }}" href="{{ route('saas.servers') }}" tabindex="0">
                            <span class="{{ $menuIcon }}"><i class="ki-filled ki-technology-2 text-lg"></i></span>
                            <span class="{{ $menuTitle }}">Server DB</span>
                        </a>
                    </div>
                    <div class="{{ $menuItem($is('saas.backups*')) }}">
                        <a class="{{ $menuLink }}" href="{{ route('saas.backups') }}" tabindex="0">
                            <span class="{{ $menuIcon }}"><i class="ki-filled ki-cloud-change text-lg"></i></span>
                            <span class="{{ $menuTitle }}">Backup &amp; Restore</span>
                        </a>
                    </div>
                    <div class="{{ $menuItem($is('saas.queue*')) }}">
                        <a class="{{ $menuLink }}" href="{{ route('saas.queue') }}" tabindex="0">
                            <span class="{{ $menuIcon }}"><i class="ki-filled ki-time text-lg"></i></span>
                            <span class="{{ $menuTitle }}">Antrian &amp; Job</span>
                        </a>
                    </div>
                    @endif

                    <div class="kt-menu-item pt-2.25 pb-px">
                        <span class="kt-menu-heading uppercase text-xs font-medium text-muted-foreground ps-[10px] pe-[10px]">Operasional</span>
                    </div>
                    @if($saasUser->hasPermission('support.manage'))
                    <div class="{{ $menuItem($is('saas.support*')) }}">
                        <a class="{{ $menuLink }}" href="{{ route('saas.support') }}" tabindex="0">
                            <span class="{{ $menuIcon }}"><i class="ki-filled ki-support text-lg"></i></span>
                            <span class="{{ $menuTitle }}">Support Center</span>
                        </a>
                    </div>
                    @endif
                    @if($saasUser->hasPermission('resellers.manage'))
                    <div class="{{ $menuItem($is('saas.resellers*')) }}">
                        <a class="{{ $menuLink }}" href="{{ route('saas.resellers') }}" tabindex="0">
                            <span class="{{ $menuIcon }}"><i class="ki-filled ki-people text-lg"></i></span>
                            <span class="{{ $menuTitle }}">Reseller</span>
                        </a>
                    </div>
                    @endif
                    @if($saasUser->hasPermission('staff.manage'))
                    <div class="{{ $menuItem($is('saas.staff*')) }}">
                        <a class="{{ $menuLink }}" href="{{ route('saas.staff') }}" tabindex="0">
                            <span class="{{ $menuIcon }}"><i class="ki-filled ki-profile-circle text-lg"></i></span>
                            <span class="{{ $menuTitle }}">Staf &amp; Role</span>
                        </a>
                    </div>
                    <div class="{{ $menuItem($is('saas.rbac*')) }}">
                        <a class="{{ $menuLink }}" href="{{ route('saas.rbac') }}" tabindex="0">
                            <span class="{{ $menuIcon }}"><i class="ki-filled ki-security-user text-lg"></i></span>
                            <span class="{{ $menuTitle }}">RBAC Matrix</span>
                        </a>
                    </div>
                    @endif
                    @if($saasUser->hasPermission('cms.manage'))
                    <div class="{{ $menuItem($is('saas.cms*')) }}">
                        <a class="{{ $menuLink }}" href="{{ route('saas.cms') }}" tabindex="0">
                            <span class="{{ $menuIcon }}"><i class="ki-filled ki-picture text-lg"></i></span>
                            <span class="{{ $menuTitle }}">CMS &amp; Leads</span>
                        </a>
                    </div>
                    @endif
                    @if($saasUser->hasPermission('monitoring.view'))
                    <div class="{{ $menuItem($is('saas.readiness*')) }}">
                        <a class="{{ $menuLink }}" href="{{ route('saas.readiness') }}" tabindex="0">
                            <span class="{{ $menuIcon }}"><i class="ki-filled ki-chart-line-up-2 text-lg"></i></span>
                            <span class="{{ $menuTitle }}">Finalization Readiness</span>
                        </a>
                    </div>
                    <div class="{{ $menuItem($is('saas.notifications*')) }}">
                        <a class="{{ $menuLink }}" href="{{ route('saas.notifications') }}" tabindex="0">
                            <span class="{{ $menuIcon }}"><i class="ki-filled ki-notification-status text-lg"></i></span>
                            <span class="{{ $menuTitle }}">Notifikasi</span>
                        </a>
                    </div>
                    @endif
                    @if($saasUser->hasPermission('reports.view'))
                    <div class="{{ $menuItem($is('saas.reports*')) }}">
                        <a class="{{ $menuLink }}" href="{{ route('saas.reports') }}" tabindex="0">
                            <span class="{{ $menuIcon }}"><i class="ki-filled ki-book text-lg"></i></span>
                            <span class="{{ $menuTitle }}">Report Center</span>
                        </a>
                    </div>
                    @endif
                    @if($saasUser->hasPermission('audit.view'))
                    <div class="{{ $menuItem($is('saas.audit')) }}">
                        <a class="{{ $menuLink }}" href="{{ route('saas.audit') }}" tabindex="0">
                            <span class="{{ $menuIcon }}"><i class="ki-filled ki-document text-lg"></i></span>
                            <span class="{{ $menuTitle }}">Audit Log</span>
                        </a>
                    </div>
                    @endif
                    <div class="{{ $menuItem($is('saas.security')) }}">
                        <a class="{{ $menuLink }}" href="{{ route('saas.security') }}" tabindex="0">
                            <span class="{{ $menuIcon }}"><i class="ki-filled ki-shield-tick text-lg"></i></span>
                            <span class="{{ $menuTitle }}">Keamanan &amp; MFA</span>
                        </a>
                    </div>
                    @if($saasUser->role?->slug === 'reseller')
                    <div class="kt-menu-item pt-2.25 pb-px">
                        <span class="kt-menu-heading uppercase text-xs font-medium text-muted-foreground ps-[10px] pe-[10px]">Reseller</span>
                    </div>
                    <div class="kt-menu-item">
                        <a class="{{ $menuLink }}" href="{{ route('reseller.dashboard') }}" tabindex="0">
                            <span class="{{ $menuIcon }}"><i class="ki-filled ki-shop text-lg"></i></span>
                            <span class="{{ $menuTitle }}">Dashboard Reseller</span>
                        </a>
                    </div>
                    @endif

                    <div class="saas-sidebar-footer">
                        SAAS CORE v{{ config('saas.app_version') }}<br>
                        <strong>{{ $roleName }}</strong>
                    </div>
                </div>
                <!-- End of Sidebar Menu -->
            </div>
        </div>
    </aside>
    <div class="saas-sidebar-backdrop" id="sidebarBackdrop"></div>
    <!-- End of Sidebar -->

    <!-- Wrapper -->
    <div class="kt-wrapper flex grow flex-col">
        <!-- Header -->
        <header class="kt-header fixed top-0 z-10 start-0 end-0 flex items-stretch shrink-0 bg-background border-b border-border" id="header">
            <div class="kt-container-fixed flex justify-between items-center lg:gap-4" id="headerContainer">
                <!-- Mobile Logo / toggle -->
                <div class="flex gap-2.5 lg:hidden items-center -ms-1">
                    <a class="shrink-0 flex items-center" href="{{ route('saas.dashboard') }}" aria-label="SAAS CORE Dashboard">
                        <span class="saas-logo-mark" style="width:32px;height:32px;border-radius:9px;font-size:0.95rem"><i class="ki-filled ki-element-11"></i></span>
                    </a>
                    <button type="button" id="sidebarToggle" class="kt-btn kt-btn-icon kt-btn-ghost" aria-label="Buka menu" aria-controls="saasSidebar" aria-expanded="false">
                        <i class="ki-filled ki-menu text-lg"></i>
                    </button>
                </div>
                <!-- Page context (desktop) -->
                <div class="hidden lg:flex items-center saas-header-title">
                    <span class="saas-crumb">SAAS CORE</span>
                    <span class="text-muted-foreground">/</span>
                    <span class="saas-page-title">@yield('title', 'Dashboard')</span>
                </div>
                <!-- Topbar -->
                <div class="flex items-center gap-2.5">
                    <a class="kt-btn kt-btn-ghost kt-btn-icon size-9 rounded-full hover:bg-primary/10 hover:[&_i]:text-primary" href="{{ route('home') }}" target="_blank" rel="noopener" title="Buka situs" aria-label="Buka situs">
                        <i class="ki-filled ki-home-2 text-lg"></i>
                    </a>
                    @if($saasUser->hasPermission('monitoring.view'))
                    <a class="kt-btn kt-btn-ghost kt-btn-icon size-9 rounded-full hover:bg-primary/10 hover:[&_i]:text-primary" href="{{ route('saas.notifications') }}" title="Notifikasi" aria-label="Notifikasi">
                        <i class="ki-filled ki-notification-status text-lg"></i>
                    </a>
                    @endif
                    <!-- User -->
                    <div class="shrink-0" data-kt-dropdown="true" data-kt-dropdown-offset="10px, 10px" data-kt-dropdown-offset-rtl="-20px, 10px" data-kt-dropdown-placement="bottom-end" data-kt-dropdown-placement-rtl="bottom-start" data-kt-dropdown-trigger="click">
                        <button type="button" class="flex items-center gap-2 cursor-pointer shrink-0 rounded-full pe-1 ps-1 py-1 hover:bg-accent/60 transition-colors" data-kt-dropdown-toggle="true" aria-label="Menu akun">
                            <span class="saas-avatar-initials">{{ $initials }}</span>
                            <span class="hidden md:flex flex-col items-start text-start" style="line-height:1.2">
                                <span class="text-xs font-semibold text-mono">{{ $saasUser->name }}</span>
                                <span class="text-[11px] text-muted-foreground">{{ $roleName }}</span>
                            </span>
                            <i class="ki-filled ki-arrow-down text-[10px] text-muted-foreground hidden md:inline"></i>
                        </button>
                        <div class="kt-dropdown-menu w-[260px]" data-kt-dropdown-menu="true">
                            <div class="flex items-center justify-between px-2.5 py-1.5 gap-1.5">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="saas-avatar-initials">{{ $initials }}</span>
                                    <div class="flex flex-col gap-1 min-w-0">
                                        <span class="text-sm text-foreground font-semibold leading-none truncate">{{ $saasUser->name }}</span>
                                        <span class="text-xs text-secondary-foreground font-medium leading-none truncate">{{ $saasUser->email }}</span>
                                    </div>
                                </div>
                                <span class="kt-badge kt-badge-sm kt-badge-primary kt-badge-outline shrink-0">{{ $saasUser->role?->slug ?? 'admin' }}</span>
                            </div>
                            <ul class="kt-dropdown-menu-sub">
                                <li><div class="kt-dropdown-menu-separator"></div></li>
                                <li>
                                    <a class="kt-dropdown-menu-link" href="{{ route('saas.security') }}">
                                        <i class="ki-filled ki-shield-tick"></i> Keamanan &amp; MFA
                                    </a>
                                </li>
                                @if($saasUser->hasPermission('monitoring.view'))
                                <li>
                                    <a class="kt-dropdown-menu-link" href="{{ route('saas.notifications') }}">
                                        <i class="ki-filled ki-notification-status"></i> Notifikasi
                                    </a>
                                </li>
                                @endif
                                <li>
                                    <a class="kt-dropdown-menu-link" href="{{ route('saas.dashboard') }}">
                                        <i class="ki-filled ki-profile-circle"></i> Dashboard
                                    </a>
                                </li>
                                <li>
                                    <a class="kt-dropdown-menu-link" href="{{ route('home') }}" target="_blank" rel="noopener">
                                        <i class="ki-filled ki-home-2"></i> Buka situs
                                    </a>
                                </li>
                            </ul>
                            <div class="px-2.5 pt-1.5 mb-2.5 flex flex-col gap-2">
                                <form method="POST" action="{{ route('saas.logout') }}">
                                    @csrf
                                    <button type="submit" class="kt-btn kt-btn-outline justify-center w-full">
                                        <i class="ki-filled ki-exit-up"></i> Keluar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <!-- End of User -->
                </div>
                <!-- End of Topbar -->
            </div>
        </header>
        <!-- End of Header -->

        <!-- Content -->
        <main class="grow pt-5" id="content" role="main">
            <div class="kt-container-fixed">
                <div class="saas-content">
                    @if(session('success'))<div class="alert ok">{{ session('success') }}</div>@endif
                    @if($errors->any())<div class="alert err">{{ implode(' ', $errors->all()) }}</div>@endif
                    @yield('content')
                </div>
            </div>
        </main>
        <!-- End of Content -->

        <!-- Footer -->
        <footer class="saas-footer">
            <div class="kt-container-fixed">
                <div class="saas-footer-inner">
                    <span>&copy; {{ date('Y') }} <strong>SAAS CORE</strong> &middot; Platform Management v{{ config('saas.app_version') }}</span>
                    <span>{{ $roleName }} &middot; {{ $saasUser->email }}</span>
                </div>
            </div>
        </footer>
        <!-- End of Footer -->
    </div>
    <!-- End of Wrapper -->
</div>
<!-- End of Page -->
@else
<body class="antialiased flex min-h-screen text-base text-foreground bg-background saas-admin saas-auth-page">
<div class="saas-auth-bg">
    <div class="saas-auth-bg-wrap">
        <div class="saas-auth-brand">
            <span class="saas-logo-mark"><i class="ki-filled ki-element-11 text-xl"></i></span>
            <strong>SAARetail &middot; SAAS CORE</strong>
            <small>Platform Management</small>
        </div>
        <div class="saas-auth">
            @if(session('success'))<div class="alert ok">{{ session('success') }}</div>@endif
            @if($errors->any())<div class="alert err">{{ implode(' ', $errors->all()) }}</div>@endif
            @yield('content')
        </div>
    </div>
</div>
@endif
<script nonce="{{ csp_nonce() }}" src="{{ asset('metronic/js/core.bundle.js') }}?v={{ $assetVer('metronic/js/core.bundle.js') }}"></script>
<script nonce="{{ csp_nonce() }}" src="{{ asset('metronic/js/ktui.min.js') }}?v={{ $assetVer('metronic/js/ktui.min.js') }}"></script>
<script nonce="{{ csp_nonce() }}" src="{{ asset('metronic/js/saas-admin.js') }}?v={{ $assetVer('metronic/js/saas-admin.js') }}"></script>
@stack('scripts')
@include('partials.safe-ui')
</body>
</html>
