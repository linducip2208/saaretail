@php
    $metaTitle = $cmsPage?->meta_title ?: ($cmsVals['landing_meta_title'] ?? ($settings['site_name'] ?? 'SAAS CORE'));
    $metaDescription = $cmsPage?->meta_description ?: ($cmsVals['landing_meta_description'] ?? $landing['subtitle']);
    $siteName = $settings['site_name'] ?? 'SAAS CORE';
    $contactEmail = $settings['contact_email'] ?? null;
    $whatsappDigits = preg_replace('/\D+/', '', $whatsappRaw) ?? '';
    $heroTitleParts = preg_split('/\s+(?=Bisnis Tanpa Batas\.?$)/u', trim((string) $landing['title']), 2) ?: [$landing['title']];
    $titlePart1 = $heroTitleParts[0] ?? $landing['title'];
    $titlePart2 = $heroTitleParts[1] ?? null;
    $selectedName = $selectedProduct?->name ?? $siteName;
    $productSubtitles = $cmsContent['product_subtitles'];
    $productTints = ['tint-blue', 'tint-orange', 'tint-green', 'tint-purple', 'tint-pink', 'tint-teal'];
    $productIcons = [
        'pos-retail' => 'bi-cart3',
        'pos-resto' => 'bi-egg-fried',
        'pos-bengkel' => 'bi-car-front',
        'pos-laundry' => 'bi-basket2',
        'pos-apotek' => 'bi-plus-square',
    ];
    $ecoProducts = $products->take(5)->values();
    $trustTestimonial = $testimonials->first();
    $whatsappHref = $whatsappDigits !== '' ? 'https://wa.me/'.$whatsappDigits : route('saas.page', ['slug' => 'kontak']);
    $landingFeatures = $cmsContent['features'];
    $brand = $landingBrand ?? [];
    $brandPrimary = $brand['primary_color'] ?? '#1668e8';
    $brandAccent = $brand['accent_color'] ?? '#2f7cf6';
    $brandSecondary = $brand['secondary_color'] ?? '#0b2559';
    $brandLogo = $brand['logo_url'] ?? null;
    $brandFavicon = $brand['favicon_url'] ?? null;
    $brandCustom = ! empty($brand['is_custom']);
