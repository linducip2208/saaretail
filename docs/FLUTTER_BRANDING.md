# Panduan Branding Flutter — POS Retail

Aplikasi kasir Android (repo terpisah `posretailflutter`) memakai API v1 backend ini.
Dokumen ini menjelaskan cara branding global dikonsumsi + yang harus dilakukan
pada build-time (tidak bisa diubah dari server).

## 1. Endpoint brand (runtime, read-only)

`GET /api/v1/brand` — publik (tanpa token), tetap dijaga lisensi
(403 `LICENSE_REQUIRED` bila instalasi belum pairing; lolos di dev bypass).

Respons:

```json
{
  "data": {
    "business_name": "Toko Maju Jaya",
    "legal_name": "PT Maju Jaya Abadi",
    "logo_url": "https://toko.test/storage/settings/xxx.png",
    "favicon_url": "https://toko.test/storage/settings/yyy.png",
    "primary_color": "#4F46E5",
    "secondary_color": "#1D4ED8",
    "accent_color": "#F59E0B",
    "contact_email": "halo@toko.test",
    "phone": "021-...",
    "whatsapp": "62812...",
    "address": "...",
    "android_package": "com.posretail.pos_retail",
    "play_url": "https://play.google.com/store/apps/details?id=..."
  }
}
```

Tidak ada secret di respons ini (tanpa signature, key, atau data lisensi).

## 2. Perilaku yang wajib diimplementasikan di Flutter

1. **Fetch sekali** saat splash/login, simpan ke penyimpanan lokal (cache).
2. **Tampilkan cache** bila offline atau endpoint gagal — jangan blokir login/kasir.
3. **Transaksi offline tidak boleh bergantung** pada endpoint ini maupun status lisensi server.
4. Refresh brand saat online kembali (interval wajar, mis. 24 jam).
5. Warna: pakai `primary_color` untuk AppBar/tombol utama; fallback ke default bila format tidak valid.

Contoh Dart (ilustratif):

```dart
// Ambil brand, fallback ke cache lokal bila gagal/offline.
Future<Map<String, dynamic>> loadBrand(String baseUrl) async {
  final box = await openBrandBox(); // penyimpanan lokal
  try {
    final res = await http.get(Uri.parse('$baseUrl/api/v1/brand'))
        .timeout(const Duration(seconds: 10));
    if (res.statusCode == 200) {
      final data = jsonDecode(res.body)['data'];
      await box.put('brand', data);
      return data;
    }
  } catch (_) {}
  return box.get('brand', defaultValue: defaultBrand);
}
```

## 3. Yang TIDAK bisa diubah dari server (build-time per brand)

| Item | Diubah di | Keterangan |
|---|---|---|
| Application ID / package | `android/app/build.gradle` (`applicationId`) | Harus sama dengan listing Play; ganti = aplikasi baru di Play |
| App icon | `android/app/src/main/res/mipmap-*` | Generate per brand |
| App name launcher | `AndroidManifest.xml` `android:label` | |
| Splash screen native | `launch_background.xml` + drawable | Ganti logo per brand |
| Base URL API | konstanta `baseUrl` (lihat DEPLOYMENT.md §9) | `https://domain-buyer/api/v1` |
| Signing key | keystore buyer | Wajib keystore sendiri per brand |

Prosedur per brand baru: duplikat konfigurasi Android → ganti 6 item di atas →
`flutter build appbundle --release` → upload ke Play Console akun brand tersebut.

## 4. Checklist rilis per brand

- [ ] `applicationId` sesuai listing Play.
- [ ] Ikon, label, splash sesuai logo brand (dari admin: Website & Brand → Identitas Brand).
- [ ] `baseUrl` menunjuk domain instalasi buyer (HTTPS).
- [ ] Uji: fresh install offline → splash menampilkan brand cache; transaksi tersimpan antrean sync.
- [ ] Halaman privacy di aplikasi menaut ke `https://domain-buyer/privacy`.
