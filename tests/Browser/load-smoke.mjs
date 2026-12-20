/**
 * Smoke test beban lokal (bukan pengganti uji beban staging/produksi):
 * kirim sejumlah request paralel ke halaman publik/dokumentasi dan pastikan
 * tidak ada error 5xx / network error serta catat latensi p50/p95.
 *
 * Jalankan:
 *   php artisan serve --host=127.0.0.1 --port=8123
 *   node tests/Browser/load-smoke.mjs
 * Env opsional: QA_BASE, QA_LOAD_REQUESTS (default 80), QA_LOAD_CONCURRENCY (default 8).
 */
const BASE = (process.env.QA_BASE || 'http://127.0.0.1:8123').replace(/\/$/, '');
const TOTAL = Number(process.env.QA_LOAD_REQUESTS || 80);
const CONCURRENCY = Math.max(1, Number(process.env.QA_LOAD_CONCURRENCY || 8));
const paths = ['/', '/produk', '/harga/pos-retail', '/fitur', '/tentang', '/kontak', '/wawasan', '/docs', '/docs/start/ringkasan', '/daftar'];

let next = 0;
const results = [];
const errors = [];

async function worker() {
  while (next < TOTAL) {
    const idx = next++;
    const pathName = paths[idx % paths.length];
    const started = performance.now();
    try {
      const res = await fetch(BASE + pathName, { headers: { Accept: 'text/html' } });
      const ms = performance.now() - started;
      // Body harus dikonsumsi agar koneksi selesai.
      const len = (await res.text()).length;
      results.push({ pathName, status: res.status, ms, len });
      if (res.status >= 400) errors.push(`${pathName} HTTP ${res.status}`);
      if (res.status === 200 && len < 200) errors.push(`${pathName} body terlalu pendek (${len})`);
    } catch (e) {
      errors.push(`${pathName} ${String(e.message || e).slice(0, 120)}`);
    }
  }
}

await Promise.all(Array.from({ length: CONCURRENCY }, () => worker()));

const sorted = results.map((r) => r.ms).sort((a, b) => a - b);
const pct = (p) => sorted.length ? sorted[Math.min(sorted.length - 1, Math.floor((p / 100) * sorted.length))].toFixed(1) : '-';
const avg = sorted.length ? (sorted.reduce((a, b) => a + b, 0) / sorted.length).toFixed(1) : '-';
console.log(`load-smoke: requests=${TOTAL} concurrency=${CONCURRENCY} ok=${results.filter((r) => r.status === 200).length} errors=${errors.length} avg=${avg}ms p50=${pct(50)}ms p95=${pct(95)}ms max=${pct(100)}ms`);
if (errors.length) {
  console.error(errors.slice(0, 10).join('\n'));
  process.exit(1);
}
