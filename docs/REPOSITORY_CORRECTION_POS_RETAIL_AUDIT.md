# REPOSITORY CORRECTION — POS RETAIL vs SAARETAIL AUDIT

Tanggal: 2026-12-18
Metode: clone read-only (`git clone --depth 1`) + perbandingan `git ls-files` dan SHA-256 isi
file, inspeksi manifest/struktur/migrasi, metadata GitHub API. Tidak ada repository yang
diubah, digabung, dihapus, atau diganti.

## 1. Koreksi referensi di SAAS CORE

- **POS Retail** (slug `pos-retail`, kode `POSRETAIL`, produk tenant POS) sekarang
  mereferensikan repository utama **`https://github.com/linducip2208/posretail`**.
  Companion Flutter: `https://github.com/linducip2208/posretailflutter`.
- **SAARetail** (slug `saaretail`, kode `SAARETAIL`) disimpan sebagai
  **produk/repository terkait** (`is_related_repository=true`,
  `related_to_product_id=pos-retail`, `relation_type=saas_evolution_candidate`,
  `is_tenant_product=false`, `is_platform=false`) sampai keputusan final.
- **SAAS CORE** tetap platform induk (`is_platform=true`, `is_tenant_product=false`);
  catatan relasi: kode SAAS CORE saat ini berada di repository `saaretail` bersama SAARetail
  dan menunggu keputusan pemisahan repository.
- Tidak ada penggabungan/penghapusan/penimpaan kode sebelum keputusan final.

## 2. Bukti perbandingan aktual (2026-12-18)

| Metrik | POS Retail (`posretail`) | SAARetail (`saaretail`) |
|---|---|---|
| Repository | github.com/linducip2208/posretail (public) | github.com/linducip2208/saaretail (public) |
| Commit terakhir (clone) | `126278c` — 2026-12-15 15:42 +0700 "Revamp landing page dan dashboard retail" | `cf0470b` — 2026-12-18 17:15 +0700 "SAAS CORE v1.3: Product Management & Application Audit Dashboard" |
| `VERSION` | 2.14.0 | 2.28.0 |
| File tracked | 2.201 | 1.488 |
| File bersama (path sama) | 1.189 | 1.189 |
| File bersama identik (SHA-256 sama) | 1.066 | 1.066 |
| File bersama berbeda isi | 123 | 123 |
| File hanya di repo ini | 1.012 | 299 |
| Migrasi database | 72 | 75 (72 sama + 3 tambahan) |
| Test PHP | 78 | 175+ (suite SaaS/retail) |
| Framework | Laravel 13.8 + Sanctum + dompdf + barcode | Laravel 13.8 + Sanctum + dompdf + barcode |
| Lisensi single-install | `PairController` + `LicenseClient` ada | tetap ada (legacy) + SaaS subscription |
| File SAAS CORE (central/tenant, billing, produk, audit) | **tidak ada** | **ada** (299 file unik: `app/Models/Saas`, `app/Services/Saas`, `database/saas-migrations`, `routes/saas.php`, `routes/core.php`, dll.) |

Tiga migrasi tenant yang hanya ada di SAARetail:
`2026_12_06_000001_add_notes_to_order_items_table.php`,
`2026_12_06_000002_add_image_to_product_variants_table.php`,
`2026_12_18_000001_create_outlet_products_table.php`.

## 3. Kesimpulan audit (berbasis bukti)

1. **Apakah SAARetail merupakan pengembangan SaaS dari POS Retail?**
   Bukti kuat mengarah ke **ya/derivatif**: 1.066 dari 1.189 file bersama identik
   (≈90% file bersama), manifest/framework sama, dan SAARetail menambahkan lapisan
   SAAS CORE (central DB, tenant DB per perusahaan, identitas pusat, billing, produk,
   audit) di atas basis kode POS Retail. Namun **belum ada pernyataan resmi/commit message**
   yang menyatakan hubungan resmi; keputusan final tetap di pemilik produk.

2. **Apakah keduanya memiliki fitur dan database berbeda?**
   **Ya.** POS Retail tidak memiliki tabel/migrasi central SaaS, tidak memiliki
   `app/Models/Saas`, tidak memiliki `database/saas-migrations`; database-nya single-install
   (lisensi v3, multi-outlet row-level). SAARetail memiliki database central SaaS +
   database tenant terpisah per perusahaan + 3 migrasi tenant tambahan, serta modul SaaS
   (tenant, produk, langganan, billing, lisensi, support, reseller, CMS, audit). POS Retail
   juga memiliki file unik lebih banyak (1.012 file) yang tidak ada di SAARetail — fitur/
   modul retail tertentu berbeda dan perlu dipetakan lebih lanjut.

3. **Apakah ada duplikasi source code?**
   **Ya, signifikan.** 1.066 file identik + 123 file berbeda isi di antara 1.189 path
   bersama. Ini risiko maintenance ganda; perlu keputusan konsolidasi/strategi sinkronisasi.

4. **Apakah SAARetail masih aktif dikembangkan?**
   **Ya.** Commit terakhir 2026-12-18 (v2.28.0, modul Product Management & Audit);
   aktivitas terbaru jauh setelah POS Retail v2.14.0 (2026-12-04/15). POS Retail juga
   masih aktif (commit 2026-12-15).

5. **Apakah salah satunya menjadi backend atau fondasi produk lainnya?**
   - SAARetail **bukan** backend runtime untuk POS Retail saat ini: keduanya aplikasi
     Laravel terpisah dengan database sendiri; tidak ada pemanggilan API/backend silang
     yang ditemukan pada tree.
   - SAARetail saat ini **meng-host SAAS CORE** (platform pusat) + aplikasi retail SaaS;
     POS Retail belum memiliki kontrak integrasi SAAS CORE (`routes/core.php`,
     `TenantDatabaseManager`, `EnsureCoreTenant` tidak ditemukan di tree posretail).
   - POS Retail dapat menjadi **referensi/fondasi fitur retail** untuk SAARetail
     (berdasarkan kesamaan kode), tetapi arah resmi (SAARetail sebagai evolusi SaaS POS
     Retail atau produk terpisah) belum ditetapkan.

## 4. Status di SAAS CORE setelah koreksi

- `pos-retail`: repository utama `posretail`, status integrasi `in_progress` (kontrak API
  Core belum ada di tree posretail), audit akan dijalankan terhadap repository `posretail`.
- `saaretail`: repository terkait, bukan produk tenant POS, tetap diaudit terpisah (audit
  lokal repository saat ini) dan ditampilkan di Product Management dengan badge
  **REPOSITORY TERKAIT**.
- `saas-core`: platform induk, catatan relasi repository dengan SAARetail dicatat.
- TODO tindak lanjut ada di `docs/TODO.md` bagian `## REPOSITORY CORRECTION — POS RETAIL`.

## 5. Rekomendasi keputusan (bukan keputusan final)

1. Tetapkan resmi apakah SAARetail = evolusi SaaS POS Retail; bila ya, jadikan `posretail`
   source of truth fitur retail dan port modul SaaS, atau sebaliknya dokumentasikan fork.
2. Hindari edit fitur retail di dua repo sekaligus sampai keputusan dibuat.
3. Pisahkan repository SAAS CORE dari aplikasi retail (SAARetail) bila platform akan
   melayani banyak produk.
4. Implementasikan kontrak API Core v1 di `posretail` setelah arsitektur final disepakati.
