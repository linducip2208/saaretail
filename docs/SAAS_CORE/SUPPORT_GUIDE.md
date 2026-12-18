# SUPPORT CENTER GUIDE

## Tenant (`/app/workspace/support`)
- Buat tiket: subjek, kategori, prioritas (`low/normal/high/urgent`), pesan awal.
- Lihat daftar tiket + status; buka tiket untuk percakapan.
- Balas tiket (teks + lampiran opsional maks 5MB: pdf/png/jpg/jpeg/webp/txt/zip).
- Tutup tiket sendiri.
- Baca Knowledge Base publik tenant (`/app/workspace/kb/{article}`).

## Admin (`/saas/support`, permission `support.manage`)
- Daftar tiket dengan filter status/prioritas, jumlah pesan, assignee.
- Detail tiket: ubah status (`open/pending/resolved/closed`), prioritas, assignee staf.
- Balas publik (terlihat tenant, memicu notifikasi `support.reply`) atau catatan internal
  (`is_internal`, TIDAK pernah ditampilkan ke tenant).
- Lampiran pesan dapat diunduh admin/tenant yang berhak (otorisasi kepemilikan tiket).
- Knowledge Base: tambah/ubah/hapus artikel + toggle `published`.

## Keamanan
- Tenant hanya bisa mengakses tiket milik `tenant_id`-nya (404 untuk tiket tenant lain).
- Pesan internal difilter di query tenant (`is_internal=false`).
- Lampiran disimpan di disk `local` (private) dengan nama UUID + ekstensi dari file;
  download hanya via route berotorisasi.

## Tabel central
`support_tickets`, `support_ticket_messages`, `knowledge_base_articles`.

## Test
`CommercialOpsTest::test_support_center_tenant_and_admin_flow`.
