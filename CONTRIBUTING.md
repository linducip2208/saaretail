# Contributing — SAAS CORE Monorepo

- Monorepo berisi enam aplikasi independen (`apps/*`) + shared packages (`packages/*`).
- Jangan menyalin/merge kode atau database legacy secara langsung; gunakan sebagai referensi
  spesifikasi dan buat implementasi baru yang teruji.
- Setiap perubahan wajib: migration aditif, test unit/feature/isolasi, update dokumentasi,
  changelog, dan regression suite hijau.
- Tidak ada commit `.env`/secret; tidak ada force push; branch kerja `main`.
- Ikuti siklus eksekusi: AUDIT → PLAN → IMPLEMENT → TEST → SECURITY AUDIT → REGRESSION →
  DOCUMENT → NEXT MODULE.
