# PRODUCT INTEGRATION GUIDE — SAAS CORE

Panduan bagi tim produk (POS Resto, POS Laundry, dll) untuk terhubung ke SaaS Core.

## 1. Registrasi produk di core
Admin menambah produk di `/saas/products` (atau seeder) dengan field:
`slug`, `name`, `version`, `api_base_path`, `app_route`, `min_core_version`,
`max_core_version`, `status=published`, `docs_url`.

Contoh `POST /saas/products` (session admin + CSRF):
```
slug=pos-resto
name=POS Resto
category=fnb
version=1.0.0
api_base_path=/api/resto/v1
app_route=/resto
status=published
```

## 2. Aktivasi tenant
Admin atau owner tenant mengaktifkan produk:
```
POST /api/core/v1/products/pos-resto/activate
Authorization: Bearer <token>
X-Tenant-Slug: pt_maju_jaya
```
Hasil: baris `tenant_product_entitlements` status `enabled` (tercatat audit).

## 3. Alur runtime produk
1. Pengguna login lewat core: `POST /api/v1/login` → token Sanctum DB tenant.
2. Produk memanggil `GET /api/core/v1/context` dengan `Authorization`, `X-Tenant-Slug`,
   `X-Product: pos-resto`, opsional `X-Branch-Id`.
3. Core memvalidasi: tenant aktif, membership, entitlement produk, cabang.
4. Produk menggunakan `tenant_id`, `branch_id`, `user_id` dari respons context —
   bukan dari input client.
5. Operasi bisnis produk memakai database tenant (koneksi/DB yang sama dengan tenant core).
6. Jika produk butuh aktivasi perangkat: `POST /api/core/v1/licenses/validate`
   dengan `license_key` + `device_id`; simpan token pendek hasil validasi, jangan
   hardcode license key.
7. Laporkan usage & health produk bila diperlukan (core menyediakan `/health`).

## 4. Contoh request & respons
```bash
curl -s https://saasanda.com/api/core/v1/context \
  -H "Authorization: Bearer $TOKEN" \
  -H "X-Tenant-Slug: pt_maju_jaya" \
  -H "X-Product: pos-resto"
```
```json
{
  "data": {
    "core_api_version": "1.0.0",
    "tenant": {"id": "uuid", "slug": "pt_maju_jaya", "company_name": "PT Maju Jaya", "status": "active", "subscription_status": "active"},
    "user": {"id": 1, "name": "Owner", "email": "owner@maju.test", "role": "owner", "global_user_id": 10, "membership_role": "owner"},
    "branch_id": null,
    "product": {"id": 2, "slug": "pos-resto", "version": "1.0.0", "entitled": true},
    "products": [{"slug": "pos-retail", "name": "POS Retail", "version": "2.25.0", "api_base_path": "/api/v1", "app_route": "/app"}]
  }
}
```

## 5. Kode error yang harus ditangani
- `401` token tidak valid/kedaluwarsa → arahkan login ulang.
- `402 PRODUCT_LIMIT_REACHED` / `DEVICE_LIMIT_REACHED` / `SUBSCRIPTION_INACTIVE`.
- `403 TENANT_FORBIDDEN` / `BRANCH_FORBIDDEN` / `PRODUCT_NOT_ENTITLED`.
- `409 MULTIPLE_TENANTS` saat login → tampilkan pemilih toko lalu ulangi dengan header.

## 6. Checklist integrasi produk baru
- [ ] Produk terdaftar di registry & berstatus `published`.
- [ ] Memanggil `/context` setiap sesi untuk validasi tenant/produk/cabang.
- [ ] Tidak menyimpan/mempercayai `tenant_id` dari client.
- [ ] Menangani 402/403/401 dengan benar.
- [ ] License perangkat (bila perlu) via `/licenses/validate`.
- [ ] Test integrasi terhadap tenant uji + bukti hasil di repo produk.
