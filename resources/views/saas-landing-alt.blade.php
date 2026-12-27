@php
    $siteName = $settings['site_name'] ?? 'SAAS CORE';
    $contactEmail = $settings['contact_email'] ?? null;
    $selectedName = $selectedProduct?->name ?? $siteName;
    $productTints = ['tint-blue', 'tint-orange', 'tint-green', 'tint-purple', 'tint-pink', 'tint-teal'];
    $productIcons = [
        'pos-retail' => 'bi-cart3', 'pos-resto' => 'bi-egg-fried', 'pos-bengkel' => 'bi-car-front',
        'pos-laundry' => 'bi-basket2', 'pos-apotek' => 'bi-plus-square',
    ];
    $productSubtitles = $cmsContent['product_subtitles'];
    $ecoProducts = $products->take(5)->values();
    $trustTestimonial = $testimonials->first();
    $whatsappHref = $whatsappDigits !== '' ? 'https://wa.me/'.$whatsappDigits : route('saas.page', ['slug' => 'kontak']);
    $metaTitle = $cmsPage?->meta_title ?: ($cmsVals['landing_meta_title'] ?? $siteName);
    $metaDescription = $cmsPage?->meta_description ?: ($cmsVals['landing_meta_description'] ?? $landing['subtitle']);
    $heroTitleParts = preg_split('/\s+(?=Bisnis Tanpa Batas\.?$)/u', trim((string) $landing['title']), 2) ?: [$landing['title']];
    $titlePart1 = $heroTitleParts[0] ?? $landing['title'];
    $titlePart2 = $heroTitleParts[1] ?? null;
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
@if($brandFavicon)<link rel="icon" href="{{ $brandFavicon }}">@else<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">@endif
<link rel="manifest" href="{{ route('pwa.manifest') }}">
<meta name="theme-color" content="{{ $brandPrimary }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<link rel="apple-touch-icon" href="{{ asset('pwa/apple-touch-icon.png') }}">
<link rel="stylesheet" href="{{ asset('app-assets/vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
<script nonce="{{ csp_nonce() }}" type="application/ld+json">{!! $organizationSchema !!}</script>
<style>
:root{--bg:#ffffff;--surface:#f6f9ff;--ink:#0c234f;--mut:#5d7190;--line:#dde8f6;--blue:#1668e8;--blue2:#3b8cf6;--sky:#eaf3ff;--ok:#10a56b;--dark:#071b44}
*{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;font-family:"Segoe UI",Inter,system-ui,-apple-system,Roboto,sans-serif;color:var(--ink);background:var(--bg);line-height:1.55;overflow-x:hidden}a{color:inherit;text-decoration:none}img{max-width:100%;height:auto}.wrap{max-width:1220px;margin:0 auto;padding:0 22px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border-radius:999px;padding:11px 20px;font-size:13px;font-weight:700;border:0;cursor:pointer;line-height:1.2;transition:.18s}.btn.primary{background:linear-gradient(180deg,#2d7df5,#1461df);color:#fff;box-shadow:0 10px 22px rgba(22,104,232,.25)}.btn.primary:hover{filter:brightness(.96)}.btn.ghost{background:#fff;color:var(--ink);border:1px solid #cbdbf1}.btn.ghost:hover{border-color:var(--blue);color:var(--blue)}.btn.soft{background:var(--sky);color:var(--blue)}.btn.sm{padding:8px 14px;font-size:12px}
.brand{display:inline-flex;align-items:center;gap:9px;font-weight:800;font-size:20px;color:var(--ink);line-height:1}.brand svg{width:36px;height:36px}.brand small{display:block;font-size:9px;color:var(--mut);font-weight:600;margin-top:3px}
header.top{position:sticky;top:0;z-index:40;background:rgba(255,255,255,.94);backdrop-filter:blur(12px);border-bottom:1px solid var(--line)}.top-inner{min-height:66px;display:flex;align-items:center;gap:16px}.top-nav{display:flex;align-items:center;gap:4px;margin-left:auto;font-size:13px;font-weight:700;color:#294063}.top-nav a{padding:8px 12px;border-radius:999px}.top-nav a:hover{color:var(--blue);background:#f1f7ff}.top-nav a.active{background:var(--blue);color:#fff}.top-actions{display:flex;align-items:center;gap:8px}.mob{display:none;width:40px;height:40px;border-radius:10px;border:1px solid var(--line);background:#fff;font-size:19px;color:var(--ink)}
.hero{padding:48px 0 42px;position:relative;overflow:hidden}.hero-grid{display:grid;grid-template-columns:1.05fr .95fr;gap:34px;align-items:center}.kicker{display:inline-flex;align-items:center;gap:6px;border-radius:999px;background:#eaf3ff;color:#1564e2;font-size:11px;font-weight:800;padding:6px 11px;letter-spacing:.03em}.hero h1{font-size:clamp(34px,4.2vw,52px);line-height:1.07;letter-spacing:-1.5px;margin:15px 0 14px;font-weight:800}.hero h1 .accent{color:var(--blue);display:block}.hero .lead{font-size:15px;color:#3c5273;max-width:590px;margin:0 0 18px;line-height:1.7}.checks{display:grid;grid-template-columns:1fr 1fr;gap:8px 14px;margin:0 0 20px;font-size:12px;font-weight:700;color:#27416a}.checks span{display:flex;align-items:center;gap:7px}.checks i{color:var(--blue);background:#fff;border:1px solid #d1e1f8;border-radius:50%;padding:2px}.hero-cta{display:flex;gap:10px;flex-wrap:wrap}.hero-card{position:relative;background:linear-gradient(145deg,#eef6ff,#dcecff);border:1px solid #cfe2fb;border-radius:24px;padding:22px;box-shadow:0 24px 50px rgba(25,82,165,.13);min-height:300px;display:flex;flex-direction:column;justify-content:space-between;overflow:hidden}.hero-card:after{content:"";position:absolute;right:-60px;top:-60px;width:220px;height:220px;border-radius:50%;background:radial-gradient(circle,rgba(59,140,246,.25),transparent 70%)}.hc-top{position:relative;z-index:2;display:flex;justify-content:space-between;align-items:center;font-size:11px;font-weight:700;color:#516b90}.hc-kpis{position:relative;z-index:2;display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin:16px 0}.hc-kpi{background:#fff;border:1px solid #d9e7fa;border-radius:13px;padding:12px}.hc-kpi small{display:block;font-size:9px;color:#6a7f9d;margin-bottom:3px}.hc-kpi strong{font-size:17px;color:var(--ink)}.hc-kpi em{font-style:normal;font-size:9.5px;color:var(--ok);font-weight:700}.hc-bars{position:relative;z-index:2;display:flex;align-items:flex-end;gap:9px;height:100px;background:#fff;border:1px solid #d9e7fa;border-radius:14px;padding:14px}.hc-bars span{flex:1;border-radius:6px 6px 3px 3px;background:linear-gradient(180deg,#6aafff,#1768ea)}.hc-bars span:nth-child(1){height:34%}.hc-bars span:nth-child(2){height:52%}.hc-bars span:nth-child(3){height:44%}.hc-bars span:nth-child(4){height:70%}.hc-bars span:nth-child(5){height:62%}.hc-bars span:nth-child(6){height:88%}.hero-note{font-size:10px;color:#6a7f9d;margin-top:10px;text-align:center}
.band{background:var(--surface);border-top:1px solid var(--line);border-bottom:1px solid var(--line)}section.block{padding:46px 0}.head{text-align:center;max-width:700px;margin:0 auto 26px}.head .eyebrow{color:var(--blue);font-weight:800;text-transform:uppercase;letter-spacing:.1em;font-size:10.5px}.head h2{font-size:29px;letter-spacing:-.7px;line-height:1.18;margin:7px 0 8px;font-weight:800}.head p{color:var(--mut);font-size:13.5px;margin:0}
.eco-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}.eco-item{display:flex;align-items:center;gap:12px;background:#fff;border:1px solid var(--line);border-radius:15px;padding:14px 15px;transition:.18s}.eco-item:hover{transform:translateY(-2px);box-shadow:0 14px 28px rgba(22,70,145,.09);border-color:#bfd6f8}.eco-item .ico{width:40px;height:40px;border-radius:11px;display:grid;place-items:center;font-size:19px;flex-shrink:0;background:var(--sky);color:var(--blue)}.eco-item h3{margin:0;font-size:14px}.eco-item p{margin:2px 0 0;font-size:11px;color:var(--mut)}.eco-item .arrow{margin-left:auto;color:#7b91af}
.info-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}.info-card{border-radius:20px;padding:26px;border:1px solid var(--line);background:#fff;box-shadow:0 12px 28px rgba(22,70,145,.05)}.info-card.arch{color:#fff;background:radial-gradient(circle at 85% 20%,rgba(60,142,255,.32),transparent 35%),linear-gradient(140deg,#0f347c,#071d4a);border-color:transparent}.info-card h2{font-size:24px;line-height:1.16;margin:11px 0 9px;font-weight:800}.info-card p{font-size:12.5px;margin:0 0 12px;line-height:1.65;color:var(--mut)}.info-card.arch p{color:#c2d8f6}.info-list{list-style:none;margin:0;padding:0;display:grid;gap:8px;font-size:12px;font-weight:700}.info-list li{display:flex;gap:8px;align-items:center}.info-list i{color:var(--ok)}
.feat-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:9px 12px;margin:14px 0 18px}.feat-grid span{display:flex;align-items:center;gap:8px;font-size:12px;font-weight:700;color:#29446d}.feat-grid i{width:26px;height:26px;border-radius:8px;background:var(--sky);color:var(--blue);display:grid;place-items:center;font-size:12px;flex-shrink:0}
.trust{display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;align-items:stretch}.trust-card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:18px}.trust-card h3{font-size:16px;margin:0 0 5px}.trust-card p{font-size:11.5px;color:var(--mut);margin:0 0 9px}.chips{display:flex;flex-wrap:wrap;gap:6px}.chips span{font-size:10px;font-weight:700;border:1px solid var(--line);border-radius:8px;padding:5px 8px;display:inline-flex;gap:4px;align-items:center}.chips i{color:var(--blue)}.trust-card.price{background:linear-gradient(135deg,#e9f3ff,#dcecff);border-color:#cfe2fb}.pt-stats{display:flex;gap:10px;margin-top:12px}.pt-stats div{flex:1;text-align:center;background:rgba(255,255,255,.7);border-radius:10px;padding:8px}.pt-stats strong{display:block;color:#0f4cbd;font-size:16px}.pt-stats span{font-size:8.5px;color:#5f7392;font-weight:700}
.pricing-toolbar{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:18px}.tabs{display:flex;gap:7px;flex-wrap:wrap}.tabs a{font-size:11.5px;font-weight:700;padding:7px 12px;border:1px solid var(--line);border-radius:999px;background:#fff;color:#334155}.tabs a.active{background:var(--blue);border-color:var(--blue);color:#fff}.toggle{display:inline-flex;background:#e5effc;border-radius:999px;padding:4px}.toggle button{border:0;background:transparent;border-radius:999px;padding:7px 13px;font-size:11.5px;font-weight:700;color:#475569;cursor:pointer}.toggle button.active{background:#fff;color:var(--blue);box-shadow:0 3px 9px rgba(15,23,42,.08)}
.plans{display:grid;grid-template-columns:repeat(4,1fr);gap:14px}.plan{position:relative;display:flex;flex-direction:column;background:#fff;border:1px solid var(--line);border-radius:18px;padding:20px;box-shadow:0 10px 24px rgba(22,70,145,.05)}.plan.recommended{border:2px solid var(--blue);box-shadow:0 20px 42px rgba(22,104,232,.16)}.plan .tag{font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.07em;color:var(--blue)}.plan h3{font-size:20px;margin:7px 0 4px}.plan .desc{font-size:12px;color:var(--mut);min-height:40px;margin:0}.price{font-size:27px;font-weight:800;letter-spacing:-1px;margin:12px 0 2px}.price small{font-size:11px;color:var(--mut);font-weight:600}.plan ul{list-style:none;margin:12px 0 18px;padding:0;display:grid;gap:7px;font-size:11.5px;color:#334155}.plan ul i{color:var(--ok);margin-right:5px}.plan .btn{margin-top:auto;width:100%}.note{text-align:center;font-size:10.5px;color:var(--mut);margin-top:6px}
.compare{margin-top:20px;overflow-x:auto;background:#fff;border:1px solid var(--line);border-radius:15px}.compare table{width:100%;min-width:680px;border-collapse:collapse;font-size:12px}.compare th,.compare td{padding:10px 12px;border-bottom:1px solid #edf3fb;text-align:left}.compare th{background:#f7fbff;font-size:10.5px;text-transform:uppercase;color:#36527d}.compare td:first-child{font-weight:700}
.addons{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}.addon{background:#fff;border:1px solid var(--line);border-radius:14px;padding:15px}.addon strong{display:block;font-size:13.5px}.addon small{font-size:11.5px;color:var(--mut)}.addon .p{float:right;font-size:11px;font-weight:800;color:var(--blue);background:var(--sky);border-radius:99px;padding:3px 8px}.addon .meta{font-size:10.5px;color:#5a6b82;border-top:1px dashed #e3edf9;padding-top:7px;margin-top:8px}
.posts{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}.post{display:block;background:#fff;border:1px solid var(--line);border-radius:15px;padding:17px}.post h3{margin:0 0 6px;font-size:16px}.post p{margin:0;font-size:12.5px;color:var(--mut)}.post .meta{font-size:10.5px;color:#5a6b82;margin-bottom:6px}
.faq-list{display:grid;grid-template-columns:1fr 1fr;gap:12px}.faq{background:#fff;border:1px solid var(--line);border-radius:13px;padding:15px}.faq strong{display:block;font-size:13.5px;margin-bottom:4px}.faq p{margin:0;font-size:12px;color:var(--mut)}
.contact-grid{display:grid;grid-template-columns:.85fr 1.15fr;gap:16px}.contact-card{background:#fff;border:1px solid var(--line);border-radius:18px;padding:22px}.field-row{display:grid;grid-template-columns:1fr 1fr;gap:12px}.contact-card label{display:block;font-size:11.5px;font-weight:700;margin:9px 0 4px}.contact-card input,.contact-card textarea{width:100%;border:1px solid #cfdbea;border-radius:10px;padding:10px 12px;font:inherit;font-size:13px}.contact-card textarea{min-height:105px}.alert{border-radius:11px;padding:10px 12px;font-size:12px;margin-bottom:10px}.alert.ok{background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46}.alert.bad{background:#fef2f2;border:1px solid #fecaca;color:#991b1b}
.cta-band{border-radius:22px;padding:36px 26px;text-align:center;color:#fff;background:radial-gradient(circle at 80% 20%,rgba(70,151,255,.35),transparent 36%),linear-gradient(135deg,#0d3277,#082252)}.cta-band h2{font-size:27px;margin:0 0 8px;letter-spacing:-.5px}.cta-band p{color:#c7ddff;font-size:13px;margin:0 0 17px}.cta-actions{display:flex;justify-content:center;gap:10px;flex-wrap:wrap}.cta-band .btn.ghost{background:rgba(255,255,255,.08);color:#fff;border-color:rgba(255,255,255,.35)}
footer.site{background:#061a42;color:#c8d8ee;padding:36px 0 16px;margin-top:40px}footer .cols{display:grid;grid-template-columns:1.3fr 1fr .8fr .8fr 1fr;gap:20px}footer h3{color:#fff;font-size:11.5px;margin:0 0 10px}footer a,footer p{display:block;color:#a9bfdc;font-size:11.5px;margin:5px 0}footer .cols a:not(.brand){display:flex;align-items:center;min-height:24px;margin:2px 0}footer a:hover{color:#fff}footer .brand{color:#fff}footer .brand small{color:#a9c3e6}.fprod{display:grid;grid-template-columns:1fr 1fr;gap:3px 10px}.newsletter form{display:flex;background:rgba(255,255,255,.09);border:1px solid rgba(255,255,255,.15);border-radius:999px;padding:3px;margin-top:8px}.newsletter input{flex:1;min-width:0;background:transparent;border:0;color:#fff;padding:8px 11px;font:inherit;font-size:11px;outline:0}.newsletter input::placeholder{color:#93aacb}.newsletter button{width:31px;height:31px;border-radius:50%;border:0;background:var(--blue);color:#fff}.copy{border-top:1px solid rgba(255,255,255,.11);margin-top:24px;padding-top:12px;display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;font-size:10.5px;color:#8ea7c8}.legal{display:flex;gap:14px;flex-wrap:wrap}
.wa{position:fixed;right:18px;bottom:18px;z-index:60;width:50px;height:50px;border-radius:50%;background:linear-gradient(180deg,#2c84ff,#1263e3);color:#fff;display:grid;place-items:center;font-size:21px;border:3px solid #fff;box-shadow:0 12px 24px rgba(18,91,220,.35)}
/* Bold variant */
html[data-template="bold"] body{background:#f8fbff}html[data-template="bold"] .hero{background:radial-gradient(circle at 82% 25%,rgba(55,132,255,.35),transparent 38%),linear-gradient(135deg,#061b45,#0c3276 58%,#071d4d);color:#fff}html[data-template="bold"] .hero h1{color:#fff}html[data-template="bold"] .hero h1 .accent{color:#69b4ff}html[data-template="bold"] .hero .lead{color:#c5dcfb}html[data-template="bold"] .checks{color:#dcebff}html[data-template="bold"] .checks i{background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.22);color:#5ee0ae}html[data-template="bold"] .kicker{background:rgba(255,255,255,.11);color:#9dcbff}html[data-template="bold"] .hero .btn.ghost{background:rgba(255,255,255,.08);color:#fff;border-color:rgba(255,255,255,.35)}html[data-template="bold"] .hero-card{background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.18);box-shadow:0 24px 50px rgba(0,0,0,.25)}html[data-template="bold"] .hc-top,html[data-template="bold"] .hero-note{color:#b6d0f2}html[data-template="bold"] .hc-kpi,html[data-template="bold"] .hc-bars{background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.16)}html[data-template="bold"] .hc-kpi small{color:#a9c5e9}html[data-template="bold"] .hc-kpi strong{color:#fff}html[data-template="bold"] .eco-item{background:#fff}html[data-template="bold"] .info-card.arch{background:linear-gradient(140deg,#0b2c6b,#061a44)}
html[data-template="minimal"] .hero{background:linear-gradient(180deg,#f8fbff,#fff)}html[data-template="minimal"] .hero-card{background:#fff}html[data-template="minimal"] .info-card{border-radius:14px}html[data-template="minimal"] .plan{border-radius:14px}html[data-template="minimal"] .btn.primary{box-shadow:0 8px 18px rgba(22,104,232,.18)}
@media(max-width:1020px){.hero-grid,.info-grid,.contact-grid{grid-template-columns:1fr}.trust{grid-template-columns:1fr 1fr}.trust-card:first-child{grid-column:1/-1}.plans{grid-template-columns:repeat(2,1fr)}footer .cols{grid-template-columns:1.2fr 1fr 1fr}.top-nav{display:none;position:absolute;top:66px;left:16px;right:16px;background:#fff;border:1px solid var(--line);border-radius:14px;box-shadow:0 20px 40px rgba(12,38,90,.14);padding:10px;flex-direction:column;align-items:stretch}.top-nav.open{display:flex}.mob{display:grid;place-items:center;margin-left:auto}.top-actions{margin-left:0}.top-actions .ghost{display:none}}
@media(max-width:680px){.wrap{padding:0 15px}.hero{padding:30px 0 28px}.hero h1{font-size:33px}.hero .lead{font-size:13.5px}.checks{grid-template-columns:1fr}.eco-grid,.addons,.posts,.faq-list,.plans,.trust{grid-template-columns:1fr}.trust-card:first-child{grid-column:auto}.contact-grid,.field-row{grid-template-columns:1fr}.feature-grid,.feat-grid{grid-template-columns:1fr 1fr}.head h2{font-size:24px}section.block{padding:34px 0}.info-card{padding:20px}.cta-band{padding:28px 18px}.cta-band h2{font-size:22px}footer .cols{grid-template-columns:1fr 1fr}.hero-card{padding:16px}.hc-kpis{grid-template-columns:1fr 1fr}}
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
:root{--bg:#f7f6f2;--surface:#efece5;--ink:#15231e;--mut:#5c6f67;--line:#dbe5e0;--blue:#1f6f5c;--blue2:#2f8a72;--sky:#edf4f0;--ok:#1e8a5f;--dark:#11281f}
html{scroll-behavior:smooth}
body{font-family:"Manrope","Segoe UI",system-ui,-apple-system,sans-serif;background:var(--bg);color:var(--ink);-webkit-font-smoothing:antialiased;text-rendering:optimizeLegibility}
h1,h2,h3,.brand,.btn,.head h2{font-family:"Plus Jakarta Sans","Manrope","Segoe UI",sans-serif}
::selection{background:var(--blue);color:#fff}
:focus-visible{outline:2px solid var(--blue);outline-offset:3px;border-radius:8px}
.wrap{max-width:1220px;padding:0 26px}
header.top{background:rgba(247,246,242,.88);backdrop-filter:blur(18px) saturate(140%);-webkit-backdrop-filter:blur(18px) saturate(140%);border-bottom:1px solid rgba(18,38,31,.08)}
.top-inner{min-height:72px}
.brand{color:var(--ink);letter-spacing:-.3px}
.top-nav{color:#33453e;font-weight:600}
.top-nav a{border-radius:10px;padding:9px 13px}
.top-nav a:hover{color:var(--blue);background:rgba(31,111,92,.08)}
.top-nav a.active{background:var(--ink);color:#fff}
.btn{border-radius:12px;font-weight:700;letter-spacing:-.1px;transition:transform .2s cubic-bezier(.2,.7,.2,1),box-shadow .2s,background .2s,color .2s,border-color .2s}
.btn:active{transform:scale(.98)}
.btn.primary{background:var(--ink);box-shadow:0 12px 26px rgba(18,38,31,.22)}
.btn.primary:hover{background:var(--blue);transform:translateY(-2px);box-shadow:0 16px 32px rgba(31,111,92,.24)}
.btn.ghost{background:transparent;border:1px solid rgba(18,38,31,.18);color:var(--ink)}
.btn.ghost:hover{background:rgba(31,111,92,.07);border-color:var(--blue);color:var(--blue)}
.btn.soft{background:var(--sky);color:var(--blue)}
.hero{padding:64px 0 52px;background:radial-gradient(820px 480px at 86% 10%,rgba(31,111,92,.13),transparent 60%),radial-gradient(620px 420px at 6% 88%,rgba(185,138,62,.11),transparent 64%)}
.kicker{background:rgba(31,111,92,.1);color:var(--blue);border:1px solid rgba(31,111,92,.18);border-radius:9px;letter-spacing:.09em}
.hero h1{font-size:clamp(38px,4.6vw,58px);line-height:1.03;letter-spacing:-.045em;color:var(--ink);text-wrap:balance}
.hero h1 .accent{color:var(--blue)}
.hero .lead{color:#465a51;font-size:15px;line-height:1.7;max-width:550px;text-wrap:pretty}
.checks{color:#2a3f36;font-weight:600;font-size:12.5px}
.checks i{background:var(--paper,#fffdf9);border-color:rgba(31,111,92,.18);color:var(--blue)}
.hero-card{background:linear-gradient(145deg,#fffdf9,#eef3ee);border-color:rgba(18,38,31,.09);box-shadow:0 24px 50px rgba(18,44,35,.12);border-radius:26px}
.hero-card:after{background:radial-gradient(circle,rgba(47,138,114,.22),transparent 70%)}
.hc-kpi,.hc-bars{background:#fffdf9;border-color:rgba(18,38,31,.09)}
.hc-kpi strong{color:var(--ink)}
.hc-bars span{background:linear-gradient(180deg,#3f9c82,#1f6f5c)}
.band{background:var(--surface);border-color:rgba(18,38,31,.08)}
section.block{padding:64px 0}
.head h2{font-size:31px;letter-spacing:-.035em;color:var(--ink);text-wrap:balance}
.head .eyebrow{color:var(--blue)}
.eco-item,.info-card,.trust-card,.plan,.addon,.post,.faq,.contact-card,.custom-block{background:var(--paper,#fffdf9);border-color:rgba(18,38,31,.09);box-shadow:0 12px 28px rgba(18,44,35,.05)}
.eco-item:hover{box-shadow:0 16px 30px rgba(18,44,35,.12);transform:translateY(-3px);border-color:rgba(31,111,92,.25)}
.eco-item .ico{background:var(--sky);color:var(--blue)}
.info-card.arch{background:radial-gradient(circle at 82% 18%,rgba(47,138,114,.38),transparent 40%),linear-gradient(140deg,#173a2f,#0b1f18)}
.trust-card.price{background:linear-gradient(135deg,#fffdf9,#edf2ec);border-color:rgba(18,38,31,.09)}
.tabs a.active,.toggle button.active{color:var(--blue)}
.tabs a.active{background:var(--blue);border-color:var(--blue);color:#fff}
.plan.recommended{border:2px solid var(--blue);box-shadow:0 22px 46px rgba(31,111,92,.18)}
.plan .tag{color:var(--blue)}
.compare{background:var(--paper,#fffdf9);border-color:rgba(18,38,31,.09)}
.cta-band{background:radial-gradient(circle at 78% 18%,rgba(47,138,114,.38),transparent 38%),linear-gradient(140deg,#173a2f,#0b1f18);box-shadow:0 28px 56px rgba(18,38,31,.22)}
footer.site{background:linear-gradient(180deg,#11281f,#0a1813);color:#c7d7cf}
footer a,footer p,footer .copy{color:#a7bdb3}
footer.site h3{color:#fff}
.wa{background:var(--ink);border-color:var(--paper,#fffdf9);box-shadow:0 14px 28px rgba(18,38,31,.28)}
html[data-template="bold"] body{background:var(--ink)}
html[data-template="bold"] .hero{background:radial-gradient(circle at 82% 25%,rgba(47,138,114,.4),transparent 40%),linear-gradient(135deg,#0f241d,#173a2f 58%,#0a1813)}
html[data-template="bold"] .hero h1 .accent{color:#7fcbb8}
html[data-template="bold"] .kicker{background:rgba(255,255,255,.1);color:#b9e2d7;border-color:transparent}
html[data-template="bold"] .hero-card,html[data-template="bold"] .hc-kpi,html[data-template="bold"] .hc-bars{background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.16)}
html[data-template="bold"] .info-card.arch{background:linear-gradient(140deg,#173a2f,#0a1813)}
html[data-template="minimal"] .hero{background:linear-gradient(180deg,#f9f8f4,#f7f6f2)}
html[data-template="minimal"] .hero-card{background:var(--paper,#fffdf9)}
@media(max-width:680px){section.block{padding:44px 0}.wrap{padding:0 18px}}
@media(prefers-reduced-motion:reduce){*,*:before,*:after{animation-duration:.001ms!important;animation-iteration-count:1!important;transition-duration:.001ms!important;scroll-behavior:auto!important}}
@if($brandCustom):root{--blue:{{ $brandPrimary }};--blue2:{{ $brandAccent }};--ink:{{ $brandSecondary }};--dark:{{ $brandSecondary }}} .btn.primary{background:linear-gradient(180deg,{{ $brandAccent }},{{ $brandPrimary }})} .brand img{height:38px;width:auto;object-fit:contain;border-radius:8px}@endif
</style>
@if(!empty($landingCss))<style id="landing-custom-css">{!! $landingCss !!}</style>@endif
</head>
<body>
<header class="top">
  <div class="wrap top-inner">
    <a class="brand" href="{{ route('home') }}">
      @if($brandLogo)<img src="{{ $brandLogo }}" alt="{{ $siteName }}">@else<svg viewBox="0 0 48 48" aria-hidden="true"><path fill="#2b86ff" d="M14.5 39.5h22a8 8 0 0 0 1.8-15.8A12.8 12.8 0 0 0 13.6 20 9.8 9.8 0 0 0 14.5 39.5Z"/><path fill="#fff" d="M17 30.6 20.4 21h3l1.7 4.7 1.7-4.7h3.1l3.4 9.6h-3l-1.8-5.4-1.9 5.4h-2.5l-1.9-5.4-1.7 5.4Z"/><circle cx="24" cy="17" r="2.4" fill="#fff" opacity=".9"/></svg>@endif
      <span>{{ $siteName }}<small>One Platform. Six Solutions.</small></span>
    </a>
    <button class="mob" type="button" id="navToggle" aria-label="Menu navigasi" aria-expanded="false"><i class="bi bi-list"></i></button>
    <nav class="top-nav" id="navLinks" aria-label="Navigasi utama">
      @if($mainMenuItems->isNotEmpty())
        @foreach($mainMenuItems as $item)<a href="{{ $item->url }}" @if($item->target === '_blank') target="_blank" rel="noopener" @endif>{{ $item->label }}</a>@endforeach
      @else
        <a class="active" href="{{ route('home') }}">Beranda</a>
        <a href="{{ route('saas.products') }}">Produk</a>
        <a href="{{ route('saas.page', ['slug' => 'fitur']) }}">Fitur</a>
        <a href="{{ route('saas.pricing') }}">Harga</a>
        <a href="{{ route('saas.insights') }}">Wawasan</a>
        <a href="{{ route('saas.page', ['slug' => 'kontak']) }}">Kontak</a>
      @endif
    </nav>
    <div class="top-actions">
      <a class="btn ghost sm" href="/login">Login</a>
      <a class="btn primary sm" href="/daftar">Mulai Gratis <i class="bi bi-arrow-right"></i></a>
    </div>
  </div>
</header>

<main id="main">
@if($mode === 'home' || $mode === 'pricing')
<section class="hero" data-landing-section="hero">
  <div class="wrap hero-grid">
    <div>
      <span class="kicker"><i class="bi bi-stars"></i> {{ $landing['badge'] }}</span>
      <h1><span>{{ $titlePart1 }}</span>@if($titlePart2)<span class="accent">{{ $titlePart2 }}</span>@endif</h1>
      <p class="lead">{{ $landing['subtitle'] }}</p>
      <div class="checks">
        @foreach($cmsContent['checks'] as $check)
        <span><i class="bi {{ $check['icon'] }}"></i> {{ $check['text'] }}</span>
        @endforeach
      </div>
      <div class="hero-cta">
        <a class="btn primary" href="/daftar"><i class="bi bi-rocket-takeoff"></i> {{ $landing['cta_primary'] }} <i class="bi bi-arrow-right"></i></a>
        <a class="btn ghost" href="/login"><i class="bi bi-play-circle"></i> {{ $landing['cta_secondary'] }}</a>
      </div>
    </div>
    <div class="hero-card" aria-label="Ilustrasi dashboard {{ $siteName }}">
      <div class="hc-top"><span><i class="bi bi-clouds-fill"></i> {{ $siteName }} Dashboard</span><span>Ilustrasi · data contoh</span></div>
      <div class="hc-kpis">
        <div class="hc-kpi"><small>Total Tenant</small><strong>1,248</strong><em>↗ 12.5%</em></div>
        <div class="hc-kpi"><small>Total Transaksi</small><strong>Rp 2.8 M</strong><em>↗ 18.7%</em></div>
        <div class="hc-kpi"><small>Total Pendapatan</small><strong>Rp 560 jt</strong><em>↗ 20.1%</em></div>
      </div>
      <div class="hc-bars" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span><span></span></div>
      <div class="hero-note">{{ $cmsVals['landing_hero_note'] }}</div>
    </div>
  </div>
</section>
@elseif($mode === 'content' && ! $cmsPage)
<section class="hero" data-landing-section="hero" style="padding-bottom:20px"><div class="wrap" style="text-align:center">
  <span class="kicker">{{ $cmsVals['landing_products_eyebrow'] }}</span>
  <h1 style="margin-bottom:8px">{{ $landing['title'] }}</h1>
  <p class="lead" style="margin:0 auto">{{ $landing['subtitle'] }}</p>
</div></section>
@else
<section class="block" style="padding-bottom:10px">
  <div class="wrap">
    @if($mode === 'product' && $selectedProduct)
      <div class="info-card" style="max-width:900px;margin:0 auto">
        <span class="kicker">{{ $selectedProduct->is_platform ? 'Platform' : 'Aplikasi Bisnis' }}</span>
        <h1 style="font-size:34px;margin:10px 0 8px">{{ $selectedProduct->name }}</h1>
        <p style="color:var(--mut)">{{ $blueprint?->tagline ?: $selectedProduct->description }}</p>
        @if($blueprint?->summary)<p style="color:var(--mut)">{{ $blueprint->summary }}</p>@endif
        <div class="hero-cta">
          @if(! $selectedProduct->is_platform)<a class="btn primary" href="{{ route('saas.pricing', ['product' => $selectedProduct->slug]) }}">Lihat Harga {{ $selectedProduct->name }}</a>@endif
          <a class="btn ghost" href="/daftar?product={{ $selectedProduct->slug }}">Mulai Uji Coba</a>
          <a class="btn ghost" href="{{ route('saas.page', ['slug' => 'kontak']) }}?product={{ $selectedProduct->slug }}">Konsultasi</a>
        </div>
      </div>
    @elseif($mode === 'products')
      <div class="head"><span class="eyebrow">{{ $cmsVals['landing_products_eyebrow'] }}</span><h2>{{ $cmsVals['landing_products_title'] }}</h2><p>{{ $cmsVals['landing_products_subtitle'] }}</p></div>
      <div class="eco-grid">
        @foreach($showcaseProducts as $p)
        <a class="eco-item" href="{{ route('saas.product', ['slug' => $p->slug]) }}"><span class="ico"><i class="bi {{ $p->icon && str_starts_with($p->icon, 'bi-') ? $p->icon : 'bi-grid-1x2' }}"></i></span><span><h3>{{ $p->name }}</h3><p>{{ \Illuminate\Support\Str::limit($p->description ?? 'Aplikasi bisnis', 60) }}</p></span></a>
        @endforeach
      </div>
    @endif
    @if($cmsPage)
      <article class="info-card" style="max-width:900px;margin:0 auto"><span class="kicker">Informasi</span><h1 style="font-size:30px;margin:10px 0">{{ $cmsPage->title }}</h1><div class="prose" style="font-size:14px;color:#334155;line-height:1.75">{!! $cmsPage->content !!}</div></article>
    @endif
  </div>
</section>
@endif

@if($mode === 'home')
<section class="block" id="produk" data-landing-section="products">
  <div class="wrap">
    <div class="head"><span class="eyebrow">{{ $cmsVals['landing_products_eyebrow'] }}</span><h2>{{ $cmsVals['landing_products_title'] }}</h2><p>{{ $cmsVals['landing_products_subtitle'] }}</p></div>
    <div class="eco-grid">
      @foreach($ecoProducts as $p)
      <a class="eco-item" href="{{ route('saas.product', ['slug' => $p->slug]) }}">
        <span class="ico"><i class="bi {{ $productIcons[$p->slug] ?? ($p->icon && str_starts_with($p->icon, 'bi-') ? $p->icon : 'bi-grid-1x2') }}"></i></span>
        <span><h3>{{ $p->name }}</h3><p>{{ $productSubtitles[$p->slug] ?? \Illuminate\Support\Str::limit($p->description ?? '', 45) }}</p></span>
        <i class="bi bi-arrow-up-right arrow"></i>
      </a>
      @endforeach
      <a class="eco-item" href="{{ route('saas.products') }}">
        <span class="ico"><i class="bi bi-grid-3x3-gap"></i></span>
        <span><h3>{{ $cmsVals['landing_more_title'] }}</h3><p>{{ $cmsVals['landing_more_subtitle'] }}</p></span>
        <i class="bi bi-arrow-up-right arrow"></i>
      </a>
    </div>
  </div>
</section>
@endif

@if($mode === 'home' || $pageSlug === 'fitur' || $mode === 'product')
<section class="block band" id="solusi" data-landing-section="architecture">
  <div class="wrap">
    <div class="info-grid">
      <div class="info-card arch">
        <span class="kicker" style="background:rgba(255,255,255,.12);color:#b9dcff"><i class="bi bi-shield-check"></i> {{ $cmsVals['landing_arch_badge'] }}</span>
        <h2>{{ $cmsVals['landing_arch_title'] }}</h2>
        <p>{{ $cmsVals['landing_arch_desc'] }}</p>
        <ul class="info-list">
          @foreach($cmsContent['arch_points'] as $point)<li><i class="bi {{ $point['icon'] }}"></i> {{ $point['text'] }}</li>@endforeach
        </ul>
        <div style="margin-top:16px;display:inline-flex;align-items:center;gap:7px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.18);border-radius:999px;padding:7px 13px;font-size:11.5px;font-weight:800"><i class="bi bi-clouds-fill"></i> {{ $cmsVals['landing_arch_platform'] }}</div>
      </div>
      <div class="info-card">
        <span class="kicker"><i class="bi bi-patch-check-fill"></i> {{ $cmsVals['landing_features_badge'] }}</span>
        <h2>{{ $cmsVals['landing_features_title'] }}</h2>
        <div class="feat-grid">
          @foreach($cmsContent['features'] as $feat)<span><i class="bi {{ $feat['icon'] }}"></i>{{ $feat['text'] }}</span>@endforeach
        </div>
        <a class="btn primary sm" href="{{ $cmsVals['landing_features_cta_url'] }}">{{ $cmsVals['landing_features_cta_label'] }} <i class="bi bi-arrow-right"></i></a>
      </div>
    </div>
  </div>
</section>
@endif

@if(($mode === 'product' || $pageSlug === 'fitur') && $featureGroups->isNotEmpty())
<section class="block" id="fitur" data-landing-section="blueprint">
  <div class="wrap">
    <div class="head"><span class="eyebrow">Blueprint Fitur</span><h2>{{ $selectedName }}</h2></div>
    <div class="addons">
      @foreach($featureGroups as $group)
      <div class="addon"><strong>{{ $group['name'] }}</strong><ul class="info-list" style="margin-top:9px;font-weight:600">@foreach($group['features'] as $fn)<li><i class="bi bi-check2"></i>{{ $fn }}</li>@endforeach</ul>@if($group['total'] > count($group['features']))<div class="meta">+{{ $group['total'] - count($group['features']) }} fitur lain</div>@endif</div>
      @endforeach
    </div>
  </div>
</section>
@endif

@if($mode === 'home')
<section class="block" style="padding-top:6px" data-landing-section="trust">
  <div class="wrap">
    <div class="trust">
      <div class="trust-card">
        <h3>{{ $cmsVals['landing_trust_title'] }}</h3>
        <p>{{ $cmsVals['landing_trust_desc'] }}</p>
        <div class="chips">@foreach($cmsContent['industries'] as $ind)<span><i class="bi {{ $ind['icon'] }}"></i>{{ $ind['text'] }}</span>@endforeach</div>
      </div>
      <div class="trust-card price">
        <h3 style="margin:0 0 4px;font-size:16px">{{ $cmsVals['landing_price_teaser_title'] }}</h3>
        <p>{{ $cmsVals['landing_price_teaser_desc'] }}</p>
        <a class="btn soft sm" href="{{ route('saas.pricing') }}">{{ $cmsVals['landing_price_teaser_cta'] }} <i class="bi bi-arrow-right"></i></a>
        <div class="pt-stats">
          <div><strong>{{ $products->count() }}</strong><span>{{ $cmsVals['landing_price_stat_1_label'] }}</span></div>
          <div><strong>{{ count($cards) }}</strong><span>{{ $cmsVals['landing_price_stat_2_label'] }}</span></div>
          <div><strong>{{ $cmsVals['landing_price_stat_3_value'] }}</strong><span>{{ $cmsVals['landing_price_stat_3_label'] }}</span></div>
        </div>
      </div>
      <div class="trust-card">
        @if($trustTestimonial)
          <h3>{{ $trustTestimonial->name }}</h3>
          <p>"{{ \Illuminate\Support\Str::limit($trustTestimonial->quote, 150) }}"</p>
          <span style="font-size:10.5px;color:var(--mut)">{{ $trustTestimonial->role }}{{ $trustTestimonial->company ? ', '.$trustTestimonial->company : '' }}</span>
        @else
          <h3>{{ $cmsVals['landing_quote_fallback_author'] }}</h3>
          <p>"{{ $cmsVals['landing_quote_fallback'] }}"</p>
          <span style="font-size:10.5px;color:var(--mut)">{{ $cmsVals['landing_quote_fallback_role'] }}</span>
        @endif
      </div>
    </div>
  </div>
</section>
@endif

<section class="block band" id="harga" data-landing-section="pricing">
  <div class="wrap">
    <div class="head"><span class="eyebrow">Harga &amp; Paket</span><h2>{{ $landing['pricing_title'] }}</h2><p>{{ $landing['pricing_subtitle'] }} Produk terpilih: <strong>{{ $selectedName }}</strong>.</p></div>
    <div class="pricing-toolbar">
      <div class="tabs">
        @foreach($products as $product)<a class="{{ $product->slug === $productSlug ? 'active' : '' }}" href="{{ route('saas.pricing', ['product' => $product->slug]) }}">{{ $product->name }}</a>@endforeach
      </div>
      <div class="toggle" role="group" aria-label="Siklus billing"><button type="button" id="btnMonthly" class="active" data-action="cycle" data-cycle="monthly">Bulanan</button><button type="button" id="btnYearly" data-action="cycle" data-cycle="yearly">Tahunan</button></div>
    </div>
    <div class="plans">
      @foreach($cards as $card)
      <div class="plan {{ $card['slug'] === 'pro' && ! $card['enterprise'] ? 'recommended' : '' }}">
        <span class="tag">{{ $card['tag'] }}</span>
        <h3>{{ $card['level'] }}</h3>
        <p class="desc">{{ $card['desc'] }}</p>
        @if($card['enterprise'])
          <div class="price">Hubungi Kami</div><div class="note">Penawaran sesuai kebutuhan perusahaan</div>
        @else
          <div class="price"><span class="price-value" data-monthly="Rp{{ number_format($card['monthly'], 0, ',', '.') }}" data-yearly="Rp{{ number_format($card['yearly'], 0, ',', '.') }}">Rp{{ number_format($card['monthly'], 0, ',', '.') }}</span><small>/<span class="cycle-label">bulan</span></small></div>
          <div class="note">{{ $card['included_outlets'] }} outlet termasuk · trial {{ $card['trial_days'] }} hari</div>
        @endif
        <ul>@foreach($card['features'] as $feature)<li><i class="bi bi-check2-circle"></i>{{ $feature }}</li>@endforeach</ul>
        @if($card['enterprise'])
          <a class="btn ghost" href="{{ route('saas.page', ['slug' => 'kontak']) }}?product={{ $productSlug }}">Hubungi Sales</a>
        @else
          <a class="btn primary plan-cta" data-monthly-href="/daftar?product={{ $productSlug }}&amp;plan={{ $card['slug'] }}&amp;cycle=monthly" data-yearly-href="/daftar?product={{ $productSlug }}&amp;plan={{ $card['slug'] }}&amp;cycle=yearly" href="/daftar?product={{ $productSlug }}&amp;plan={{ $card['slug'] }}&amp;cycle=monthly">Pilih Paket <i class="bi bi-arrow-right"></i></a>
        @endif
      </div>
      @endforeach
    </div>
    <div class="compare" id="bandingkan-paket">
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

<section class="block" id="addons" data-landing-section="addons">
  <div class="wrap">
    <div class="head"><span class="eyebrow">{{ $cmsVals['landing_addons_eyebrow'] }}</span><h2>{{ $cmsVals['landing_addons_title'] }}</h2><p>{{ $cmsVals['landing_addons_subtitle'] }}</p></div>
    @if($addons->isNotEmpty())
    <div class="addons">
      @foreach($addons as $addon)
      <div class="addon"><span class="p">{{ (int) $addon->price_monthly > 0 ? 'Rp'.number_format((int) $addon->price_monthly, 0, ',', '.').'/bln' : 'Sesuai kontrak' }}</span><strong>{{ $addon->name }}</strong><small>{{ $addon->description ?: $addon->feature_key }}</small><div class="meta">Untuk: {{ $addon->product_slug ? ($productNames[$addon->product_slug] ?? $addon->product_slug) : 'Semua produk' }}</div></div>
      @endforeach
    </div>
    @else
    <div class="info-card" style="text-align:center">Belum ada add-on aktif pada katalog billing.</div>
    @endif
  </div>
</section>

@if($posts->isNotEmpty())
<section class="block band" id="wawasan" data-landing-section="insights">
  <div class="wrap">
    <div class="head"><span class="eyebrow">{{ $cmsVals['landing_insights_eyebrow'] }}</span><h2>{{ $cmsVals['landing_insights_title'] }}</h2><p>{{ $cmsVals['landing_insights_subtitle'] }}</p></div>
    <div class="posts">
      @foreach($posts as $post)
      <a class="post" href="{{ route('saas.insight', ['slug' => $post->slug]) }}"><div class="meta">@if($post->published_at){{ $post->published_at->format('d M Y') }}@endif @if($post->category) · {{ $post->category->name }}@endif</div><h3>{{ $post->title }}</h3><p>{{ \Illuminate\Support\Str::limit($post->excerpt ?: strip_tags((string) $post->content), 130) }}</p></a>
      @endforeach
    </div>
  </div>
</section>
@endif

@if($testimonials->isNotEmpty())
<section class="block" data-landing-section="testimonials">
  <div class="wrap">
    <div class="head"><span class="eyebrow">{{ $cmsVals['landing_testimonials_eyebrow'] }}</span><h2>{{ $cmsVals['landing_testimonials_title'] }}</h2></div>
    <div class="addons">
      @foreach($testimonials as $t)
      <div class="addon"><i class="bi bi-quote" style="color:var(--blue);font-size:20px"></i><p style="font-size:12.5px;color:#475569;margin:4px 0 8px">"{{ $t->quote }}"</p><strong>{{ $t->name }}</strong><small>{{ $t->role }}{{ $t->company ? ' · '.$t->company : '' }}</small></div>
      @endforeach
    </div>
  </div>
</section>
@endif

@if($faqs->isNotEmpty())
<section class="block band" id="faq" data-landing-section="faq">
  <div class="wrap">
    <div class="head"><span class="eyebrow">{{ $cmsVals['landing_faq_eyebrow'] }}</span><h2>{{ $cmsVals['landing_faq_title'] }}</h2></div>
    <div class="faq-list">@foreach($faqs as $faq)<div class="faq"><strong>{{ $faq->question }}</strong><p>{{ $faq->answer }}</p></div>@endforeach</div>
  </div>
</section>
@endif

@if($mode === 'contact')
<section class="block" id="kontak" data-landing-section="contact">
  <div class="wrap">
    <div class="head"><span class="eyebrow">Kontak</span><h2>{{ $cmsVals['landing_contact_title'] }}</h2><p>{{ $cmsVals['landing_contact_subtitle'] }}</p></div>
    <div class="contact-grid">
      <div class="contact-card">
        <h3 style="margin:0 0 7px">{{ $cmsVals['landing_contact_info_title'] }}</h3>
        <p style="font-size:12.5px;color:var(--mut)">{{ $cmsVals['landing_contact_info_desc'] }}</p>
        @if($contactEmail)<p><i class="bi bi-envelope"></i> <a href="mailto:{{ $contactEmail }}" style="color:var(--blue)">{{ $contactEmail }}</a></p>@endif
        @if($whatsappDigits !== '')<p><i class="bi bi-whatsapp"></i> <a href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener" style="color:var(--blue)">WhatsApp {{ $whatsappRaw }}</a></p>@endif
        <div class="hero-cta" style="margin-top:12px"><a class="btn ghost sm" href="{{ route('saas.pricing') }}">Lihat Harga</a><a class="btn primary sm" href="/daftar">Mulai Uji Coba</a></div>
      </div>
      <div class="contact-card">
        @if(session('success'))<div class="alert ok">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="alert bad"><ul style="margin:0;padding-left:17px">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <form method="POST" action="{{ route('saas.contact.submit') }}" data-track="contact">
          @csrf
          <input type="text" name="website" value="" style="display:none" tabindex="-1" autocomplete="off" aria-hidden="true">
          <input type="hidden" name="product_slug" value="{{ request('product', $productSlug) }}">
          <div class="field-row">
            <div><label for="alt-name">Nama</label><input id="alt-name" name="name" required maxlength="150" value="{{ old('name') }}"></div>
            <div><label for="alt-email">Email</label><input id="alt-email" type="email" name="email" required maxlength="190" value="{{ old('email') }}"></div>
          </div>
          <div class="field-row">
            <div><label for="alt-phone">Telepon / WhatsApp</label><input id="alt-phone" name="phone" maxlength="40" value="{{ old('phone') }}"></div>
            <div><label for="alt-company">Perusahaan</label><input id="alt-company" name="company" maxlength="190" value="{{ old('company') }}"></div>
          </div>
          @foreach($contactFields ?? [] as $cf)
          <div style="margin-bottom:9px">
            <label for="alt-cf-{{ $cf['key'] }}">{{ $cf['label'] }}@if($cf['required']) <span style="color:#dc2626">*</span>@endif</label>
            @if($cf['type'] === 'textarea')
              <textarea id="alt-cf-{{ $cf['key'] }}" name="{{ $cf['key'] }}" maxlength="2000" placeholder="{{ $cf['placeholder'] }}" @if($cf['required']) required @endif>{{ old($cf['key']) }}</textarea>
            @elseif($cf['type'] === 'select')
              <select id="alt-cf-{{ $cf['key'] }}" name="{{ $cf['key'] }}" @if($cf['required']) required @endif>
                <option value="">— Pilih —</option>
                @foreach($cf['options'] as $opt)<option value="{{ $opt }}" @selected(old($cf['key']) === $opt)>{{ $opt }}</option>@endforeach
              </select>
            @else
              <input id="alt-cf-{{ $cf['key'] }}" type="{{ $cf['type'] }}" name="{{ $cf['key'] }}" maxlength="{{ $cf['type'] === 'tel' ? 40 : 190 }}" placeholder="{{ $cf['placeholder'] }}" value="{{ old($cf['key']) }}" @if($cf['required']) required @endif>
            @endif
          </div>
          @endforeach
          <label for="alt-message">Pesan</label><textarea id="alt-message" name="message" maxlength="2000">{{ old('message') }}</textarea>
          <div style="margin-top:12px"><button class="btn primary" type="submit"><i class="bi bi-send"></i> Kirim Pesan</button></div>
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

<section class="block" style="padding-top:18px;padding-bottom:8px" data-landing-section="cta">
  <div class="wrap"><div class="cta-band">
    <h2>{{ $cmsVals['landing_cta_title'] }}</h2>
    <p>{{ $cmsVals['landing_cta_subtitle'] }}</p>
    <div class="cta-actions">
      <a class="btn primary" href="/daftar"><i class="bi bi-rocket-takeoff"></i> {{ $cmsVals['landing_cta_primary'] }}</a>
      <a class="btn ghost" href="{{ route('saas.pricing') }}">{{ $cmsVals['landing_cta_secondary'] }}</a>
      <a class="btn ghost" href="{{ route('saas.page', ['slug' => 'kontak']) }}">{{ $cmsVals['landing_cta_contact'] }}</a>
    </div>
  </div></div>
</section>
</main>

<footer class="site" id="newsletter">
  <div class="wrap">
    <div class="cols">
      <div>
        <a class="brand" href="{{ route('home') }}">@if($brandLogo)<img src="{{ $brandLogo }}" alt="{{ $siteName }}">@else<svg viewBox="0 0 48 48" aria-hidden="true"><path fill="#2b86ff" d="M14.5 39.5h22a8 8 0 0 0 1.8-15.8A12.8 12.8 0 0 0 13.6 20 9.8 9.8 0 0 0 14.5 39.5Z"/><path fill="#fff" d="M17 30.6 20.4 21h3l1.7 4.7 1.7-4.7h3.1l3.4 9.6h-3l-1.8-5.4-1.9 5.4h-2.5l-1.9-5.4-1.7 5.4Z"/><circle cx="24" cy="17" r="2.4" fill="#fff" opacity=".9"/></svg>@endif<span>{{ $siteName }}<small>One Platform. Six Solutions.</small></span></a>
        <p style="margin-top:10px">{{ $cmsVals['landing_footer_description'] }}</p>
      </div>
      <div>
        <h3>{{ $cmsVals['landing_footer_products_title'] }}</h3>
        <div class="fprod">@foreach($ecoProducts as $p)<a href="{{ route('saas.product', ['slug' => $p->slug]) }}">{{ $p->name }}</a>@endforeach<a href="{{ route('saas.products') }}">{{ $cmsVals['landing_more_title'] }}</a></div>
      </div>
      <div>
        <h3>{{ $cmsVals['landing_footer_company_title'] }}</h3>
        @if($footerMenuItems->isNotEmpty())@foreach($footerMenuItems as $item)<a href="{{ $item->url }}" @if($item->target === '_blank') target="_blank" rel="noopener" @endif>{{ $item->label }}</a>@endforeach
        @else<a href="{{ route('saas.page', ['slug' => 'tentang']) }}">Tentang Kami</a><a href="{{ route('saas.page', ['slug' => 'kontak']) }}">Kontak</a>@endif
      </div>
      <div>
        <h3>{{ $cmsVals['landing_footer_support_title'] }}</h3>
        <a href="{{ route('saas.page', ['slug' => 'kontak']) }}">Pusat Bantuan</a><a href="/docs">Dokumentasi</a><a href="#faq">FAQ</a>
      </div>
      <div class="newsletter">
        <h3>{{ $cmsVals['landing_newsletter_title'] }}</h3>
        <p>{{ $cmsVals['landing_newsletter_text'] }}</p>
        @if(session('newsletter_success'))<div class="alert ok" style="font-size:10.5px;padding:7px 9px">{{ session('newsletter_success') }}</div>@endif
        <form method="POST" action="{{ route('saas.newsletter.subscribe') }}" data-track="newsletter">@csrf<input type="email" name="email" placeholder="Email Anda" aria-label="Email newsletter" required value="{{ old('email') }}"><button type="submit" aria-label="Berlangganan newsletter"><i class="bi bi-arrow-right"></i></button></form>
      </div>
    </div>
    <div class="copy"><span>&copy; {{ date('Y') }} {{ $siteName }}. All rights reserved.</span><div class="legal"><a href="/terms">Syarat &amp; Ketentuan</a><a href="/privacy">Kebijakan Privasi</a><a href="{{ route('saas.page', ['slug' => 'kontak']) }}">Kebijakan Keamanan</a></div></div>
  </div>
</footer>
<a class="wa" href="{{ $whatsappHref }}" @if($whatsappDigits !== '') target="_blank" rel="noopener" @endif aria-label="Hubungi {{ $siteName }}"><i class="bi bi-chat-dots-fill"></i></a>
<script nonce="{{ csp_nonce() }}">
function setCycle(mode){var monthly=mode==='monthly';var bm=document.getElementById('btnMonthly');var by=document.getElementById('btnYearly');if(bm)bm.classList.toggle('active',monthly);if(by)by.classList.toggle('active',!monthly);document.querySelectorAll('.price-value').forEach(function(el){el.textContent=el.getAttribute(monthly?'data-monthly':'data-yearly');});document.querySelectorAll('.cycle-label').forEach(function(el){el.textContent=monthly?'bulan':'tahun';});document.querySelectorAll('.plan-cta').forEach(function(el){el.setAttribute('href',el.getAttribute(monthly?'data-monthly-href':'data-yearly-href'));});}
(function(){var t=document.getElementById('navToggle'),l=document.getElementById('navLinks');if(t&&l){t.addEventListener('click',function(){var o=l.classList.toggle('open');t.setAttribute('aria-expanded',o?'true':'false');});}})();
if('serviceWorker' in navigator){window.addEventListener('load',function(){navigator.serviceWorker.register('/sw.js').catch(function(){});});}
(function(){var KEY='saas_attr_v1';function cookie(n){var m=document.cookie.match(new RegExp('(?:^|; )'+n+'=([^;]*)'));return m?decodeURIComponent(m[1]):'';}function newId(){if(window.crypto&&typeof window.crypto.randomUUID==='function')return window.crypto.randomUUID();return 'v-'+Date.now().toString(36)+'-'+Math.random().toString(36).slice(2,12);}function read(){try{return JSON.parse(localStorage.getItem(KEY)||'{}')||{};}catch(e){return {};}}function write(o){try{localStorage.setItem(KEY,JSON.stringify(o));}catch(e){}}var vid=cookie('saas_vid')||'';try{vid=vid||localStorage.getItem('saas_vid')||'';}catch(e){}if(!vid){vid=newId();}try{localStorage.setItem('saas_vid',vid);}catch(e){}var params=new URLSearchParams(location.search);var utmKeys=['utm_source','utm_medium','utm_campaign','utm_term','utm_content'];var attr=read();var hasUtm=utmKeys.some(function(k){return params.get(k);});if(hasUtm){utmKeys.forEach(function(k){attr[k]=params.get(k)||'';});attr.referrer=document.referrer||'';attr.landing_page=location.pathname;write(attr);}else if(!attr.landing_page){attr.referrer=document.referrer||'';attr.landing_page=location.pathname;}attr.visitor_id=vid;function apply(){document.querySelectorAll('form[data-track]').forEach(function(form){Object.keys(attr).forEach(function(k){if((attr[k]===''||attr[k]===null)&&k!=='visitor_id')return;var input=form.querySelector('input[type="hidden"][name="'+k+'"]');if(!input){input=document.createElement('input');input.type='hidden';input.name=k;form.appendChild(input);}input.value=attr[k];});});}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',apply);else apply();})();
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