@endphp
<!DOCTYPE html>
<html lang="id" data-template="{{ $landingTemplate }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>{{ $metaTitle }}</title>
<meta name="description" content="{{ $metaDescription }}">
<link rel="canonical" href="{{ $cmsPage ? route('saas.page', ['slug' => $cmsPage->slug]) : url()->current() }}">
<meta property="og:title" content="{{ $metaTitle }}">
<meta property="og:description" content="{{ $metaDescription }}">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:type" content="website">
<meta name="twitter:card" content="summary_large_image">
@if($brandFavicon)<link rel="icon" href="{{ $brandFavicon }}">@else<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">@endif
<link rel="manifest" href="{{ route('pwa.manifest') }}">
<meta name="theme-color" content="{{ $brandPrimary }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<link rel="apple-touch-icon" href="{{ asset('pwa/apple-touch-icon.png') }}">
<link rel="stylesheet" href="{{ asset('app-assets/vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
<script nonce="{{ csp_nonce() }}" type="application/ld+json">{!! $organizationSchema !!}</script>
<style>
:root{--navy:#0b2559;--navy2:#123a86;--blue:#1668e8;--blue2:#2f7cf6;--sky:#eef6ff;--sky2:#e3f0ff;--ink:#10254a;--mut:#5b6b82;--line:#dce8f7;--white:#fff;--ok:#12a56a;--radius:20px}
*{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;font-family:"Segoe UI",Inter,system-ui,-apple-system,Roboto,sans-serif;color:var(--ink);background:#fff;line-height:1.55;overflow-x:hidden}a{color:inherit;text-decoration:none}img{max-width:100%;height:auto}button{font-family:inherit}.wrap{max-width:1380px;margin:0 auto;padding:0 24px}
.sprite{position:absolute;width:0;height:0;overflow:hidden}
.brand{display:inline-flex;align-items:center;gap:9px;color:var(--navy);font-weight:800;font-size:22px;letter-spacing:.2px;line-height:1}.brand svg{width:42px;height:42px;flex-shrink:0}.brand small{display:block;font-size:9.5px;font-weight:600;color:var(--mut);letter-spacing:.1px;margin-top:4px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:0;border-radius:999px;padding:12px 22px;font-weight:700;font-size:13.5px;cursor:pointer;text-decoration:none;line-height:1.2;transition:.18s}.btn.primary{background:linear-gradient(180deg,#2b7bf5,#1564e4);color:#fff;box-shadow:0 10px 22px rgba(22,104,232,.28)}.btn.primary:hover{filter:brightness(.96);transform:translateY(-1px)}.btn.ghost{background:#fff;color:var(--navy);border:1px solid #cdddf3}.btn.ghost:hover{border-color:var(--blue);color:var(--blue)}.btn.soft{background:var(--sky);color:var(--blue)}.btn.lg{padding:14px 24px;font-size:14px}.btn.sm{padding:8px 14px;font-size:12px}.btn.dark-outline{background:#0b2a66;color:#fff;border:1px solid #1a4ca0}

/* Header */
header.site{position:sticky;top:0;z-index:60;background:rgba(255,255,255,.92);backdrop-filter:blur(14px);border-bottom:1px solid rgba(218,231,248,.7)}
.nav{display:flex;align-items:center;gap:12px;min-height:68px;position:relative}
.nav-links{display:flex;align-items:center;gap:4px;margin-left:auto;font-size:13px;font-weight:700;color:#20375d}
.nav-links>a,.nav-item>a{display:inline-flex;align-items:center;gap:4px;padding:9px 13px;border-radius:999px;white-space:nowrap}.nav-links>a:hover,.nav-item>a:hover{color:var(--blue);background:#f2f7ff}.nav-links>a.active{background:var(--blue);color:#fff;padding:9px 18px;box-shadow:0 6px 14px rgba(22,104,232,.25)}.nav-links i.caret{font-size:9px;opacity:.75}
.nav-item{position:relative}.dropdown{display:none;position:absolute;top:calc(100% + 8px);left:0;min-width:230px;background:#fff;border:1px solid var(--line);border-radius:14px;box-shadow:0 22px 50px rgba(12,38,90,.16);padding:10px;z-index:80}.nav-item:hover .dropdown,.nav-item:focus-within .dropdown{display:block}.dropdown:before{content:"";position:absolute;left:0;right:0;top:-10px;height:10px}.dropdown a{display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:9px;font-size:12.5px;color:#2d4265;font-weight:600}.dropdown a:hover{background:#f2f7ff;color:var(--blue)}.dropdown a i{color:var(--blue);width:16px;text-align:center}
.nav-actions{display:flex;align-items:center;gap:8px;margin-left:4px}.icon-btn{width:38px;height:38px;border-radius:50%;border:1px solid #d9e5f6;background:#fff;color:var(--navy);display:grid;place-items:center;font-size:15px;cursor:pointer}.icon-btn:hover{border-color:var(--blue);color:var(--blue)}.mobile-toggle{display:none;width:40px;height:40px;border-radius:12px;border:1px solid var(--line);background:#fff;color:var(--navy);font-size:20px;cursor:pointer}
.header-search{display:none;border-top:1px solid var(--line);background:#fff;padding:10px 0}.header-search.open{display:block}.header-search form{display:flex;gap:8px}.header-search input{flex:1;border:1px solid #cfdcef;border-radius:999px;padding:10px 16px;font:inherit;font-size:13px}.header-search button{border:0;border-radius:999px;background:var(--blue);color:#fff;padding:0 18px;font-weight:700;cursor:pointer}

/* Hero */
.hero{position:relative;overflow:hidden;padding:26px 0 20px;background:linear-gradient(120deg,#f8fbff 0%,#e9f3ff 52%,#f7fbff 100%)}
.hero:before{content:"";position:absolute;inset:0;background:radial-gradient(circle at 86% 28%,rgba(63,132,255,.18),transparent 38%),radial-gradient(circle at 66% 80%,rgba(255,255,255,.8),transparent 42%),linear-gradient(rgba(18,68,158,.03) 1px,transparent 1px),linear-gradient(90deg,rgba(18,68,158,.03) 1px,transparent 1px);background-size:auto,auto,34px 34px,34px 34px;pointer-events:none}
.hero:after{content:"";position:absolute;right:-120px;top:-120px;width:560px;height:560px;border-radius:50%;border:42px solid rgba(255,255,255,.55);box-shadow:0 0 0 46px rgba(47,124,246,.04);pointer-events:none}
.hero .wrap{position:relative;z-index:2}.hero-grid{display:grid;grid-template-columns:minmax(0,1.02fr) minmax(0,.98fr);gap:12px;align-items:center;min-height:400px}
.hero-copy .eyebrow{display:inline-flex;align-items:center;gap:7px;background:rgba(255,255,255,.72);border:1px solid #d7e6fb;color:var(--blue);font-weight:800;font-size:10.5px;letter-spacing:.08em;text-transform:uppercase;padding:6px 12px;border-radius:999px;margin-bottom:14px}
.hero-copy h1{font-size:clamp(36px,3.72vw,53px);line-height:1.04;letter-spacing:-2px;margin:0 0 13px;color:var(--navy);font-weight:800}
.hero-copy h1 span{display:block}.hero-copy h1 .accent{color:#1b6ff0}
.hero-copy p.lead{font-size:14px;color:#3c4f70;max-width:590px;margin:0 0 16px;line-height:1.65}
.hero-checks{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:7px 14px;max-width:590px;margin:0 0 16px;font-size:11.8px;font-weight:700;color:#243d63}.hero-checks span{display:flex;align-items:center;gap:7px}.hero-checks i{color:#1b6ff0;font-size:14px;background:#fff;border:1px solid #cfe0fb;border-radius:50%;padding:2px;box-shadow:0 4px 10px rgba(22,104,232,.1)}
.hero-actions{display:flex;gap:10px;flex-wrap:wrap;align-items:center}.hero-actions .btn.lg{padding:12px 21px;font-size:13.5px}
.hero-visual{position:relative;min-height:400px;align-self:stretch}
.hero-visual .halo{position:absolute;right:3%;top:9%;width:88%;height:78%;background:radial-gradient(circle,rgba(255,255,255,.96) 0,rgba(227,240,255,.72) 44%,transparent 72%);filter:blur(2px);border-radius:50%}
.hero-visual .bg-tile{position:absolute;border-radius:20px;background:rgba(255,255,255,.58);border:1px solid rgba(255,255,255,.9);box-shadow:0 20px 50px rgba(42,94,170,.1);backdrop-filter:blur(4px)}.bg-tile.t1{width:26%;height:36%;right:0;top:5%;transform:rotate(7deg)}.bg-tile.t2{width:22%;height:28%;left:0;bottom:6%;transform:rotate(-8deg)}
.laptop{position:absolute;right:58px;top:10px;width:72%;max-width:495px;z-index:2;filter:drop-shadow(0 26px 28px rgba(18,46,96,.22))}
.laptop-screen{background:linear-gradient(145deg,#26324a,#0c1322);border-radius:14px;padding:9px 9px 12px;border:1px solid rgba(255,255,255,.18);position:relative}
.laptop-screen:before{content:"";position:absolute;top:4px;left:50%;width:5px;height:5px;border-radius:50%;background:#516280;transform:translateX(-50%)}
.screen-inner{background:#f8fbff;border-radius:7px;overflow:hidden;aspect-ratio:16/10.2;display:flex}
.lap-side{width:23%;background:linear-gradient(180deg,#0e2f6f,#071b43);padding:10px 8px;color:#c9dbf8;display:flex;flex-direction:column;gap:5px;font-size:7px}
.lap-brand{display:flex;align-items:center;gap:4px;color:#fff;font-weight:800;font-size:8px;margin-bottom:8px}.lap-brand i{width:14px;height:14px;border-radius:4px;background:#2c7bf3;display:grid;place-items:center;font-size:8px}
.lap-menu{display:flex;align-items:center;gap:4px;padding:5px 6px;border-radius:5px;opacity:.85}.lap-menu i{font-size:7px}.lap-menu.active{background:linear-gradient(90deg,#2c7bf3,#3b8cf6);color:#fff;opacity:1;font-weight:700}
.lap-main{flex:1;min-width:0;padding:10px 11px;display:flex;flex-direction:column;gap:7px;background:linear-gradient(180deg,#fbfdff,#edf5ff)}
.lap-top{display:flex;justify-content:space-between;align-items:center}.lap-top strong{font-size:8.5px;color:#12305f}.lap-top span{font-size:6px;color:#7084a1;border:1px solid #dce7f5;background:#fff;border-radius:99px;padding:2px 5px}
.lap-kpis{display:grid;grid-template-columns:repeat(3,1fr);gap:5px}.lap-kpi{background:#fff;border:1px solid #e2ecf9;border-radius:5px;padding:5px 6px;box-shadow:0 3px 8px rgba(31,77,144,.04)}.lap-kpi small{display:block;color:#7b8ca7;font-size:5.5px;margin-bottom:2px}.lap-kpi b{display:block;color:#10254a;font-size:8.5px;line-height:1.1}.lap-kpi em{font-style:normal;color:#12a56a;font-size:5.5px;font-weight:700}
.lap-grid{display:grid;grid-template-columns:1.3fr .7fr;gap:5px;flex:1;min-height:0}
.lap-chart{background:#fff;border:1px solid #e2ecf9;border-radius:5px;padding:6px;display:flex;flex-direction:column;min-height:0}.lap-chart .ct{display:flex;justify-content:space-between;align-items:center;font-size:5.8px;color:#5f7391;font-weight:700}.lap-chart .ct span{background:#eaf3ff;color:#1767e9;border-radius:99px;padding:1px 4px;font-size:5.5px}.lap-chart svg{width:100%;height:100%;flex:1;min-height:46px;margin-top:2px}
.lap-status{background:#fff;border:1px solid #e2ecf9;border-radius:5px;padding:6px;display:flex;flex-direction:column;gap:5px}.lap-status b{font-size:6.2px;color:#2d4468}.lap-status span{display:flex;align-items:center;gap:4px;font-size:5.5px;color:#5e718d;white-space:nowrap}.lap-status span i{color:#12a56a;font-size:6px}
.laptop-base{height:10px;margin:0 auto;width:96%;background:linear-gradient(180deg,#dbe4f0,#8fa2bd);border-radius:0 0 12px 12px;position:relative}.laptop-base:before{content:"";position:absolute;left:50%;top:0;width:14%;height:4px;background:#6f829f;border-radius:0 0 6px 6px;transform:translateX(-50%)}
.phone{position:absolute;left:3%;bottom:2px;width:23%;max-width:152px;z-index:3;background:linear-gradient(150deg,#1b2538,#070c17);border-radius:24px;padding:5px;border:1px solid rgba(255,255,255,.3);box-shadow:0 22px 34px rgba(13,39,88,.3)}
.phone:before{content:"";position:absolute;top:7px;left:50%;width:38px;height:7px;background:#0a0f1a;border-radius:99px;transform:translateX(-50%);z-index:2}
.phone-screen{border-radius:19px;overflow:hidden;background:#f7faff;aspect-ratio:9/17.5;display:flex;flex-direction:column}
.phone-head{background:linear-gradient(160deg,#1e6ff1,#0b3fa6);color:#fff;padding:16px 10px 12px;text-align:center;font-size:6.5px}.phone-head .plogo{display:inline-flex;align-items:center;gap:3px;font-size:7px;font-weight:800;letter-spacing:.2px}.phone-head .plogo i{width:12px;height:12px;background:#fff;color:#1564e4;border-radius:4px;display:grid;place-items:center;font-size:7px}.phone-head b{display:block;font-size:8px;line-height:1.3;margin-top:5px}
.phone-apps{padding:8px 7px;display:grid;grid-template-columns:repeat(3,1fr);gap:5px;flex:1;align-content:start}.p-app{border-radius:7px;padding:6px 2px 4px;text-align:center;font-size:4.8px;font-weight:700;color:#425678;background:#fff;border:1px solid #e7eef8}.p-app i{display:grid;place-items:center;width:18px;height:18px;border-radius:6px;margin:0 auto 3px;font-size:9px;color:#fff}.p-app:nth-child(3n+1) i{background:#2b7bf5}.p-app:nth-child(3n+2) i{background:#ff8a3d}.p-app:nth-child(3n) i{background:#22b573}.p-app:nth-child(4n) i{background:#8b6cf6}
.phone-foot{padding:5px 8px 8px;background:#fff;border-top:1px solid #e7eef8;display:flex;justify-content:space-around;color:#8a9ab3;font-size:7px}.phone-foot i:first-child{color:#1b6ff1}
.scribble{position:absolute;right:-84px;top:92px;z-index:4;color:#246fe0;font-family:"Segoe Script","Bradley Hand","Comic Sans MS",cursive;font-size:clamp(15px,1.2vw,18px);font-weight:700;line-height:1.2;transform:rotate(-8deg);width:176px;text-align:center;text-shadow:0 2px 0 rgba(255,255,255,.7)}.scribble svg{display:block;width:88%;margin:4px auto 0;height:16px}
.illus-note{position:absolute;right:8%;bottom:2px;font-size:9.5px;color:#6e83a2;z-index:4;background:rgba(255,255,255,.75);border:1px solid rgba(212,227,247,.8);border-radius:99px;padding:3px 9px}

/* Trust ticks */
.trust-line{display:flex;flex-wrap:wrap;gap:8px;justify-content:center;margin-top:14px;position:relative;z-index:2}.trust-line span{background:rgba(255,255,255,.86);border:1px solid #dbe8f8;padding:6px 12px;border-radius:999px;color:#506582;font-size:10.5px;font-weight:700;display:inline-flex;align-items:center;gap:5px}.trust-line i{color:#1b6ff1}

/* Ecosystem strip */
.ecosystem{padding:8px 0 24px;position:relative;z-index:4;margin-top:-12px}
.eco-card-wrap{background:#fff;border:1px solid #e2ecf9;border-radius:20px;box-shadow:0 18px 48px rgba(22,70,145,.1);padding:12px 18px 14px}
.eco-head{display:flex;align-items:center;gap:14px;margin:0 0 5px;color:var(--navy);font-weight:800;font-size:15px;justify-content:center;white-space:nowrap}
.eco-sub{text-align:center;color:#64748b;font-size:10.5px;margin:0 0 10px;line-height:1.4}.eco-head:before,.eco-head:after{content:"";height:1px;flex:1;background:linear-gradient(90deg,transparent,#bcd4f6)}.eco-head:after{background:linear-gradient(90deg,#bcd4f6,transparent)}
.eco-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px}
.eco-item{position:relative;display:flex;flex-direction:column;align-items:center;text-align:center;border-radius:13px;padding:9px 8px 9px;border:1px solid rgba(255,255,255,.9);min-height:98px;transition:.18s}.eco-item:hover{transform:translateY(-3px);box-shadow:0 12px 26px rgba(22,70,145,.12)}
.eco-item .ico{width:34px;height:34px;border-radius:11px;display:grid;place-items:center;font-size:18px;margin-bottom:5px;background:rgba(255,255,255,.72);box-shadow:0 6px 14px rgba(25,70,140,.1)}
.eco-item h3{margin:0;font-size:13px;color:#122b55;line-height:1.2}.eco-item p{margin:3px 0 0;font-size:10px;color:#687b97;font-weight:600;line-height:1.25}.eco-arrow{position:absolute;right:8px;bottom:8px;width:21px;height:21px;border-radius:50%;background:rgba(255,255,255,.82);border:1px solid rgba(18,70,160,.14);display:grid;place-items:center;color:#244a82;font-size:10px}
.eco-item.tint-blue{background:linear-gradient(150deg,#eff7ff,#e4f1ff)}.eco-item.tint-blue .ico{color:#1b6ff1}.eco-item.tint-orange{background:linear-gradient(150deg,#fff6ed,#ffeedf)}.eco-item.tint-orange .ico{color:#f47b20}.eco-item.tint-green{background:linear-gradient(150deg,#effbf3,#e4f7eb)}.eco-item.tint-green .ico{color:#1fa564}.eco-item.tint-purple{background:linear-gradient(150deg,#f6f1ff,#eee6ff)}.eco-item.tint-purple .ico{color:#7f5be8}.eco-item.tint-pink{background:linear-gradient(150deg,#fff1f3,#ffe5e9)}.eco-item.tint-pink .ico{color:#e54058}.eco-item.tint-teal{background:linear-gradient(150deg,#eefbfb,#e2f6f6)}.eco-item.tint-teal .ico{color:#129a9a}

/* Architecture + features cards */
.showcase-grid{display:grid;grid-template-columns:1.25fr .85fr;gap:16px;align-items:stretch}
.arch-card{position:relative;overflow:hidden;border-radius:22px;padding:20px 22px 18px;color:#fff;background:radial-gradient(circle at 72% 85%,rgba(44,123,243,.42),transparent 40%),linear-gradient(135deg,#0f347c 0%,#0a296b 48%,#061a45 100%);box-shadow:0 22px 48px rgba(10,42,104,.24);display:grid;grid-template-columns:.92fr 1.08fr;gap:14px;align-items:center;min-height:270px}
.arch-card:before{content:"";position:absolute;inset:0;background:linear-gradient(rgba(255,255,255,.035) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.035) 1px,transparent 1px);background-size:28px 28px;pointer-events:none}
.arch-copy{position:relative;z-index:2}.badge{display:inline-flex;align-items:center;gap:6px;font-size:10px;font-weight:800;letter-spacing:.03em;padding:5px 10px;border-radius:999px}.badge.blue{background:#dcebff;color:#0c4fbf}.badge.dark{background:rgba(255,255,255,.11);color:#b9dcff;border:1px solid rgba(255,255,255,.16)}
.arch-copy h2{font-size:25px;line-height:1.16;letter-spacing:-.6px;margin:12px 0 10px;color:#fff;font-weight:800}.arch-copy p{margin:0 0 14px;color:#bfd6f7;font-size:12px;line-height:1.65;max-width:310px}
.arch-list{list-style:none;padding:0;margin:0;display:grid;gap:8px;font-size:11.5px;font-weight:700;color:#e7f2ff}.arch-list li{display:flex;align-items:center;gap:8px}.arch-list i{width:18px;height:18px;border-radius:50%;background:#18c98a;color:#fff;display:grid;place-items:center;font-size:10px;box-shadow:0 0 0 4px rgba(24,201,138,.13)}
.arch-diagram-v2{position:relative;z-index:2;padding:6px 0 0}
.arch-platform{position:relative;z-index:2;width:max-content;max-width:100%;margin:0 auto 10px;display:flex;align-items:center;gap:6px;background:linear-gradient(180deg,#3488ff,#1464e6);border:1px solid rgba(255,255,255,.35);box-shadow:0 10px 24px rgba(8,25,78,.35);border-radius:999px;padding:7px 15px;font-size:11px;font-weight:800;color:#fff}
.arch-platform i{font-size:12px}
.arch-connector{height:14px;position:relative;margin:0 8%;border-left:1px dashed rgba(160,204,255,.55);border-right:1px dashed rgba(160,204,255,.55);border-bottom:1px dashed rgba(160,204,255,.55);border-radius:0 0 10px 10px;margin-bottom:6px;margin-top:-2px}
.arch-nodes{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:5px}
.arch-node{text-align:center;position:relative}.arch-node .box{border-radius:8px;padding:7px 3px;min-height:47px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:3px;font-size:7.5px;font-weight:800;color:#fff;line-height:1.15;box-shadow:0 6px 14px rgba(4,18,54,.28)}.arch-node .box i{font-size:11px}.arch-node .box.c0{background:linear-gradient(160deg,#2f86ff,#1764e8)}.arch-node .box.c1{background:linear-gradient(160deg,#ff9a3d,#f06c16)}.arch-node .box.c2{background:linear-gradient(160deg,#2dcc85,#14a064)}.arch-node .box.c3{background:linear-gradient(160deg,#9870f7,#7250dd)}.arch-node .box.c4{background:linear-gradient(160deg,#ff5c74,#e33350)}.arch-node .box.c5{background:linear-gradient(160deg,#2dc8c8,#129898)}
.arch-node .db{margin:8px auto 0;width:34px}.arch-node .disc{width:34px;height:13px;border-radius:50%;background:linear-gradient(180deg,rgba(255,255,255,.75),rgba(160,205,255,.25));border:1px solid rgba(205,231,255,.6);box-shadow:0 0 12px rgba(73,159,255,.45)}.arch-node .stack{height:8px;margin:1px 4px 0;border-radius:0 0 8px 8px;border-left:1px solid rgba(188,220,255,.55);border-right:1px solid rgba(188,220,255,.55);border-bottom:1px solid rgba(188,220,255,.55);background:linear-gradient(180deg,rgba(69,148,255,.35),rgba(12,52,124,.25))}.arch-node .stack:after{content:"";display:block;height:1px;background:rgba(190,223,255,.5);margin:3px 0}
.arch-stage{height:26px;margin:5px 2% 0;border-radius:50%;background:radial-gradient(ellipse at center,rgba(79,159,255,.38),rgba(26,87,186,.12) 55%,transparent 72%);border-top:1px solid rgba(150,205,255,.35)}

.feat-card{position:relative;overflow:hidden;border-radius:22px;border:1px solid #dceafb;background:linear-gradient(140deg,#f8fbff 0%,#ecf5ff 60%,#e4f0ff 100%);padding:20px 20px;min-height:270px;box-shadow:0 16px 40px rgba(29,83,165,.08)}
.feat-copy{position:relative;z-index:2;max-width:66%}.feat-copy h2{font-size:24px;line-height:1.16;letter-spacing:-.6px;margin:12px 0 12px;color:var(--navy);font-weight:800}
.feat-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px 10px;margin:0 0 16px}.feat-grid span{display:flex;align-items:center;gap:6px;font-size:11px;font-weight:700;color:#233d64;line-height:1.25}.feat-grid i{width:22px;height:22px;border-radius:7px;background:#fff;border:1px solid #d6e6fb;color:#1767e9;display:grid;place-items:center;font-size:11px;flex-shrink:0;box-shadow:0 4px 10px rgba(22,104,232,.08)}
.feat-illus{position:absolute;right:9px;bottom:0;width:31%;min-width:170px;height:230px;pointer-events:none}
.illus-panel{position:absolute;right:8px;bottom:8px;width:145px;height:175px;background:#fff;border:1px solid #d9e7fa;border-radius:16px;box-shadow:0 18px 34px rgba(20,73,156,.16);transform:rotate(-5deg);padding:14px 13px}.illus-panel:before{content:"";position:absolute;left:0;right:0;bottom:0;height:58px;background:linear-gradient(180deg,transparent,#e8f2ff);border-radius:0 0 16px 16px}
.illus-bars{display:flex;align-items:flex-end;gap:8px;height:92px;position:relative;z-index:1;margin-top:12px}.illus-bars span{flex:1;border-radius:5px 5px 2px 2px;background:linear-gradient(180deg,#68adff,#1c69ea)}.illus-bars span:nth-child(1){height:35%}.illus-bars span:nth-child(2){height:55%}.illus-bars span:nth-child(3){height:48%}.illus-bars span:nth-child(4){height:82%}
.illus-line{position:absolute;left:14px;right:12px;bottom:26px;height:42px;z-index:2}.illus-badge{position:absolute;z-index:3;right:0;top:92px;background:linear-gradient(180deg,#3a88fa,#1667e8);color:#fff;font-size:9px;font-weight:800;padding:7px 11px;border-radius:10px;box-shadow:0 10px 20px rgba(22,103,232,.28);transform:rotate(-4deg);white-space:nowrap}.illus-arrow{position:absolute;right:22px;top:12px;z-index:4;width:36px;height:36px;border-radius:50%;background:#fff;border:1px solid #d7e6fb;color:#1c6ff0;display:grid;place-items:center;font-size:18px;box-shadow:0 10px 20px rgba(22,104,232,.16);transform:rotate(7deg)}
.plant{position:absolute;right:0;bottom:2px;width:46px;height:86px;z-index:3;opacity:.95}

/* Trust strip */
.trust-strip{display:grid;grid-template-columns:.92fr 1.08fr 1.04fr;gap:14px;align-items:stretch;margin-top:18px}
.trust-copy h2{font-size:18px;line-height:1.22;letter-spacing:-.3px;color:var(--navy);margin:0 0 5px;font-weight:800}.trust-copy p{font-size:11px;color:#61738f;margin:0 0 10px;line-height:1.5}
.industry-chips{display:flex;flex-wrap:wrap;gap:6px}.industry-chips span{font-size:9.5px;font-weight:700;color:#38557f;background:#f5f9ff;border:1px solid #d9e7f8;border-radius:8px;padding:5px 8px;display:inline-flex;align-items:center;gap:4px}.industry-chips i{color:#1b6ff1;font-size:11px}
.price-teaser{background:linear-gradient(135deg,#e9f3ff,#dcecff);border:1px solid #cfe2fb;border-radius:16px;padding:14px 16px;display:flex;align-items:center;gap:12px;justify-content:space-between;box-shadow:0 10px 24px rgba(27,83,173,.07)}
.price-teaser .pt-copy h3{font-size:16px;margin:0 0 3px;color:var(--navy);line-height:1.2;font-weight:800}.price-teaser .pt-copy p{font-size:10px;color:#5a7090;margin:0 0 9px}.price-teaser .btn{background:#fff;border:1px solid #b9d4f5;color:#145fdc;padding:8px 13px;font-size:11px;box-shadow:0 5px 12px rgba(22,80,165,.07)}
.pt-stats{display:flex;align-items:center;gap:0;flex-shrink:0}.pt-stats div{text-align:center;padding:0 10px;border-left:1px solid #c3d9f5}.pt-stats div:first-child{border-left:0;padding-left:0}.pt-stats strong{display:block;color:#0f4cbd;font-size:17px;line-height:1.1;font-weight:800}.pt-stats span{display:block;font-size:8px;color:#5f7392;font-weight:700;margin-top:2px;white-space:nowrap}.pt-stats i{color:#2c7cf3;font-size:11px;margin-bottom:2px}
.quote-teaser{position:relative;background:#fff;border:1px solid #dfe9f7;border-radius:16px;padding:14px 15px;display:flex;gap:11px;align-items:center;box-shadow:0 10px 24px rgba(26,70,140,.06);overflow:hidden}.quote-avatar{width:46px;height:46px;border-radius:50%;background:linear-gradient(145deg,#dbeaff,#2f7cf6);color:#fff;display:grid;place-items:center;font-weight:800;font-size:17px;flex-shrink:0;border:2px solid #fff;box-shadow:0 6px 14px rgba(22,104,232,.2)}.quote-body{min-width:0}.quote-body .qi{color:#2f7cf6;font-size:16px;line-height:1}.quote-body p{margin:2px 0 5px;font-size:10.5px;color:#344b6d;line-height:1.55;font-weight:500}.quote-body strong{display:block;font-size:10.5px;color:#122b55}.quote-body span{font-size:9px;color:#5a6b82}.quote-dots{position:absolute;right:12px;bottom:10px;display:flex;gap:3px}.quote-dots i{width:5px;height:5px;border-radius:50%;background:#c6d8ef}.quote-dots i:first-child{background:#1b6ff1;width:11px;border-radius:99px}

/* Sections shared */
section.block{padding:48px 0}.section-head{text-align:center;max-width:760px;margin:0 auto 26px}.section-head .eyebrow{color:var(--blue);font-weight:800;text-transform:uppercase;letter-spacing:.12em;font-size:10.5px}.section-head h2{font-size:30px;line-height:1.15;letter-spacing:-.8px;margin:7px 0 8px;color:var(--navy);font-weight:800}.section-head p{color:var(--mut);margin:0;font-size:13.5px}
.promo-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}.promo-card{background:#fff;border:1px solid var(--line);border-left:4px solid var(--blue);border-radius:14px;padding:14px 16px;box-shadow:0 8px 20px rgba(15,23,42,.04)}.promo-card h3{margin:0 0 3px;font-size:14px;color:var(--navy)}.promo-card p{margin:0 0 5px;font-size:12px;color:var(--mut)}.promo-card a{color:var(--blue);font-size:11.5px;font-weight:700}
.products-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}.product-card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:20px;display:flex;flex-direction:column;gap:8px;transition:.18s;position:relative}.product-card:hover{transform:translateY(-3px);box-shadow:0 18px 38px rgba(15,23,42,.09);border-color:#bfd4ff}.product-icon{width:46px;height:46px;border-radius:13px;display:grid;place-items:center;font-size:20px;background:var(--sky);color:var(--blue)}.product-badge{position:absolute;top:16px;right:16px;background:#eef2ff;color:#3730a3;font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.06em;padding:4px 8px;border-radius:999px}.product-card h3{margin:4px 0 0;font-size:17px;color:var(--navy)}.product-card p{margin:0;color:var(--mut);font-size:13px}.product-card .more{color:var(--blue);font-size:12px;font-weight:700;margin-top:auto}
.product-detail{background:linear-gradient(180deg,#fff,#f6f9ff);border-top:1px solid var(--line);border-bottom:1px solid var(--line)}.detail-grid{display:grid;grid-template-columns:1.08fr .92fr;gap:18px;align-items:start}.detail-box{background:#fff;border:1px solid var(--line);border-radius:18px;padding:26px;box-shadow:0 12px 28px rgba(22,70,145,.06)}.detail-box h1{margin:10px 0 10px;font-size:34px;line-height:1.1;color:var(--navy);letter-spacing:-.8px;font-weight:800}.detail-box p{color:var(--mut);margin:0 0 14px;font-size:13.5px}.detail-list{list-style:none;padding:0;margin:0;display:grid;gap:8px;font-size:12.5px;color:#334155}.detail-list i{color:var(--ok);margin-right:6px}
.cms-content{background:#fff;border:1px solid var(--line);border-radius:18px;padding:30px;box-shadow:0 12px 28px rgba(22,70,145,.05)}.cms-content h1{margin:0 0 12px;font-size:30px;color:var(--navy);line-height:1.15;font-weight:800}.prose{color:#334155;font-size:14.5px;line-height:1.75}.prose h2,.prose h3{color:var(--navy);line-height:1.25}.prose a{color:var(--blue);text-decoration:underline}.prose img{border-radius:12px}
.blueprint-section{background:#fff}.features-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}.feature{background:#fff;border:1px solid var(--line);border-radius:14px;padding:16px;box-shadow:0 8px 20px rgba(22,70,145,.04)}.feature>i{display:inline-grid;place-items:center;width:36px;height:36px;border-radius:10px;background:var(--sky);color:var(--blue);font-size:16px;margin-bottom:8px}.feature h3{margin:0 0 6px;font-size:14px;color:var(--navy)}.feature ul{list-style:none;padding:0;margin:0;display:grid;gap:5px;font-size:12px;color:#475569}.feature li i{color:var(--ok);margin-right:4px}.feature .more{display:inline-block;margin-top:7px;color:var(--blue);font-size:11px;font-weight:700}

/* Pricing */
.pricing{background:linear-gradient(180deg,#f7fbff,#eef6ff);border-top:1px solid #e0edfc;border-bottom:1px solid #dfeaf7}.pricing-toolbar{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:20px}.product-tabs{display:flex;gap:7px;flex-wrap:wrap}.product-tabs a{font-size:11.5px;font-weight:700;padding:7px 12px;border-radius:999px;border:1px solid #d5e3f6;background:#fff;color:#334155}.product-tabs a.active{background:var(--blue);color:#fff;border-color:var(--blue);box-shadow:0 6px 14px rgba(22,104,232,.22)}.billing-toggle{display:inline-flex;background:#e2eefc;border-radius:999px;padding:4px}.billing-toggle button{border:0;background:transparent;border-radius:999px;padding:7px 13px;font-weight:700;font-size:11.5px;color:#475569;cursor:pointer}.billing-toggle button.active{background:#fff;color:var(--blue);box-shadow:0 3px 10px rgba(15,23,42,.08)}
.plans-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;align-items:stretch}.plan-card{background:#fff;border:1px solid #dce8f7;border-radius:18px;padding:20px;display:flex;flex-direction:column;position:relative;box-shadow:0 10px 26px rgba(21,70,145,.06)}.plan-card.recommended{border:2px solid var(--blue);box-shadow:0 20px 44px rgba(22,104,232,.18);transform:translateY(-4px)}.plan-tag{font-size:10px;font-weight:800;color:#1767e9;text-transform:uppercase;letter-spacing:.08em}.plan-card.recommended .plan-tag:after{content:" • Rekomendasi"}.plan-card h3{font-size:20px;margin:7px 0 4px;color:var(--navy);font-weight:800}.plan-desc{color:var(--mut);font-size:12px;min-height:42px;line-height:1.45}.plan-price{font-size:27px;font-weight:800;color:var(--navy);letter-spacing:-1px;margin:12px 0 2px}.plan-price small{font-size:11px;font-weight:600;color:var(--mut);letter-spacing:0}.plan-features{list-style:none;padding:0;margin:12px 0 18px;display:grid;gap:7px;font-size:11.5px;color:#334155;line-height:1.35}.plan-features i{color:var(--ok);margin-right:5px}.plan-card .btn{width:100%;margin-top:auto}.plan-note{font-size:10.5px;color:var(--mut);margin:6px 0 0;text-align:center}
.comparison{overflow-x:auto;margin-top:22px;background:#fff;border:1px solid #dce8f7;border-radius:16px;box-shadow:0 10px 26px rgba(21,70,145,.05)}.comparison table{width:100%;border-collapse:collapse;font-size:12px;min-width:720px}.comparison th,.comparison td{padding:10px 13px;border-bottom:1px solid #e7eff9;text-align:left;vertical-align:top}.comparison th{background:#f7fbff;color:var(--navy);font-size:10.5px;text-transform:uppercase;letter-spacing:.04em}.comparison td:first-child{font-weight:700;color:var(--navy)}
.addons-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}.addon{position:relative;background:#fff;border:1px solid #dfe9f7;border-radius:14px;padding:15px;box-shadow:0 8px 20px rgba(22,70,145,.04)}.addon strong{display:block;color:var(--navy);font-size:13.5px}.addon small{color:var(--mut);font-size:11.5px}.addon .price{float:right;color:var(--blue);font-weight:800;font-size:11.5px;background:#eef6ff;border-radius:99px;padding:3px 8px}.addon-meta{margin-top:8px;font-size:10.5px;color:#5a6b82;border-top:1px dashed #e5eef9;padding-top:7px}
.empty-state{background:#fff;border:1px dashed #cbd9eb;border-radius:14px;padding:22px;text-align:center;color:var(--mut);font-size:13px}
.insights-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}.insight-card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:17px;display:flex;flex-direction:column;gap:7px;box-shadow:0 8px 20px rgba(22,70,145,.04);transition:.18s}.insight-card:hover{transform:translateY(-2px);box-shadow:0 14px 30px rgba(22,70,145,.1)}.insight-card h3{margin:0;color:var(--navy);font-size:16px;line-height:1.3}.insight-card p{margin:0;color:var(--mut);font-size:12.5px}.insight-meta{font-size:10.5px;color:#5a6b82;display:flex;gap:8px;flex-wrap:wrap}
.faq-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}.faq{background:#fff;border:1px solid var(--line);border-radius:13px;padding:15px;box-shadow:0 8px 20px rgba(22,70,145,.04)}.faq strong{display:block;color:var(--navy);margin-bottom:4px;font-size:13.5px}.faq p{margin:0;color:var(--mut);font-size:12px}
.contact-grid{display:grid;grid-template-columns:.88fr 1.12fr;gap:18px;align-items:start}.contact-card{background:#fff;border:1px solid var(--line);border-radius:18px;padding:22px;box-shadow:0 12px 28px rgba(22,70,145,.05)}.contact-card h3{margin:0 0 8px;color:var(--navy);font-size:18px}.contact-card p{color:var(--mut);font-size:13px}.form-row{display:grid;grid-template-columns:1fr 1fr;gap:12px}.contact-card label{display:block;font-size:11.5px;font-weight:700;color:#334155;margin:9px 0 4px}.contact-card input,.contact-card textarea,.contact-card select{width:100%;border:1px solid #cfdbea;border-radius:10px;padding:10px 12px;font:inherit;font-size:13px;color:var(--ink);background:#fff}.contact-card textarea{min-height:110px;resize:vertical}.alert{border-radius:12px;padding:11px 13px;font-size:12.5px;margin-bottom:12px}.alert.ok{background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46}.alert.bad{background:#fef2f2;border:1px solid #fecaca;color:#991b1b}.alert ul{margin:0;padding-left:18px}.contact-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:12px}
.cta-band{position:relative;overflow:hidden;background:radial-gradient(circle at 80% 20%,rgba(70,151,255,.35),transparent 36%),linear-gradient(135deg,#0d3277,#082252);color:#fff;border-radius:22px;padding:36px 30px;text-align:center;box-shadow:0 22px 46px rgba(10,42,104,.22)}.cta-band h2{font-size:28px;margin:0 0 8px;letter-spacing:-.5px;color:#fff}.cta-band p{color:#c7ddff;margin:0 0 18px;font-size:13px}.cta-actions{display:flex;gap:10px;justify-content:center;flex-wrap:wrap}.cta-band .btn.ghost{background:rgba(255,255,255,.08);color:#fff;border-color:rgba(255,255,255,.35)}

/* Footer */
footer.site{background:linear-gradient(180deg,#09255b,#061a42);color:#c8d8ee;padding:38px 0 16px;margin-top:44px}footer.site .cols{display:grid;grid-template-columns:1.25fr 1.05fr .72fr .72fr .72fr 1.15fr;gap:20px}footer.site h3{color:#fff;font-size:11.5px;font-weight:800;margin:0 0 11px;letter-spacing:.03em}footer.site a,footer.site p{display:block;color:#a9bfdc;font-size:11.5px;margin:5px 0;line-height:1.35}footer.site .cols a:not(.brand){display:flex;align-items:center;min-height:24px;margin:2px 0}footer.site a:hover{color:#fff}footer.site .brand{color:#fff;font-size:20px}footer.site .brand small{color:#a9c3e6}footer.site .brand svg{width:40px;height:40px}footer.site .f-desc{max-width:210px;margin-top:10px;font-size:10.5px;color:#9db5d6}
.f-products{display:grid;grid-template-columns:1fr 1fr;gap:4px 12px}.social-row{display:flex;gap:7px;margin-top:10px}.social-row a{width:28px;height:28px;border-radius:50%;background:rgba(255,255,255,.09);border:1px solid rgba(255,255,255,.12);display:grid;place-items:center;margin:0;color:#d8e7ff;font-size:12px}.social-row a:hover{background:var(--blue)}
.newsletter{margin-top:9px}.newsletter form{display:flex;align-items:center;background:rgba(255,255,255,.09);border:1px solid rgba(255,255,255,.15);border-radius:999px;padding:3px;max-width:260px}.newsletter input{flex:1;min-width:0;background:transparent;border:0;color:#fff;padding:8px 12px;font:inherit;font-size:11px;outline:0}.newsletter input::placeholder{color:#93aacb}.newsletter button{width:32px;height:32px;border-radius:50%;border:0;background:var(--blue);color:#fff;display:grid;place-items:center;cursor:pointer;flex-shrink:0}.newsletter .alert{font-size:10.5px;padding:7px 9px;margin:8px 0 0;max-width:260px}.footer-bottom{border-top:1px solid rgba(255,255,255,.11);margin-top:26px;padding-top:13px;display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;color:#8ea7c8;font-size:10.5px}.footer-bottom .legal{display:flex;gap:16px;flex-wrap:wrap}.footer-bottom a:hover{color:#fff}
.wa-float{position:fixed;right:20px;bottom:20px;z-index:70;width:52px;height:52px;border-radius:50%;background:linear-gradient(180deg,#2c84ff,#1263e3);color:#fff;display:grid;place-items:center;font-size:22px;box-shadow:0 12px 26px rgba(18,91,220,.38);border:3px solid #fff}.wa-float:hover{transform:translateY(-2px)}

/* Responsive */
@media(max-width:1460px){.scribble{right:-34px;font-size:17px;width:140px}.wrap{padding:0 20px}}
@media(max-width:1240px){.scribble{display:none}}
@media(max-width:1120px){.trust-strip{grid-template-columns:1fr 1fr}.trust-copy{grid-column:1/-1;display:flex;align-items:center;gap:16px;flex-wrap:wrap}.trust-copy p{margin:0}.nav-links{gap:0}.nav-links>a,.nav-item>a{padding:8px 9px;font-size:12px}.eco-head{font-size:14px}}
@media(max-width:980px){.nav-links{display:none;position:absolute;top:68px;left:0;right:0;background:#fff;border:1px solid var(--line);border-radius:16px;box-shadow:0 22px 46px rgba(12,38,90,.16);padding:12px;flex-direction:column;align-items:stretch;gap:2px;margin:0;z-index:90}.nav-links.open{display:flex}.nav-links>a,.nav-item>a{justify-content:space-between;padding:10px 12px}.dropdown{display:none!important}.mobile-toggle{display:grid;place-items:center;margin-left:auto}.nav-actions{margin-left:0}.nav-actions .icon-btn{display:none}.hero-grid{grid-template-columns:1fr;gap:10px}.hero-copy{text-align:left}.hero-copy p.lead{max-width:680px}.hero-visual{min-height:380px;max-width:620px;margin:4px auto 0;width:100%}.scribble{display:none}.laptop{width:80%}.phone{width:23%;max-width:145px}.eco-grid{grid-template-columns:repeat(3,1fr)}.showcase-grid{grid-template-columns:1fr}.arch-card{grid-template-columns:1fr}.arch-copy p{max-width:100%}.feat-copy{max-width:70%}.trust-strip{grid-template-columns:1fr}.trust-copy{grid-column:auto}.plans-grid{grid-template-columns:repeat(2,1fr)}.plan-card.recommended{transform:none}.products-grid,.features-grid,.insights-grid{grid-template-columns:repeat(2,1fr)}.addons-grid{grid-template-columns:repeat(2,1fr)}.detail-grid,.contact-grid{grid-template-columns:1fr}footer.site .cols{grid-template-columns:1.2fr 1fr 1fr}.newsletter{grid-column:1/-1}}
@media(max-width:640px){.wrap{padding:0 15px}.brand{font-size:18px}.brand svg{width:36px;height:36px}.brand small{font-size:8px}.nav{min-height:64px}.nav-actions .btn.ghost{display:none}.nav-actions .btn{padding:9px 13px;font-size:12px}.hero{padding:26px 0 20px}.hero-copy h1{font-size:36px;letter-spacing:-1.3px;margin-bottom:12px}.hero-copy p.lead{font-size:13.5px;line-height:1.65}.hero-checks{grid-template-columns:1fr;font-size:11.5px;gap:6px;margin-bottom:16px}.hero-actions .btn{padding:11px 15px;font-size:12.5px}.hero-visual{min-height:300px}.laptop{top:18px;width:86%}.phone{width:27%;max-width:118px;left:2%;bottom:2px}.illus-note{font-size:8px;right:4%}.eco-card-wrap{padding:14px 12px}.eco-head{font-size:12px;white-space:normal;text-align:center}.eco-grid{grid-template-columns:repeat(2,1fr)}.showcase-grid{margin-bottom:8px}.arch-card,.feat-card{padding:19px 16px;border-radius:18px}.arch-copy h2{font-size:22px}.arch-nodes{grid-template-columns:repeat(3,1fr);gap:8px}.arch-connector{display:none}.feat-copy{max-width:100%}.feat-illus{display:none}.feat-grid{grid-template-columns:1fr 1fr}.price-teaser{flex-direction:column;align-items:flex-start}.pt-stats{padding-top:8px}.trust-copy{display:block}.quote-teaser{align-items:flex-start}.section-head h2{font-size:24px}section.block{padding:34px 0}.plans-grid,.products-grid,.features-grid,.addons-grid,.faq-grid,.insights-grid,.promo-grid{grid-template-columns:1fr}.form-row{grid-template-columns:1fr}.cta-band{padding:28px 18px}.cta-band h2{font-size:23px}footer.site .cols{grid-template-columns:1fr 1fr;gap:18px}.footer-bottom{flex-direction:column}.wa-float{width:46px;height:46px;font-size:19px;right:14px;bottom:14px}}
.custom-block{border-radius:22px;padding:28px 30px;margin-bottom:16px;border:1px solid var(--line);background:#fff;box-shadow:0 14px 32px rgba(22,70,145,.06)}
.custom-block h2{font-size:25px;line-height:1.2;margin:0 0 10px;font-weight:800;color:inherit}
.custom-block .custom-body{font-size:13px;line-height:1.7;color:inherit}.custom-block .custom-body p{margin:0 0 10px}.custom-block .custom-body img{max-width:100%;height:auto;border-radius:12px}
.custom-block.style-tint{background:linear-gradient(135deg,#eef6ff,#dcecff);border-color:#cfe2fb}
.custom-block.style-dark{background:radial-gradient(circle at 85% 20%,rgba(60,142,255,.32),transparent 35%),linear-gradient(140deg,#0f347c,#071d4a);color:#fff;border-color:transparent}
.custom-block.style-dark h2{color:#fff}.custom-block.style-dark .custom-body{color:#dbeafe}
.custom-block.align-center{text-align:center}.custom-block.align-center .custom-body{margin-left:auto;margin-right:auto;max-width:820px}

/* === Revamp v2.62: editorial forest palette, local display fonts, refined depth === */
@font-face{font-family:"Manrope";font-style:normal;font-weight:400;font-display:swap;src:url("/app-assets/fonts/manrope-latin-400-normal.woff2") format("woff2")}
@font-face{font-family:"Manrope";font-style:normal;font-weight:500;font-display:swap;src:url("/app-assets/fonts/manrope-latin-500-normal.woff2") format("woff2")}
@font-face{font-family:"Manrope";font-style:normal;font-weight:600;font-display:swap;src:url("/app-assets/fonts/manrope-latin-600-normal.woff2") format("woff2")}
@font-face{font-family:"Manrope";font-style:normal;font-weight:700;font-display:swap;src:url("/app-assets/fonts/manrope-latin-700-normal.woff2") format("woff2")}
@font-face{font-family:"Plus Jakarta Sans";font-style:normal;font-weight:600;font-display:swap;src:url("/app-assets/fonts/plus-jakarta-sans-latin-600-normal.woff2") format("woff2")}
@font-face{font-family:"Plus Jakarta Sans";font-style:normal;font-weight:700;font-display:swap;src:url("/app-assets/fonts/plus-jakarta-sans-latin-700-normal.woff2") format("woff2")}
@font-face{font-family:"Plus Jakarta Sans";font-style:normal;font-weight:800;font-display:swap;src:url("/app-assets/fonts/plus-jakarta-sans-latin-800-normal.woff2") format("woff2")}
:root{--navy:#12261f;--navy2:#1a3a30;--blue:#1f6f5c;--blue2:#2f8a72;--sky:#edf4f0;--sky2:#e2eee8;--ink:#15231e;--mut:#5c6f67;--line:#dbe5e0;--white:#fff;--ok:#1e8a5f;--radius:22px;--canvas:#f7f6f2;--paper:#fffdf9;--gold:#b98a3e;--shadow:0 18px 44px rgba(18,44,35,.09)}
html{scroll-behavior:smooth}
body{font-family:"Manrope","Segoe UI",system-ui,-apple-system,sans-serif;background:var(--canvas);color:var(--ink);-webkit-font-smoothing:antialiased;text-rendering:optimizeLegibility}
h1,h2,h3,.brand,.btn,.head h2,.hero-copy h1{font-family:"Plus Jakarta Sans","Manrope","Segoe UI",sans-serif}
::selection{background:var(--blue);color:#fff}
:focus-visible{outline:2px solid var(--blue);outline-offset:3px;border-radius:8px}
.wrap{max-width:1280px;padding:0 28px}
header.site{background:rgba(247,246,242,.88);backdrop-filter:blur(18px) saturate(140%);-webkit-backdrop-filter:blur(18px) saturate(140%);border-bottom:1px solid rgba(18,38,31,.08)}
.nav{min-height:74px}
.brand{color:var(--navy);letter-spacing:-.3px}
.brand small{color:var(--mut);letter-spacing:.02em}
.nav-links{color:#33453e;font-weight:600;gap:2px}
.nav-links>a,.nav-item>a{padding:10px 14px;border-radius:10px}
.nav-links>a:hover,.nav-item>a:hover{color:var(--blue);background:rgba(31,111,92,.08)}
.nav-links>a.active{background:var(--navy);color:#fff;box-shadow:0 8px 18px rgba(18,38,31,.18)}
.nav-actions .btn.primary{background:var(--navy);box-shadow:0 8px 18px rgba(18,38,31,.2);border-radius:12px}
.nav-actions .btn.primary:hover{background:var(--blue)}
.dropdown{border-radius:16px;box-shadow:var(--shadow);border-color:rgba(18,38,31,.08)}
.btn{border-radius:12px;font-weight:700;letter-spacing:-.1px;transition:transform .2s cubic-bezier(.2,.7,.2,1),box-shadow .2s,background .2s,color .2s,border-color .2s}
.btn:active{transform:scale(.98)}
.btn.primary{background:var(--navy);box-shadow:0 12px 26px rgba(18,38,31,.22)}
.btn.primary:hover{background:var(--blue);transform:translateY(-2px);box-shadow:0 16px 32px rgba(31,111,92,.26)}
.btn.ghost{background:transparent;border:1px solid rgba(18,38,31,.18);color:var(--navy)}
.btn.ghost:hover{background:rgba(31,111,92,.07);border-color:var(--blue);color:var(--blue)}
.btn.soft{background:var(--sky);color:var(--blue)}
.hero{background:radial-gradient(900px 520px at 84% 12%,rgba(31,111,92,.14),transparent 60%),radial-gradient(700px 480px at 8% 86%,rgba(185,138,62,.12),transparent 64%),linear-gradient(180deg,#f9f8f4,#f2f0ea);padding:56px 0 44px}
.hero:before{background:linear-gradient(rgba(18,38,31,.035) 1px,transparent 1px),linear-gradient(90deg,rgba(18,38,31,.035) 1px,transparent 1px);background-size:44px 44px;-webkit-mask-image:linear-gradient(180deg,#000,transparent 78%);mask-image:linear-gradient(180deg,#000,transparent 78%)}
.hero:after{border-color:rgba(255,253,249,.75);box-shadow:0 0 0 46px rgba(31,111,92,.05)}
.hero-grid{min-height:480px;gap:28px}
.hero-copy .eyebrow{background:rgba(255,253,249,.8);border-color:rgba(31,111,92,.2);color:var(--blue);border-radius:9px;letter-spacing:.1em;padding:7px 12px}
.hero-copy h1{font-size:clamp(40px,4.4vw,64px);letter-spacing:-.045em;line-height:1.02;color:var(--navy);text-wrap:balance;margin-bottom:18px}
.hero-copy h1 .accent{color:var(--blue);background:none;-webkit-text-fill-color:currentColor}
.hero-copy p.lead{font-size:15px;color:#465a51;line-height:1.7;max-width:560px;text-wrap:pretty}
.hero-checks{color:#2a3f36;font-weight:600;font-size:12.5px}
.hero-checks i{background:var(--paper);border-color:rgba(31,111,92,.18);color:var(--blue)}
.hero-visual .bg-tile{background:rgba(255,253,249,.6);border-color:rgba(255,255,255,.8);box-shadow:var(--shadow)}
.hero-visual .halo{background:radial-gradient(circle,rgba(255,253,249,.95) 0,rgba(226,238,232,.65) 46%,transparent 72%)}
.laptop-screen{background:linear-gradient(145deg,#1c2b25,#0a120f);box-shadow:0 28px 50px rgba(18,38,31,.25)}
.screen-inner{background:#fbfaf6}
.lap-side{background:linear-gradient(180deg,#1b3a30,#0e211b)}
.eco-card-wrap{background:var(--paper);border-color:rgba(18,38,31,.08);box-shadow:var(--shadow);border-radius:24px}
.eco-head{color:var(--navy);font-family:"Plus Jakarta Sans",sans-serif;letter-spacing:-.3px}
.eco-sub{color:var(--mut)}
.eco-item{border-color:rgba(18,38,31,.06);border-radius:16px}
.eco-item:hover{box-shadow:0 16px 30px rgba(18,44,35,.12);transform:translateY(-3px)}
.arch-card{background:radial-gradient(circle at 76% 20%,rgba(47,138,114,.4),transparent 42%),linear-gradient(135deg,#173a2f,#0e241d 58%,#081410);box-shadow:var(--shadow)}
.arch-platform{background:linear-gradient(180deg,#e8d7b3,#c9a45e);color:#2a1f0c;border-color:rgba(255,255,255,.35);box-shadow:0 10px 22px rgba(8,20,16,.3)}
.arch-node .box.c0{background:linear-gradient(160deg,#2f8a72,#1f6f5c)}
.arch-node .box.c1{background:linear-gradient(160deg,#d49a45,#b97a2a)}
.arch-node .box.c2{background:linear-gradient(160deg,#3f9c82,#226e5b)}
.arch-node .box.c3{background:linear-gradient(160deg,#77937f,#4f6c5b)}
.arch-node .box.c4{background:linear-gradient(160deg,#c98a62,#a65f39)}
.arch-node .box.c5{background:linear-gradient(160deg,#6ea79d,#3c7469)}
.feat-card{background:linear-gradient(140deg,#fffdf9,#f1f5f0);border-color:rgba(18,38,31,.08);box-shadow:var(--shadow)}
.section-head h2,.head h2{font-family:"Plus Jakarta Sans",sans-serif;letter-spacing:-.035em;color:var(--navy);text-wrap:balance}
.section-head p,.head p{color:var(--mut)}
section.block{padding:72px 0}
.plan-card,.plan{border-color:rgba(18,38,31,.09);background:var(--paper);box-shadow:0 12px 28px rgba(18,44,35,.05);border-radius:20px;transition:transform .22s,box-shadow .22s}
.plan-card:hover,.plan:hover{transform:translateY(-5px);box-shadow:0 22px 44px rgba(18,44,35,.12)}
.plan-card.recommended,.plan.recommended{border:2px solid var(--blue);box-shadow:0 24px 48px rgba(31,111,92,.18)}
.plan-tag,.tag{color:var(--blue)}
.comparison,.compare{border-color:rgba(18,38,31,.09);background:var(--paper);border-radius:18px}
.cta-band{background:radial-gradient(circle at 78% 18%,rgba(47,138,114,.38),transparent 38%),linear-gradient(140deg,#173a2f,#0b1f18);box-shadow:0 28px 56px rgba(18,38,31,.22);border-radius:28px}
.cta-band p{color:#cfe5dc}
footer.site{background:linear-gradient(180deg,#11281f,#0a1813);color:#c7d7cf}
footer.site a,footer.site p{color:#a7bdb3}
footer.site h3{color:#fff}
.wa-float,.wa{background:var(--navy);box-shadow:0 14px 28px rgba(18,38,31,.28);border-color:var(--paper)}
.faq,.faq-item,.post,.addon,.info-card,.trust-card,.contact-card,.custom-block{border-color:rgba(18,38,31,.09);background:var(--paper)}
@media(max-width:640px){section.block{padding:46px 0}.wrap{padding:0 18px}}
@media(prefers-reduced-motion:reduce){*,*:before,*:after{animation-duration:.001ms!important;animation-iteration-count:1!important;transition-duration:.001ms!important;scroll-behavior:auto!important}}
@if($brandCustom):root{--blue:{{ $brandPrimary }};--blue2:{{ $brandAccent }};--navy:{{ $brandSecondary }};--navy2:{{ $brandPrimary }}} .btn.primary{background:linear-gradient(180deg,{{ $brandAccent }},{{ $brandPrimary }})} .brand img{height:42px;width:auto;object-fit:contain;border-radius:8px}@endif
</style>
@if(!empty($landingCss))<style id="landing-custom-css">{!! $landingCss !!}</style>@endif
</head>
<body>

{{-- Logo cloud SAAS CORE (inline agar tajam & tanpa request tambahan) --}}
<svg class="sprite" aria-hidden="true" focusable="false">
  <defs>
    <linearGradient id="saasLogoGrad" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="#43a2ff"/><stop offset="1" stop-color="#1263e3"/>
    </linearGradient>
  </defs>
</svg>

<header class="site">
  <div class="wrap nav">
    <a class="brand" href="{{ route('home') }}">
      @if($brandLogo)<img src="{{ $brandLogo }}" alt="{{ $siteName }}">@else<svg viewBox="0 0 48 48" aria-hidden="true"><path fill="url(#saasLogoGrad)" d="M14.5 39.5h22a8 8 0 0 0 1.8-15.8A12.8 12.8 0 0 0 13.6 20 9.8 9.8 0 0 0 14.5 39.5Z"/><path fill="#fff" d="M17 30.6 20.4 21h3l1.7 4.7 1.7-4.7h3.1l3.4 9.6h-3l-1.8-5.4-1.9 5.4h-2.5l-1.9-5.4-1.7 5.4Z"/><circle cx="24" cy="17" r="2.4" fill="#fff" opacity=".9"/></svg>@endif
      <span>{{ $siteName }}<small>One Platform. Six Solutions.</small></span>
    </a>

    <button class="mobile-toggle" type="button" id="navToggle" aria-label="Menu navigasi" aria-expanded="false"><i class="bi bi-list"></i></button>

    <nav class="nav-links" id="navLinks" aria-label="Navigasi utama">
      @if($mainMenuItems->isNotEmpty())
        @foreach($mainMenuItems as $item)
          <a href="{{ $item->url }}" @if($item->target === '_blank') target="_blank" rel="noopener" @endif>{{ $item->label }}</a>
        @endforeach
      @else
        <a class="active" href="{{ route('home') }}">Beranda</a>
        <div class="nav-item">
          <a href="{{ route('saas.products') }}">Produk <i class="bi bi-chevron-down caret"></i></a>
          <div class="dropdown">
            @foreach($showcaseProducts->take(6) as $p)
              <a href="{{ route('saas.product', ['slug' => $p->slug]) }}"><i class="bi {{ $p->icon && str_starts_with($p->icon, 'bi-') ? $p->icon : 'bi-grid-1x2' }}"></i>{{ $p->name }}</a>
            @endforeach
            <a href="{{ route('saas.products') }}"><i class="bi bi-grid-3x3-gap"></i>Semua Produk</a>
          </div>
        </div>
        <div class="nav-item">
          <a href="{{ route('saas.page', ['slug' => 'fitur']) }}">Fitur <i class="bi bi-chevron-down caret"></i></a>
          <div class="dropdown">
            <a href="{{ route('saas.page', ['slug' => 'fitur']) }}"><i class="bi bi-stars"></i>Blueprint Fitur</a>
            <a href="#harga"><i class="bi bi-tags"></i>Paket &amp; Harga</a>
            <a href="#addons"><i class="bi bi-puzzle"></i>Add-on</a>
            <a href="#faq"><i class="bi bi-patch-question"></i>FAQ</a>
          </div>
        </div>
        <div class="nav-item">
          <a href="{{ route('saas.page', ['slug' => 'solusi']) }}">Solusi <i class="bi bi-chevron-down caret"></i></a>
          <div class="dropdown">
            @foreach($ecoProducts as $p)
              @php $pt = $productSubtitles[$p->slug] ?? 'Solusi Bisnis'; @endphp
              <a href="{{ route('saas.product', ['slug' => $p->slug]) }}"><i class="bi {{ $productIcons[$p->slug] ?? 'bi-grid' }}"></i>{{ $p->name }} <span style="color:#7b8da6;font-weight:500">· {{ $pt }}</span></a>
            @endforeach
          </div>
        </div>
        <a href="{{ route('saas.pricing') }}">Harga</a>
        <div class="nav-item">
          <a href="/docs">Dokumentasi <i class="bi bi-chevron-down caret"></i></a>
          <div class="dropdown">
            <a href="/docs"><i class="bi bi-book"></i>Panduan Lengkap</a>
            <a href="/docs/api"><i class="bi bi-braces"></i>Dokumentasi API</a>
            <a href="{{ route('saas.insights') }}"><i class="bi bi-journal-text"></i>Wawasan &amp; Artikel</a>
          </div>
        </div>
        <div class="nav-item">
          <a href="{{ route('saas.page', ['slug' => 'tentang']) }}">Tentang <i class="bi bi-chevron-down caret"></i></a>
          <div class="dropdown">
            <a href="{{ route('saas.page', ['slug' => 'tentang']) }}"><i class="bi bi-building"></i>Tentang Kami</a>
            <a href="{{ route('saas.page', ['slug' => 'kontak']) }}"><i class="bi bi-chat-dots"></i>Kontak</a>
          </div>
        </div>
      @endif
    </nav>

    <div class="nav-actions">
      <button class="icon-btn" type="button" id="searchToggle" aria-label="Cari di situs" aria-expanded="false"><i class="bi bi-search"></i></button>
      <a class="btn ghost" href="/login">Login</a>
      <a class="btn primary" href="/daftar">Mulai Gratis <i class="bi bi-arrow-right"></i></a>
    </div>
  </div>
  <div class="header-search" id="headerSearch">
    <div class="wrap">
      <form method="GET" action="{{ route('saas.insights') }}" role="search">
        <input type="search" name="q" placeholder="Cari artikel, panduan, atau informasi produk..." aria-label="Kata kunci pencarian">
        <button type="submit">Cari</button>
      </form>
    </div>
  </div>
</header>

<main id="main">
@if($mode === 'home')
<section class="hero" data-landing-section="hero">
  <div class="wrap">
    <div class="hero-grid">
      <div class="hero-copy">
        <span class="eyebrow"><i class="bi bi-stars"></i> {{ $landing['badge'] }}</span>
        <h1>
          <span>{{ $titlePart1 }}</span>
          @if($titlePart2)<span class="accent">{{ $titlePart2 }}</span>@endif
        </h1>
        <p class="lead">{{ $landing['subtitle'] }}</p>
        <div class="hero-checks">
          @foreach($cmsContent['checks'] as $check)
          <span><i class="bi {{ $check['icon'] }}"></i> {{ $check['text'] }}</span>
          @endforeach
        </div>
        <div class="hero-actions">
          <a class="btn primary lg" href="/daftar"><i class="bi bi-rocket-takeoff"></i> {{ $landing['cta_primary'] }} <i class="bi bi-arrow-right"></i></a>
          <a class="btn ghost lg" href="/login"><i class="bi bi-play-circle"></i> {{ $landing['cta_secondary'] }}</a>
        </div>
      </div>

      <div class="hero-visual" aria-label="Ilustrasi dashboard {{ $siteName }} di laptop dan aplikasi POS di ponsel">
        <div class="halo"></div>
        <div class="bg-tile t1"></div>
        <div class="bg-tile t2"></div>

        <div class="laptop">
          <div class="laptop-screen">
            <div class="screen-inner">
              <aside class="lap-side">
                <div class="lap-brand"><i class="bi bi-clouds-fill"></i> {{ $siteName }}</div>
                <div class="lap-menu active"><i class="bi bi-grid-1x2-fill"></i> Dashboard</div>
                <div class="lap-menu"><i class="bi bi-buildings"></i> Tenant</div>
                <div class="lap-menu"><i class="bi bi-credit-card-2-front"></i> Subscription</div>
                <div class="lap-menu"><i class="bi bi-receipt"></i> Billing</div>
                <div class="lap-menu"><i class="bi bi-bar-chart"></i> Reports</div>
                <div class="lap-menu"><i class="bi bi-gear"></i> Settings</div>
              </aside>
              <div class="lap-main">
                <div class="lap-top"><strong>Dashboard</strong><span>Last 30 Days</span></div>
                <div class="lap-kpis">
                  <div class="lap-kpi"><small>Total Tenant</small><b>1,248</b><em>↗ 12.5%</em></div>
                  <div class="lap-kpi"><small>Total Transaksi</small><b>Rp 2.8 M</b><em>↗ 18.7%</em></div>
                  <div class="lap-kpi"><small>Total Pendapatan</small><b>Rp 560 jt</b><em>↗ 20.1%</em></div>
                </div>
                <div class="lap-grid">
                  <div class="lap-chart">
                    <div class="ct"><span style="background:none;color:#5f7391;padding:0">Pertumbuhan Bisnis</span><span>↗ 24.6%</span></div>
                    <svg viewBox="0 0 200 70" preserveAspectRatio="none" aria-hidden="true">
                      <defs><linearGradient id="lapArea" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#3b8cf6" stop-opacity=".35"/><stop offset="1" stop-color="#3b8cf6" stop-opacity="0"/></linearGradient></defs>
                      <path d="M0 58 L18 50 L36 54 L54 42 L72 46 L90 34 L108 38 L126 25 L144 30 L162 18 L180 24 L200 10 L200 70 L0 70 Z" fill="url(#lapArea)"/>
                      <path d="M0 58 L18 50 L36 54 L54 42 L72 46 L90 34 L108 38 L126 25 L144 30 L162 18 L180 24 L200 10" fill="none" stroke="#2b7bf3" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                      <circle cx="162" cy="18" r="2.6" fill="#fff" stroke="#2b7bf3" stroke-width="1.6"/>
                    </svg>
                  </div>
                  <div class="lap-status">
                    <b>Status Sistem</b>
                    <span><i class="bi bi-check-circle-fill"></i> Semua Sistem Normal</span>
                    <span><i class="bi bi-check-circle-fill"></i> Database Aktif</span>
                    <span><i class="bi bi-check-circle-fill"></i> Backup Berjalan</span>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="laptop-base"></div>
        </div>

        <div class="phone" aria-hidden="true">
          <div class="phone-screen">
            <div class="phone-head">
              <span class="plogo"><i class="bi bi-clouds-fill"></i> {{ $siteName }}</span>
              <b>Kelola Bisnis<br>Lebih Mudah</b>
            </div>
            <div class="phone-apps">
              <div class="p-app"><i class="bi bi-cart3"></i>Kasir</div>
              <div class="p-app"><i class="bi bi-box-seam"></i>Produk</div>
              <div class="p-app"><i class="bi bi-graph-up-arrow"></i>Laporan</div>
              <div class="p-app"><i class="bi bi-people"></i>Pelanggan</div>
              <div class="p-app"><i class="bi bi-receipt"></i>Transaksi</div>
              <div class="p-app"><i class="bi bi-shop"></i>Outlet</div>
              <div class="p-app"><i class="bi bi-gear"></i>Pengaturan</div>
              <div class="p-app"><i class="bi bi-credit-card"></i>Pembayaran</div>
              <div class="p-app"><i class="bi bi-stars"></i>Loyalitas</div>
            </div>
            <div class="phone-foot"><i class="bi bi-house-door-fill"></i><i class="bi bi-receipt"></i><i class="bi bi-box"></i><i class="bi bi-grid"></i></div>
          </div>
        </div>

        <div class="scribble" aria-hidden="true">
          Grow Your<br>Business<br><span style="white-space:nowrap">With {{ $siteName }}</span>
          <svg viewBox="0 0 180 16" fill="none"><path d="M4 11 C40 2, 96 2, 176 8 M122 4 C140 4, 160 6, 174 9" stroke="#246fe0" stroke-width="2.6" stroke-linecap="round"/></svg>
        </div>
        <div class="illus-note">{{ $cmsVals['landing_hero_note'] }}</div>
      </div>
    </div>
  </div>
  <div class="wrap trust-line">
    <span><i class="bi bi-shield-lock-fill"></i> Isolasi Tenant</span>
    <span><i class="bi bi-diagram-3-fill"></i> Multi-Product</span>
    <span><i class="bi bi-receipt-cutoff"></i> Billing Terintegrasi</span>
    <span><i class="bi bi-cloud-check-fill"></i> Backup &amp; Restore</span>
  </div>
</section>

{{-- 6 Aplikasi Bisnis dalam Satu Ekosistem --}}
<section class="ecosystem" id="produk" data-landing-section="products">
  <div class="wrap">
    <div class="eco-card-wrap">
      <h2 class="eco-head">{{ $cmsVals['landing_products_title'] }}</h2>
      <div class="eco-sub">{{ $cmsVals['landing_products_subtitle'] }}</div>
      <div class="eco-grid">
        @foreach($ecoProducts as $product)
        <a class="eco-item {{ $productTints[$loop->index] ?? 'tint-blue' }}" href="{{ route('saas.product', ['slug' => $product->slug]) }}">
          <span class="ico"><i class="bi {{ $productIcons[$product->slug] ?? ($product->icon && str_starts_with($product->icon, 'bi-') ? $product->icon : 'bi-grid-1x2') }}"></i></span>
          <h3>{{ $product->name }}</h3>
          <p>{{ $productSubtitles[$product->slug] ?? \Illuminate\Support\Str::limit($product->description ?? 'Solusi bisnis', 28) }}</p>
          <span class="eco-arrow"><i class="bi bi-arrow-up-right"></i></span>
        </a>
        @endforeach
        <a class="eco-item tint-teal" href="{{ route('saas.products') }}">
          <span class="ico"><i class="bi bi-grid-3x3-gap-fill"></i></span>
          <h3>{{ $cmsVals['landing_more_title'] }}</h3>
          <p>{{ $cmsVals['landing_more_subtitle'] }}</p>
          <span class="eco-arrow"><i class="bi bi-arrow-up-right"></i></span>
        </a>
      </div>
    </div>
  </div>
</section>

{{-- Architecture & Feature Showcase --}}
<section class="block" style="padding-top:6px" id="solusi" data-landing-section="architecture">
  <div class="wrap">
    <div class="showcase-grid">
      <div class="arch-card">
        <div class="arch-copy">
          <span class="badge dark"><i class="bi bi-shield-check"></i> {{ $cmsVals['landing_arch_badge'] }}</span>
          <h2>{{ $cmsVals['landing_arch_title'] }}</h2>
          <p>{{ $cmsVals['landing_arch_desc'] }}</p>
          <ul class="arch-list">
            @foreach($cmsContent['arch_points'] as $point)
            <li><i class="bi {{ $point['icon'] }}"></i> {{ $point['text'] }}</li>
            @endforeach
          </ul>
        </div>
        <div class="arch-diagram-v2" aria-label="Diagram isolasi database {{ $siteName }}">
          <div class="arch-platform"><i class="bi bi-clouds-fill"></i> {{ $cmsVals['landing_arch_platform'] }}</div>
          <div class="arch-connector"></div>
          <div class="arch-nodes">
            @foreach($ecoProducts as $product)
            <div class="arch-node">
              <div class="box c{{ $loop->index }}"><i class="bi {{ $productIcons[$product->slug] ?? 'bi-grid' }}"></i>{{ $product->name }}</div>
              <div class="db"><div class="disc"></div><div class="stack"></div></div>
            </div>
            @endforeach
            <div class="arch-node">
              <div class="box c5"><i class="bi bi-grid-3x3-gap"></i>{{ $cmsVals['landing_more_title'] }}</div>
              <div class="db"><div class="disc"></div><div class="stack"></div></div>
            </div>
          </div>
          <div class="arch-stage"></div>
        </div>
      </div>

      <div class="feat-card">
        <div class="feat-copy">
          <span class="badge blue"><i class="bi bi-patch-check-fill"></i> {{ $cmsVals['landing_features_badge'] }}</span>
          <h2>{{ $cmsVals['landing_features_title'] }}</h2>
          <div class="feat-grid">
            @foreach($landingFeatures as $feat)
              <span><i class="bi {{ $feat['icon'] }}"></i>{{ $feat['text'] }}</span>
            @endforeach
          </div>
          <a class="btn primary sm" href="{{ $cmsVals['landing_features_cta_url'] }}">{{ $cmsVals['landing_features_cta_label'] }} <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="feat-illus" aria-hidden="true">
          <div class="illus-panel">
            <div class="illus-bars"><span></span><span></span><span></span><span></span></div>
            <svg class="illus-line" viewBox="0 0 140 42" fill="none"><path d="M4 36 C22 28, 30 31, 44 21 C58 11, 68 23, 84 14 C98 6, 112 11, 136 4" stroke="#1d6ef0" stroke-width="2.4" stroke-linecap="round"/><circle cx="136" cy="4" r="3" fill="#fff" stroke="#1d6ef0" stroke-width="2"/></svg>
          </div>
          <div class="illus-badge">Pertumbuhan Lebih Maksimal</div>
          <div class="illus-arrow"><i class="bi bi-graph-up-arrow"></i></div>
          <svg class="plant" viewBox="0 0 46 86" fill="none" aria-hidden="true"><path d="M24 84 C22 62, 22 46, 24 28" stroke="#2a9d68" stroke-width="2.2" stroke-linecap="round"/><path d="M23 48 C10 45, 5 34, 7 24 C18 25, 24 34, 23 48Z" fill="#3bb87b"/><path d="M24 58 C37 56, 43 46, 42 36 C31 36, 25 44, 24 58Z" fill="#2aa36a"/><path d="M23 35 C12 30, 10 19, 14 11 C22 15, 25 24, 23 35Z" fill="#4ccf90"/><path d="M16 84 H34 L32 76 H18 Z" fill="#dce9f9"/></svg>
        </div>
      </div>
    </div>

    <div class="trust-strip">
      <div class="trust-copy">
        <div>
          <h2>{{ $cmsVals['landing_trust_title'] }}</h2>
          <p>{{ $cmsVals['landing_trust_desc'] }}</p>
        </div>
        <div class="industry-chips">
          @foreach($cmsContent['industries'] as $industry)
          <span><i class="bi {{ $industry['icon'] }}"></i> {{ $industry['text'] }}</span>
          @endforeach
        </div>
      </div>

      <div class="price-teaser">
        <div class="pt-copy">
          <h3>{{ $cmsVals['landing_price_teaser_title'] }}</h3>
          <p>{{ $cmsVals['landing_price_teaser_desc'] }}</p>
          <a class="btn" href="{{ route('saas.pricing') }}">{{ $cmsVals['landing_price_teaser_cta'] }} <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="pt-stats">
          <div><i class="bi bi-buildings"></i><strong>{{ $products->count() }}</strong><span>{{ $cmsVals['landing_price_stat_1_label'] }}</span></div>
          <div><i class="bi bi-box"></i><strong>{{ count($cards) }}</strong><span>{{ $cmsVals['landing_price_stat_2_label'] }}</span></div>
          <div><i class="bi bi-shield-lock"></i><strong>{{ $cmsVals['landing_price_stat_3_value'] }}</strong><span>{{ $cmsVals['landing_price_stat_3_label'] }}</span></div>
        </div>
      </div>

      <div class="quote-teaser">
        @if($trustTestimonial)
          <div class="quote-avatar">{{ strtoupper(mb_substr($trustTestimonial->name, 0, 1)) }}</div>
          <div class="quote-body">
            <span class="qi"><i class="bi bi-quote"></i></span>
            <p>{{ \Illuminate\Support\Str::limit($trustTestimonial->quote, 150) }}</p>
            <strong>{{ $trustTestimonial->name }}</strong>
            <span>{{ $trustTestimonial->role }}{{ $trustTestimonial->company ? ', '.$trustTestimonial->company : '' }}</span>
          </div>
        @else
          <div class="quote-avatar"><i class="bi bi-shield-check"></i></div>
          <div class="quote-body">
            <span class="qi"><i class="bi bi-quote"></i></span>
            <p>{{ $cmsVals['landing_quote_fallback'] }}</p>
            <strong>{{ $cmsVals['landing_quote_fallback_author'] }}</strong>
            <span>{{ $cmsVals['landing_quote_fallback_role'] }}</span>
          </div>
        @endif
        <div class="quote-dots" aria-hidden="true"><i></i><i></i><i></i></div>
      </div>
    </div>
  </div>
</section>
@else
<section class="hero" data-landing-section="hero" style="padding:34px 0 26px">
  <div class="wrap">
    @if($mode === 'product' && $selectedProduct)
      <div class="detail-grid">
        <div class="detail-box">
          <span class="badge blue"><i class="bi {{ $productIcons[$selectedProduct->slug] ?? 'bi-grid-1x2' }}"></i> {{ $selectedProduct->is_platform ? 'Platform' : 'Aplikasi Bisnis' }}</span>
          <h1>{{ $selectedProduct->name }}</h1>
          <p>{{ $blueprint?->tagline ?: $selectedProduct->description }}</p>
          @if($blueprint?->summary)<p>{{ $blueprint->summary }}</p>@endif
          <div class="hero-actions" style="margin-top:6px">
            @if(! $selectedProduct->is_platform)
            <a class="btn primary" href="{{ route('saas.pricing', ['product' => $selectedProduct->slug]) }}"><i class="bi bi-tags"></i> Lihat Harga {{ $selectedProduct->name }}</a>
            @endif
            <a class="btn ghost" href="/daftar?product={{ $selectedProduct->slug }}"><i class="bi bi-rocket-takeoff"></i> Mulai Uji Coba</a>
            <a class="btn ghost" href="{{ route('saas.page', ['slug' => 'kontak']) }}?product={{ $selectedProduct->slug }}">Konsultasi</a>
          </div>
        </div>
        <div class="detail-box">
          <h3 style="margin:0 0 10px;color:var(--navy)">Cakupan Fungsional</h3>
          @if($featureGroups->isNotEmpty())
          <ul class="detail-list">
            @foreach($featureGroups as $group)
            <li><i class="bi bi-check-circle-fill"></i> <strong>{{ $group['name'] }}</strong> — {{ $group['total'] }} fitur terdaftar</li>
            @endforeach
          </ul>
          @else
          <p style="margin:0;color:var(--mut);font-size:13px">Blueprint fitur aplikasi ini belum dipublikasikan di Product Registry.</p>
          @endif
        </div>
      </div>
    @elseif($mode === 'products')
      <div class="section-head" style="margin-bottom:18px">
        <span class="eyebrow">{{ $cmsVals['landing_products_eyebrow'] }}</span>
        <h2>{{ $cmsVals['landing_products_title'] }}</h2>
        <p>{{ $cmsVals['landing_products_subtitle'] }}</p>
      </div>
      <div class="products-grid">
        @forelse($showcaseProducts as $product)
        <a class="product-card" href="{{ route('saas.product', ['slug' => $product->slug]) }}">
          @if($product->is_platform)<span class="product-badge">Platform</span>@endif
          <span class="product-icon"><i class="bi {{ $product->icon && str_starts_with($product->icon, 'bi-') ? $product->icon : 'bi-grid-1x2' }}"></i></span>
          <h3>{{ $product->name }}</h3>
          <p>{{ \Illuminate\Support\Str::limit($product->description ?? 'Aplikasi bisnis SaaS Core dengan database tenant terisolasi.', 140) }}</p>
          <span class="more">Lihat produk <i class="bi bi-arrow-right"></i></span>
        </a>
        @empty
        <div class="empty-state" style="grid-column:1/-1">Belum ada produk yang dipublikasikan di Product Registry.</div>
        @endforelse
      </div>
    @elseif($mode === 'content' && ! $cmsPage)
      <div class="section-head" style="margin-bottom:0">
        <span class="eyebrow">{{ ucfirst($pageSlug ?: 'Informasi') }}</span>
        <h2>{{ $pageSlug === 'fitur' ? 'Fitur Lengkap '.$siteName : ($pageSlug === 'solusi' ? 'Solusi untuk Setiap Industri' : $siteName) }}</h2>
        <p>{{ $landing['subtitle'] }}</p>
      </div>
    @endif

    @if($cmsPage)
      <article class="cms-content" style="margin-top:8px">
        <span class="eyebrow" style="color:var(--blue);font-weight:800;font-size:11px;text-transform:uppercase;letter-spacing:.12em">Informasi</span>
        <h1>{{ $cmsPage->title }}</h1>
        <div class="prose">{!! $cmsPage->content !!}</div>
      </article>
    @endif
  </div>
</section>
@endif

@if($banners->isNotEmpty())
<section style="padding:18px 0 0">
  <div class="wrap promo-grid">
    @foreach($banners as $banner)
    <div class="promo-card">
      <h3>{{ $banner->title }}</h3>
      @if($banner->subtitle)<p>{{ $banner->subtitle }}</p>@endif
      @if($banner->link_url)<a href="{{ $banner->link_url }}">Selengkapnya <i class="bi bi-arrow-right"></i></a>@endif
    </div>
    @endforeach
  </div>
</section>
@endif

@if($mode === 'product' || $pageSlug === 'fitur' || ($mode === 'content' && ! $cmsPage))
<section class="block blueprint-section" id="fitur" data-landing-section="blueprint">
  <div class="wrap">
    <div class="section-head">
      <span class="eyebrow">Blueprint Fitur</span>
      <h2>Cakupan Fungsional {{ $selectedName }}</h2>
      <p>Data fitur dibaca dari Product Domain Blueprint {{ $selectedName }} di Product Registry.</p>
    </div>
    @if($featureGroups->isNotEmpty())
    <div class="features-grid">
      @foreach($featureGroups as $group)
      <div class="feature">
        <i class="bi bi-check2-square"></i>
        <h3>{{ $group['name'] }}</h3>
        <ul>
          @foreach($group['features'] as $featureName)
          <li><i class="bi bi-check2"></i>{{ $featureName }}</li>
          @endforeach
        </ul>
        @if($group['total'] > count($group['features']))
        <span class="more">+{{ $group['total'] - count($group['features']) }} fitur lain</span>
        @endif
      </div>
      @endforeach
    </div>
    @else
    <div class="empty-state">Blueprint fitur {{ $selectedName }} belum tersedia. Admin dapat menjalankan seed Product Domain Blueprint melalui panel SaaS.</div>
    @endif
  </div>
</section>
@endif

{{-- Pricing --}}
<section class="block pricing" id="harga" data-landing-section="pricing">
  <div class="wrap">
    <div class="section-head">
      <span class="eyebrow">Harga &amp; Paket</span>
      <h2>{{ $landing['pricing_title'] }}</h2>
      <p>{{ $landing['pricing_subtitle'] }} Produk terpilih: <strong>{{ $selectedName }}</strong>.</p>
    </div>
    <div class="pricing-toolbar">
      <div class="product-tabs" aria-label="Pilih produk">
        @foreach($products as $product)
        <a class="{{ $product->slug === $productSlug ? 'active' : '' }}" href="{{ route('saas.pricing', ['product' => $product->slug]) }}">{{ $product->name }}</a>
        @endforeach
      </div>
      <div class="billing-toggle" role="group" aria-label="Siklus billing">
        <button type="button" id="btnMonthly" class="active" data-action="cycle" data-cycle="monthly">Bulanan</button>
        <button type="button" id="btnYearly" data-action="cycle" data-cycle="yearly">Tahunan</button>
      </div>
    </div>
    <div class="plans-grid">
      @foreach($cards as $card)
      <div class="plan-card {{ $card['slug'] === 'pro' && ! $card['enterprise'] ? 'recommended' : '' }}">
        <span class="plan-tag">{{ $card['tag'] }}</span>
        <h3>{{ $card['level'] }}</h3>
        <p class="plan-desc">{{ $card['desc'] }}</p>
        @if($card['enterprise'])
          <div class="plan-price">Hubungi Kami</div>
          <div class="plan-note">Penawaran sesuai kebutuhan perusahaan</div>
        @else
          <div class="plan-price"><span class="price-value" data-monthly="Rp{{ number_format($card['monthly'], 0, ',', '.') }}" data-yearly="Rp{{ number_format($card['yearly'], 0, ',', '.') }}">Rp{{ number_format($card['monthly'], 0, ',', '.') }}</span><small>/<span class="cycle-label">bulan</span></small></div>
          <div class="plan-note">{{ $card['included_outlets'] }} outlet termasuk · trial {{ $card['trial_days'] }} hari</div>
        @endif
        <ul class="plan-features">
          @foreach($card['features'] as $feature)<li><i class="bi bi-check2-circle"></i>{{ $feature }}</li>@endforeach
        </ul>
        @if($card['enterprise'])
          <a class="btn ghost" href="{{ route('saas.page', ['slug' => 'kontak']) }}?product={{ $productSlug }}">Hubungi Sales</a>
        @else
          <a class="btn primary plan-cta"
             data-monthly-href="/daftar?product={{ $productSlug }}&amp;plan={{ $card['slug'] }}&amp;cycle=monthly"
             data-yearly-href="/daftar?product={{ $productSlug }}&amp;plan={{ $card['slug'] }}&amp;cycle=yearly"
             href="/daftar?product={{ $productSlug }}&amp;plan={{ $card['slug'] }}&amp;cycle=monthly">Pilih Paket <i class="bi bi-arrow-right"></i></a>
        @endif
      </div>
      @endforeach
    </div>

    <div class="comparison" id="bandingkan-paket">
      <table>
        <thead><tr><th>Perbandingan Paket</th>@foreach($cards as $card)<th>{{ $card['level'] }}</th>@endforeach</tr></thead>
        <tbody>
          <tr><td>Harga bulanan</td>@foreach($cards as $card)<td>{{ $card['enterprise'] ? 'Hubungi Kami' : 'Rp'.number_format($card['monthly'], 0, ',', '.') }}</td>@endforeach</tr>
          <tr><td>Harga tahunan</td>@foreach($cards as $card)<td>{{ $card['enterprise'] ? 'Hubungi Kami' : 'Rp'.number_format($card['yearly'], 0, ',', '.') }}</td>@endforeach</tr>
          <tr><td>Outlet termasuk</td>@foreach($cards as $card)<td>{{ $card['enterprise'] ? 'Kustom' : $card['included_outlets'] }}</td>@endforeach</tr>
          <tr><td>Pengguna per outlet</td>@foreach($cards as $card)<td>{{ $card['enterprise'] ? 'Kustom' : ($card['max_users_per_outlet'] ?? 'Tanpa batas') }}</td>@endforeach</tr>
          <tr><td>Storage</td>@foreach($cards as $card)<td>{{ $card['enterprise'] ? 'Kustom' : ($card['max_storage_mb'] ? number_format($card['max_storage_mb'], 0, ',', '.').' MB' : 'Tanpa batas') }}</td>@endforeach</tr>
          <tr><td>Kuota API / bulan</td>@foreach($cards as $card)<td>{{ $card['enterprise'] ? 'Kustom' : ($card['api_quota_monthly'] ? number_format($card['api_quota_monthly'], 0, ',', '.') : 'Tanpa batas') }}</td>@endforeach</tr>
          <tr><td>Maks transaksi / bulan</td>@foreach($cards as $card)<td>{{ $card['enterprise'] ? 'Kustom' : ($card['max_transactions_monthly'] ? number_format($card['max_transactions_monthly'], 0, ',', '.') : 'Tanpa batas') }}</td>@endforeach</tr>
          <tr><td>Trial</td>@foreach($cards as $card)<td>{{ $card['enterprise'] ? 'Sesuai kontrak' : $card['trial_days'].' hari' }}</td>@endforeach</tr>
          <tr><td>Grace period</td>@foreach($cards as $card)<td>{{ $card['enterprise'] ? 'Sesuai kontrak' : $card['grace_days'].' hari' }}</td>@endforeach</tr>
        </tbody>
      </table>
    </div>
  </div>
</section>

{{-- Add-ons --}}
<section class="block" id="addons" data-landing-section="addons">
  <div class="wrap">
    <div class="section-head">
      <span class="eyebrow">{{ $cmsVals['landing_addons_eyebrow'] }}</span>
      <h2>{{ $cmsVals['landing_addons_title'] }}</h2>
      <p>{{ $cmsVals['landing_addons_subtitle'] }}</p>
    </div>
    @if($addons->isNotEmpty())
    <div class="addons-grid">
      @foreach($addons as $addon)
      <div class="addon">
        <span class="price">{{ (int) $addon->price_monthly > 0 ? 'Rp'.number_format((int) $addon->price_monthly, 0, ',', '.').'/bln' : 'Sesuai kontrak' }}</span>
        <strong>{{ $addon->name }}</strong>
        <small>{{ $addon->description ?: $addon->feature_key }}</small>
        <div class="addon-meta">Untuk: {{ $addon->product_slug ? ($productNames[$addon->product_slug] ?? $addon->product_slug) : 'Semua produk' }}</div>
      </div>
      @endforeach
    </div>
    @else
    <div class="empty-state">Belum ada add-on aktif pada katalog billing.</div>
    @endif
  </div>
</section>

@if($posts->isNotEmpty())
<section class="block" id="wawasan" data-landing-section="insights" style="padding-top:8px">
  <div class="wrap">
    <div class="section-head">
      <span class="eyebrow">{{ $cmsVals['landing_insights_eyebrow'] }}</span>
      <h2>{{ $cmsVals['landing_insights_title'] }}</h2>
      <p>{{ $cmsVals['landing_insights_subtitle'] }}</p>
    </div>
    <div class="insights-grid">
      @foreach($posts as $post)
      <a class="insight-card" href="{{ route('saas.insight', ['slug' => $post->slug]) }}">
        <div class="insight-meta">
          @if($post->published_at)<span>{{ $post->published_at->format('d M Y') }}</span>@endif
          @if($post->category)<span>· {{ $post->category->name }}</span>@endif
        </div>
        <h3>{{ $post->title }}</h3>
        <p>{{ \Illuminate\Support\Str::limit($post->excerpt ?: strip_tags((string) $post->content), 130) }}</p>
      </a>
      @endforeach
    </div>
  </div>
</section>
@endif

@if($testimonials->count() > 1)
<section class="block" style="padding-top:8px" data-landing-section="testimonials">
  <div class="wrap">
    <div class="section-head"><span class="eyebrow">{{ $cmsVals['landing_testimonials_eyebrow'] }}</span><h2>{{ $cmsVals['landing_testimonials_title'] }}</h2></div>
    <div class="features-grid">
      @foreach($testimonials as $t)
      <div class="feature">
        <i class="bi bi-quote"></i>
        <p style="margin:0 0 8px;font-size:12.5px;color:#475569">"{{ $t->quote }}"</p>
        <strong style="font-size:12.5px;color:var(--navy)">{{ $t->name }}</strong>
        <p style="font-size:11px;margin-top:2px;color:var(--mut)">{{ $t->role }}{{ $t->company ? ' · '.$t->company : '' }}</p>
      </div>
      @endforeach
    </div>
  </div>
</section>
@endif

@if($faqs->isNotEmpty())
<section class="block" id="faq" data-landing-section="faq" style="padding-top:8px">
  <div class="wrap">
    <div class="section-head">
      <span class="eyebrow">{{ $cmsVals['landing_faq_eyebrow'] }}</span>
      <h2>{{ $cmsVals['landing_faq_title'] }}</h2>
    </div>
    <div class="faq-grid">
      @foreach($faqs as $faq)
      <div class="faq"><strong>{{ $faq->question }}</strong><p>{{ $faq->answer }}</p></div>
      @endforeach
    </div>
  </div>
</section>
@endif

@if($mode === 'contact')
<section class="block" id="kontak" data-landing-section="contact" style="padding-top:10px">
  <div class="wrap">
    <div class="section-head">
      <span class="eyebrow">Kontak</span>
      <h2>{{ $cmsVals['landing_contact_title'] }}</h2>
      <p>{{ $cmsVals['landing_contact_subtitle'] }}</p>
    </div>
    <div class="contact-grid">
      <div class="contact-card">
        <h3>{{ $cmsVals['landing_contact_info_title'] }}</h3>
        <p>{{ $cmsVals['landing_contact_info_desc'] }}</p>
        @if($contactEmail)<p><i class="bi bi-envelope"></i> <a href="mailto:{{ $contactEmail }}" style="color:var(--blue)">{{ $contactEmail }}</a></p>@endif
        @if($whatsappDigits !== '')<p><i class="bi bi-whatsapp"></i> <a href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener" style="color:var(--blue)">WhatsApp {{ $whatsappRaw }}</a></p>@endif
        <div class="contact-actions">
          <a class="btn ghost" href="{{ route('saas.pricing') }}">Lihat Harga</a>
          <a class="btn primary" href="/daftar">Mulai Uji Coba</a>
        </div>
      </div>
      <div class="contact-card">
        @if(session('success'))
        <div class="alert ok">{{ session('success') }}</div>
        @endif
        @if($errors->any())
        <div class="alert bad"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <form method="POST" action="{{ route('saas.contact.submit') }}" data-track="contact">
          @csrf
          <input type="text" name="website" value="" style="display:none" tabindex="-1" autocomplete="off" aria-hidden="true">
          <input type="hidden" name="product_slug" value="{{ request('product', $productSlug) }}">
          <div class="form-row">
            <div><label for="contact-name">Nama</label><input id="contact-name" name="name" required maxlength="150" value="{{ old('name') }}"></div>
            <div><label for="contact-email">Email</label><input id="contact-email" type="email" name="email" required maxlength="190" value="{{ old('email') }}"></div>
          </div>
          <div class="form-row">
            <div><label for="contact-phone">Telepon / WhatsApp</label><input id="contact-phone" name="phone" maxlength="40" value="{{ old('phone') }}"></div>
            <div><label for="contact-company">Perusahaan</label><input id="contact-company" name="company" maxlength="190" value="{{ old('company') }}"></div>
          </div>
          @foreach($contactFields ?? [] as $cf)
          <div style="margin-bottom:9px">
            <label for="contact-cf-{{ $cf['key'] }}">{{ $cf['label'] }}@if($cf['required']) <span style="color:#dc2626">*</span>@endif</label>
            @if($cf['type'] === 'textarea')
              <textarea id="contact-cf-{{ $cf['key'] }}" name="{{ $cf['key'] }}" maxlength="2000" placeholder="{{ $cf['placeholder'] }}" @if($cf['required']) required @endif>{{ old($cf['key']) }}</textarea>
            @elseif($cf['type'] === 'select')
              <select id="contact-cf-{{ $cf['key'] }}" name="{{ $cf['key'] }}" @if($cf['required']) required @endif>
                <option value="">— Pilih —</option>
                @foreach($cf['options'] as $opt)<option value="{{ $opt }}" @selected(old($cf['key']) === $opt)>{{ $opt }}</option>@endforeach
              </select>
            @else
              <input id="contact-cf-{{ $cf['key'] }}" type="{{ $cf['type'] }}" name="{{ $cf['key'] }}" maxlength="{{ $cf['type'] === 'tel' ? 40 : 190 }}" placeholder="{{ $cf['placeholder'] }}" value="{{ old($cf['key']) }}" @if($cf['required']) required @endif>
            @endif
          </div>
          @endforeach
          <label for="contact-message">Pesan</label>
          <textarea id="contact-message" name="message" maxlength="2000" placeholder="Kebutuhan bisnis Anda">{{ old('message') }}</textarea>
          <div class="contact-actions"><button class="btn primary" type="submit"><i class="bi bi-send"></i> Kirim Pesan</button></div>
        </form>
      </div>
    </div>
  </div>
</section>
@endif

@if(!empty($cmsContent['custom_sections']))
<section class="block custom-sections" id="section-kustom" data-landing-section="custom">
  <div class="wrap">
    @foreach($cmsContent['custom_sections'] as $customSection)
    <div class="custom-block style-{{ $customSection['style'] }} align-{{ $customSection['align'] }}">
      @if($customSection['title'] !== '')<h2>{{ $customSection['title'] }}</h2>@endif
      @if($customSection['body'] !== '')<div class="custom-body">{!! $customSection['body'] !!}</div>@endif
    </div>
    @endforeach
  </div>
</section>
@endif

<section class="block" style="padding-top:18px;padding-bottom:10px" data-landing-section="cta">
  <div class="wrap">
    <div class="cta-band">
      <h2>{{ $cmsVals['landing_cta_title'] }}</h2>
      <p>{{ $cmsVals['landing_cta_subtitle'] }}</p>
      <div class="cta-actions">
        <a class="btn primary" href="/daftar"><i class="bi bi-rocket-takeoff"></i> {{ $cmsVals['landing_cta_primary'] }}</a>
        <a class="btn ghost" href="{{ route('saas.pricing') }}">{{ $cmsVals['landing_cta_secondary'] }}</a>
        <a class="btn ghost" href="{{ route('saas.page', ['slug' => 'kontak']) }}">{{ $cmsVals['landing_cta_contact'] }}</a>
      </div>
    </div>
  </div>
</section>
</main>

<footer class="site" id="newsletter">
  <div class="wrap">
    <div class="cols">
      <div>
        <a class="brand" href="{{ route('home') }}">
          @if($brandLogo)<img src="{{ $brandLogo }}" alt="{{ $siteName }}">@else<svg viewBox="0 0 48 48" aria-hidden="true"><path fill="#2b86ff" d="M14.5 39.5h22a8 8 0 0 0 1.8-15.8A12.8 12.8 0 0 0 13.6 20 9.8 9.8 0 0 0 14.5 39.5Z"/><path fill="#fff" d="M17 30.6 20.4 21h3l1.7 4.7 1.7-4.7h3.1l3.4 9.6h-3l-1.8-5.4-1.9 5.4h-2.5l-1.9-5.4-1.7 5.4Z"/><circle cx="24" cy="17" r="2.4" fill="#fff" opacity=".9"/></svg>@endif
          <span>{{ $siteName }}<small>One Platform. Six Solutions.</small></span>
        </a>
        <p class="f-desc">{{ $cmsVals['landing_footer_description'] }}</p>
      </div>
      <div>
        <h3>{{ $cmsVals['landing_footer_products_title'] }}</h3>
        <div class="f-products">
          @foreach($ecoProducts as $p)
            <a href="{{ route('saas.product', ['slug' => $p->slug]) }}">{{ $p->name }}</a>
          @endforeach
          <a href="{{ route('saas.products') }}">{{ $cmsVals['landing_more_title'] }}</a>
        </div>
      </div>
      <div>
        <h3>{{ $cmsVals['landing_footer_company_title'] }}</h3>
        @if($footerMenuItems->isNotEmpty())
          @foreach($footerMenuItems as $item)<a href="{{ $item->url }}" @if($item->target === '_blank') target="_blank" rel="noopener" @endif>{{ $item->label }}</a>@endforeach
        @else
          <a href="{{ route('saas.page', ['slug' => 'tentang']) }}">Tentang Kami</a>
          <a href="{{ route('saas.page', ['slug' => 'kontak']) }}?topik=karier">Karier</a>
          <a href="{{ route('saas.page', ['slug' => 'kontak']) }}">Kontak</a>
        @endif
      </div>
      <div>
        <h3>{{ $cmsVals['landing_footer_support_title'] }}</h3>
        <a href="{{ route('saas.page', ['slug' => 'kontak']) }}">Pusat Bantuan</a>
        <a href="/docs">Dokumentasi</a>
        <a href="#faq">FAQ</a>
      </div>
      <div>
        <h3>{{ $cmsVals['landing_footer_social_title'] }}</h3>
        <div class="social-row">
          @if(isset($socialLinks['instagram']))<a href="{{ $socialLinks['instagram'] }}" target="_blank" rel="noopener" aria-label="Instagram"><i class="bi bi-instagram"></i></a>@endif
          @if(isset($socialLinks['facebook']))<a href="{{ $socialLinks['facebook'] }}" target="_blank" rel="noopener" aria-label="Facebook"><i class="bi bi-facebook"></i></a>@endif
          @if(isset($socialLinks['linkedin']))<a href="{{ $socialLinks['linkedin'] }}" target="_blank" rel="noopener" aria-label="LinkedIn"><i class="bi bi-linkedin"></i></a>@endif
          @if(isset($socialLinks['youtube']))<a href="{{ $socialLinks['youtube'] }}" target="_blank" rel="noopener" aria-label="YouTube"><i class="bi bi-youtube"></i></a>@endif
          @if($whatsappDigits !== '')<a href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>@endif
          @if($contactEmail)<a href="mailto:{{ $contactEmail }}" aria-label="Email"><i class="bi bi-envelope"></i></a>@endif
          @if($socialLinks === [] && $whatsappDigits === '' && ! $contactEmail)
            <a href="{{ route('saas.page', ['slug' => 'kontak']) }}" aria-label="Kontak"><i class="bi bi-chat-dots"></i></a>
            <a href="{{ route('saas.insights') }}" aria-label="Wawasan"><i class="bi bi-journal-text"></i></a>
            <a href="/docs" aria-label="Dokumentasi"><i class="bi bi-book"></i></a>
          @endif
        </div>
      </div>
      <div>
        <h3>{{ $cmsVals['landing_newsletter_title'] }}</h3>
        <p style="margin-top:-3px">{{ $cmsVals['landing_newsletter_text'] }}</p>
        <div class="newsletter">
          @if(session('newsletter_success'))<div class="alert ok">{{ session('newsletter_success') }}</div>@endif
          <form method="POST" action="{{ route('saas.newsletter.subscribe') }}" data-track="newsletter">
            @csrf
            <input type="email" name="email" placeholder="Email Anda" aria-label="Email newsletter" required value="{{ old('email') }}">
            <button type="submit" aria-label="Berlangganan newsletter"><i class="bi bi-arrow-right"></i></button>
          </form>
        </div>
      </div>
    </div>
    <div class="footer-bottom">
      <span>&copy; {{ date('Y') }} {{ $siteName }}. All rights reserved.</span>
      <div class="legal">
        <a href="/terms">Syarat &amp; Ketentuan</a>
        <a href="/privacy">Kebijakan Privasi</a>
        <a href="{{ route('saas.page', ['slug' => 'kontak']) }}">Kebijakan Keamanan</a>
      </div>
    </div>
  </div>
</footer>

<a class="wa-float" href="{{ $whatsappHref }}" @if($whatsappDigits !== '') target="_blank" rel="noopener" @endif aria-label="Hubungi {{ $siteName }}"><i class="bi bi-chat-dots-fill"></i></a>

<script nonce="{{ csp_nonce() }}">
function setCycle(mode) {
  var monthly = mode === 'monthly';
  var btnMonthly = document.getElementById('btnMonthly');
  var btnYearly = document.getElementById('btnYearly');
  if (btnMonthly) { btnMonthly.classList.toggle('active', monthly); }
  if (btnYearly) { btnYearly.classList.toggle('active', !monthly); }
  document.querySelectorAll('.price-value').forEach(function (el) {
    el.textContent = el.getAttribute(monthly ? 'data-monthly' : 'data-yearly');
  });
  document.querySelectorAll('.cycle-label').forEach(function (el) {
    el.textContent = monthly ? 'bulan' : 'tahun';
  });
  document.querySelectorAll('.plan-cta').forEach(function (el) {
    el.setAttribute('href', el.getAttribute(monthly ? 'data-monthly-href' : 'data-yearly-href'));
  });
}
(function () {
  var toggle = document.getElementById('navToggle');
  var links = document.getElementById('navLinks');
  if (toggle && links) {
    toggle.addEventListener('click', function () {
      var open = links.classList.toggle('open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }
  var searchToggle = document.getElementById('searchToggle');
  var searchBox = document.getElementById('headerSearch');
  if (searchToggle && searchBox) {
    searchToggle.addEventListener('click', function () {
      var open = searchBox.classList.toggle('open');
      searchToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open) {
        var input = searchBox.querySelector('input');
        if (input) { input.focus(); }
      }
    });
  }
})();
if ('serviceWorker' in navigator) {
  window.addEventListener('load', function () {
    navigator.serviceWorker.register('/sw.js').catch(function () {});
  });
}
(function () {
  var KEY = 'saas_attr_v1';
  function cookie(name) {
    var m = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'));
    return m ? decodeURIComponent(m[1]) : '';
  }
  function newId() {
    if (window.crypto && typeof window.crypto.randomUUID === 'function') return window.crypto.randomUUID();
    return 'v-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 12);
  }
  function read() {
    try { return JSON.parse(localStorage.getItem(KEY) || '{}') || {}; } catch (e) { return {}; }
  }
  function write(obj) {
    try { localStorage.setItem(KEY, JSON.stringify(obj)); } catch (e) {}
  }
  var vid = cookie('saas_vid') || '';
  try { vid = vid || localStorage.getItem('saas_vid') || ''; } catch (e) {}
  if (!vid) { vid = newId(); }
  try { localStorage.setItem('saas_vid', vid); } catch (e) {}
  var params = new URLSearchParams(location.search);
  var utmKeys = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];
  var attr = read();
  var hasUtm = utmKeys.some(function (k) { return params.get(k); });
  if (hasUtm) {
    utmKeys.forEach(function (k) { attr[k] = params.get(k) || ''; });
    attr.referrer = document.referrer || '';
    attr.landing_page = location.pathname;
    write(attr);
  } else if (!attr.landing_page) {
    attr.referrer = document.referrer || '';
    attr.landing_page = location.pathname;
  }
  attr.visitor_id = vid;
  function apply() {
    document.querySelectorAll('form[data-track]').forEach(function (form) {
      Object.keys(attr).forEach(function (k) {
        if ((attr[k] === '' || attr[k] === null) && k !== 'visitor_id') return;
        var input = form.querySelector('input[type="hidden"][name="' + k + '"]');
        if (!input) { input = document.createElement('input'); input.type = 'hidden'; input.name = k; form.appendChild(input); }
        input.value = attr[k];
      });
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', apply); else apply();
})();
</script>
@if(!empty($landingSectionLayout))
<script nonce="{{ csp_nonce() }}" id="landing-section-layout-script">
(function () {
  var layout = @json($landingSectionLayout);
  if (!Array.isArray(layout) || !layout.length) return;
  var footer = document.querySelector('footer.site');
  function apply() {
    layout.forEach(function (item) {
      document.querySelectorAll('[data-landing-section="' + item.key + '"]').forEach(function (el) {
        el.style.display = item.visible ? '' : 'none';
        if (footer && el.parentNode === document.body) document.body.insertBefore(el, footer);
      });
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', apply); else apply();
})();
</script>
@endif
@if(!empty($landingJsEnabled) && !empty($landingJs))<script nonce="{{ csp_nonce() }}" id="landing-custom-js">{!! $landingJs !!}</script>@endif
@include('partials.safe-ui')
</body>
</html>
