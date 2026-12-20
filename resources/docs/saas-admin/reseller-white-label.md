---
title: Reseller, Referral & White-Label
description: Kelola mitra reseller di /saas/resellers: kode referral, komisi, payout, branding white-label, custom domain, dan verifikasi domain.
order: 8
updated: 2026-12-20
---

Program reseller memungkinkan mitra menjual SAAS CORE dengan brand sendiri (white-label) dan komisi penjualan.

[shot:saas-resellers|Halaman Reseller & White-Label: data mitra, komisi, payout, branding, dan custom domain|/saas/resellers]

## Menambah & mengelola reseller

Form reseller mencakup:

- **Identitas** — nama, kode referral unik (mis. `MAJU`), email, telepon, komisi (%).
- **Akun login** (opsional) — kaitkan dengan user SaaS ber-role reseller untuk dashboard `/reseller`.
- **Branding white-label** — nama brand, tagline, logo URL, favicon URL, login background, warna utama/sekunder/aksen, email from name/address, support email/phone, website, invoice prefix, email footer.
- **Custom domain** — domain white-label (mis. `pos.brandanda.id`) dengan verifikasi kepemilikan.

## Komisi & payout

- Komisi dari pembayaran tenant dengan kode referral reseller tercatat sebagai `commission`.
- Admin dapat menyetujui komisi dan mencatat payout ke reseller.
- Riwayat komisi, status approve/pay, dan payout tersedia di halaman reseller.

## Alur referral

1. Calon pelanggan membuka `/daftar?ref=MAJU` atau mengisi kode referral di form pendaftaran.
2. Tenant baru dikaitkan ke reseller.
3. Pembayaran invoice yang sah menghasilkan komisi sesuai persentase reseller.
4. Reseller dapat melihat ringkasan di dashboard `/reseller` (role reseller/superadmin).

## White-label runtime

- Saat custom domain reseller terverifikasi (atau tenant memiliki branding terverifikasi), landing publik, manifest PWA, dan metadata menyesuaikan nama/logo/warna brand.
- Landing publik tetap bisa diakses tanpa pairing license middleware untuk route publik yang diizinkan (`RequirePair` mengecualikan route publik landing/manifest/newsletter).
- Verifikasi domain menggunakan file/token di `/.well-known/saas-domain-verification/{token}` atau record DNS sesuai konfigurasi.

## Praktik aman

- Verifikasi kepemilikan domain sebelum mengaktifkan custom domain.
- Gunakan URL HTTPS untuk logo/favicon/background.
- Periksa kembali kontras warna brand agar teks tetap terbaca (aksesibilitas).
- Semua perubahan reseller tercatat di audit log platform.
