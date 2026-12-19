# SAAS CORE CMS, PUBLIC WEBSITE & PRICING BLUEPRINT

Tanggal: 2026-12-19 · Status: **PARTIAL — runtime publik & pricing terverifikasi; visual section builder belum**.

## Prinsip
- **Satu CMS**: memperluas CMS pusat yang sudah ada (`saas_cms_*`, `CmsController`, API Core `/api/core/v1/cms/*`, leads pipeline, media library, menu builder). Tidak membuat CMS kedua.
- **Satu katalog billing**: harga, kuota, trial, grace, add-on berasal dari `product_plans` dan `plan_addons`. View publik tidak menyimpan/menghitung harga sendiri.
- **Isolasi konten**: CMS hanya berada di DB central metadata; halaman publik tidak pernah membaca DB tenant. Tenant DB tetap sumber data operasional POS.
- **Konten marketing vs billing**: CMS mengatur headline, subjudul, meta SEO, menu, banner, FAQ, testimonial, artikel, desc/feature paket Enterprise; billing mengatur harga, siklus, kuota, entitlement, invoice, subscription.

## Komponen CMS yang dipakai ulang
| Komponen | Model/Route | Dipakai publik |
|---|---|---|
| Halaman | `SaasCmsPage` | `/tentang`, `/fitur`, `/kontak`, `/solusi` (published saja) |
| Artikel | `SaasCmsPost`, `SaasCmsCategory` | section Wawasan di landing, `/wawasan`, `/wawasan/{slug}` |
| FAQ | `SaasCmsFaq` | section FAQ dinamis |
| Testimonial | `SaasCmsTestimonial` | section testimoni hanya jika ada data aktif |
| Banner | `SaasCmsBanner` | promo cards di landing |
| Menu | `SaasCmsMenu`, `SaasCmsMenuItem` | navigasi utama (`key=main`) & footer (`key=footer`) |
| Setting | `SaasCmsSetting` | landing/pricing copy, meta SEO, kontak, enterprise copy |
| Leads | `SaasLead` | form `/kontak` dan API Core `POST /leads` |
| Revisi halaman | `SaasCmsPageRevision` (baru) | riwayat + restore halaman CMS |
| Produk/Blueprint | `saas_products`, `product_domain_blueprints`, `product_feature_blueprints` | kartu produk, halaman produk, fitur dinamis |

## Route publik baru
- `GET /` — landing SAAS CORE (jika `saas_landing_enabled=1`; fallback landing lama jika nonaktif/tabel belum ada).
- `GET /produk`, `GET /produk/{slug}` — katalog & detail produk dari Product Registry + blueprint.
- `GET /harga/{product?}`, `GET /bandingkan-paket` — pricing & comparison dari katalog billing.
- `GET /fitur`, `GET /solusi`, `GET /tentang`, `GET /kontak` — section/konten CMS.
- `POST /kontak` — simpan lead (throttle 10/menit, honeypot anti-spam, validasi).
- `POST /newsletter` — simpan lead newsletter (throttle 5/menit, deduplikasi email, source `website-newsletter`).
- `GET /wawasan`, `GET /wawasan/{slug}` — artikel CMS published.
- `GET /saas/cms/landing` — Landing Page Builder CMS (template + seluruh teks landing); `POST /saas/cms/landing` simpan; `POST /saas/cms/landing/reset` reset default.
- `POST /saas/billing/invoices/{invoice}/tripay` — buat transaksi Tripay untuk invoice pending (idempoten).
- `POST /api/v1/webhooks/saas/tripay` — callback Tripay (HMAC `X-Callback-Signature`).
- `GET /saas/cms/pages/{page}/preview` — pratinjau draft admin (auth `saas`, header `X-Robots-Tag: noindex, nofollow`).
- `POST /saas/cms/pages/{page}/revisions/{revision}/restore` — restore revisi sebagai revisi baru.

## Template landing
- `mockup` (default, sesuai mockup SAAS CORE: hero laptop+ponsel, strip 6 aplikasi, kartu arsitektur & fitur, trust strip, pricing, footer navy).
- `minimal` (Minimal Clean: hero terang ringan, kartu produk putih, fitur grid, pricing jelas).
- `bold` (Bold Enterprise: hero biru gelap kontras tinggi, aksen cyan, penekanan enterprise).
- Dipilih dari `/saas/cms/landing`; tersimpan di `saas_cms_settings.key = landing_template`; dirender sebagai `data-template="..."`.
- Seluruh teks landing (hero, checklist, produk, arsitektur, fitur, trust, pricing, level paket, add-on, artikel, testimoni, FAQ, kontak, CTA, footer, newsletter) diatur di `/saas/cms/landing` dan dipakai bersama semua template.

## Masih belum
- Visual drag/drop section builder bebas (tambah/duplikat/reorder blok tersimpan) — saat ini urutan section mengikuti template; seluruh teks & data sudah CMS-driven.
- Custom CSS/script governance UI dengan permission terpisah.
- White-label runtime pada landing publik (landing masih brand SAAS CORE; branding reseller/tenant sudah ada di API/panel existing).
- Sitemap belum diverifikasi memuat `/produk`, `/harga`, `/wawasan`.
- Browser QA 3 viewport, Lighthouse/performance, dan pengujian live payment checkout.
