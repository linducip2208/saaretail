/**
 * Browser QA nyata untuk single UI Tillora (headless Chrome via puppeteer-core).
 * Jalankan: 1) php artisan serve --host=127.0.0.1 --port=8765
 *           2) node tests/Browser/tillora-qa.js
 * Memakai akun demo owner@pos-retail.test / password pada database lokal.
 * Membuat 1 halaman CMS draft unik per run lalu MENGHAPUSNYA kembali.
 */
import puppeteer from 'puppeteer-core';
import fs from 'node:fs';
import { fileURLToPath } from 'node:url';

const shot = (name) => fileURLToPath(new URL(`./shots/${MOBILE ? 'm-' : (VIEWPORT === 'tablet' ? 't-' : '')}${name}`, import.meta.url));

const BASE = process.env.QA_BASE || 'http://127.0.0.1:8765';
const SHOTS = new URL('./shots/', import.meta.url);
const VIEWPORT = process.env.QA_VIEWPORT || 'desktop';
const MOBILE = VIEWPORT === 'mobile';
const VP = MOBILE ? { width: 390, height: 844 }
    : VIEWPORT === 'tablet' ? { width: 768, height: 1024 }
    : { width: 1366, height: 900 };
const IS_TOUCH = VIEWPORT !== 'desktop';
fs.mkdirSync(SHOTS, { recursive: true });

const results = [];
const errors = [];
let stepNo = 0;

async function step(page, name, fn) {
  stepNo += 1;
  try {
    await fn();
    results.push({ step: stepNo, name, ok: true });
    console.log(`ok ${stepNo} - ${name}`);
  } catch (e) {
    results.push({ step: stepNo, name, ok: false, error: String((e && e.message) || e).slice(0, 300) });
    console.log(`FAIL ${stepNo} - ${name}: ${String((e && e.message) || e).slice(0, 200)}`);
    try { await page.screenshot({ path: shot(`fail-${stepNo}.png`, SHOTS) }); } catch {}
  }
}

function assert(cond, msg) {
  if (!cond) throw new Error(msg || 'assert gagal');
}

async function clickAndNav(page, selector) {
  await page.waitForSelector(selector, { visible: true });
  await page.evaluate((sel) => {
    const el = document.querySelector(sel);
    if (el) el.scrollIntoView({ block: 'center' });
  }, selector);
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'load', timeout: 30000 }),
    page.click(selector),
  ]);
}

const TAG = Date.now();
const TITLE = `QA Browser ${TAG}`;
const SLUG = `qa-browser-${TAG}`;

const browser = await puppeteer.launch({
  executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe',
  headless: 'new',
  args: ['--no-sandbox', '--disable-dev-shm-usage', `--window-size=${VP.width},${VP.height}`],
});
const page = await browser.newPage();
await page.setViewport({ ...VP, isMobile: MOBILE, hasTouch: IS_TOUCH });
page.on('pageerror', (e) => errors.push('pageerror: ' + String((e && e.message) || e).slice(0, 200)));
page.on('console', (m) => { if (m.type() === 'error') errors.push('console: ' + m.text().slice(0, 200)); });
page.on('requestfailed', (r) => errors.push('reqfail: ' + r.url().slice(0, 120)));
page.on('response', (r) => { if (r.status() >= 400) errors.push('http-' + r.status() + ' ' + r.url().slice(0, 140)); });

// 1. Login (identitas pusat; bila akun multi-toko → pilih toko pertama)
await step(page, 'login owner -> /app', async () => {
  await page.goto(BASE + '/login', { waitUntil: 'networkidle0' });
  await page.waitForSelector('input[name=email]');
  await page.type('input[name=email]', 'owner@pos-retail.test');
  await page.type('input[name=password]', 'password');
  await clickAndNav(page, 'button[type=submit]');
  if (page.url().includes('/pilih-toko') || page.url().includes('/lanjut')) {
    const buttons = await page.$$('form[action*="pilih-toko"] button[type=submit]');
    assert(buttons.length > 0, 'tidak ada tombol pilih toko');
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'networkidle0' }),
      buttons[0].click(),
    ]);
  }
  assert(page.url().endsWith('/app'), 'tidak mendarat di /app: ' + page.url());
  await page.screenshot({ path: shot('01-dashboard.png', SHOTS) });
});

// 2. Dashboard website
await step(page, 'dashboard website', async () => {
  await page.goto(BASE + '/app/website', { waitUntil: 'networkidle0' });
  const t = await page.title();
  assert(t.includes('Website'), 'judul salah: ' + t);
  const body = await page.content();
  assert(body.includes('Dashboard Website'), 'dashboard tidak tampil');
  assert(!body.includes('fi-sidebar'), 'layout Filament bocor');
  await page.screenshot({ path: shot('02-website.png', SHOTS) });
});

// 3. Buat halaman draft via RTE
await step(page, 'buat halaman draft (RTE)', async () => {
  await page.goto(BASE + '/app/website/pages/baru', { waitUntil: 'networkidle0' });
  await page.type('input[name=title]', TITLE);
  const area = await page.waitForSelector('[data-rte-area]');
  await area.click();
  await area.type('Konten pratinjau browser.');
  await clickAndNav(page, 'form[action$="/app/website/pages"] button[type=submit], form[action*="website.pages"] button[type=submit]');
  assert(page.url().includes('/app/website/pages'), 'tidak kembali ke daftar: ' + page.url());
});

// 4. Pratinjau draf
await step(page, 'pratinjau draf', async () => {
  const p2 = await browser.newPage();
  const resp = await p2.goto(`${BASE}/app/website/pages/${SLUG}/pratinjau`, { waitUntil: 'networkidle0' });
  assert(resp.status() === 200, 'pratinjau status ' + resp.status());
  const txt = await p2.content();
  assert(txt.includes('Konten pratinjau browser'), 'konten draf tidak tampil');
  await p2.close();
});

// 5. Media upload
await step(page, 'upload media', async () => {
  const pngUrl = new URL('./pixel.png', SHOTS);
  if (!fs.existsSync(pngUrl)) {
    fs.writeFileSync(pngUrl, Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64'));
  }
  await page.goto(BASE + '/app/website/media', { waitUntil: 'networkidle0' });
  const input = await page.$('input[name="files[]"]');
  assert(input, 'input multi-file hilang');
  await input.uploadFile(fileURLToPath(pngUrl));
  await clickAndNav(page, 'form[action$="/app/website/media"] button[type=submit]');
  const body = await page.content();
  assert(body.includes('pixel.png'), 'file tidak muncul di daftar');
});

// 6. Brand (baca) + site (simpan tanpa ubah)
await step(page, 'brand + site tersimpan', async () => {
  await page.goto(BASE + '/app/website/brand', { waitUntil: 'networkidle0' });
  assert((await page.content()).includes('Identitas brand'), 'halaman brand hilang');
  await page.screenshot({ path: shot('03-brand.png', SHOTS) });
  await page.goto(BASE + '/app/website/site', { waitUntil: 'networkidle0' });
  await clickAndNav(page, 'form[action$="/app/website/site"] button[type=submit]');
  assert((await page.content()).includes('Pengaturan website'), 'gagal simpan site');
});

// 7. Hapus halaman QA (bersih-bersih) — langsung via slug, tanpa cari baris
await step(page, 'hapus halaman QA', async () => {
  const st = await page.evaluate(async (slug) => {
    const t = document.querySelector('input[name=_token]')?.value || '';
    const fd = new FormData();
    fd.append('_token', t);
    fd.append('_method', 'DELETE');
    try {
      const r = await fetch(`/app/website/pages/${slug}`, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      return 'ok-' + r.status + '-' + r.url;
    } catch (e) {
      return 'err';
    }
  }, SLUG);
  assert(st.startsWith('ok-200-') && st.includes('/app/website/pages'), 'hapus: ' + st);
  // 404 publik dicek via Node (agar tidak mengotori console browser).
  const goneRes = await fetch(`${BASE}/halaman/${SLUG}`, { redirect: 'manual' });
  assert(goneRes.status === 404, 'halaman masih publik: ' + goneRes.status);
});

// 8. Semua menu website terbuka 200 (tanpa tombol mati)
await step(page, 'semua menu website 200', async () => {
  for (const u of ['/app/website', '/app/website/brand', '/app/website/site', '/app/website/pages', '/app/website/articles', '/app/website/banners', '/app/website/menus', '/app/website/media', '/app/website/license', '/app/blog-posts']) {
    const r = await page.goto(BASE + u, { waitUntil: 'networkidle0' });
    assert(r.status() === 200, `${u} -> ${r.status()}`);
  }
});

// 9. Logout
await step(page, 'logout -> /login', async () => {
  await page.evaluate(async () => {
    const t = document.querySelector('input[name=_token]')?.value || '';
    await fetch('/logout', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: '_token=' + encodeURIComponent(t) });
  });
  await page.goto(BASE + '/app', { waitUntil: 'networkidle0' });
  assert(page.url().includes('/login'), 'tidak kembali ke login: ' + page.url());
});

await browser.close();
const failed = results.filter((r) => !r.ok);
const realErrors = [...new Set(errors)].slice(0, 20);
console.log(JSON.stringify({ passed: results.length - failed.length, failed: failed.length, results, jsErrors: realErrors }, null, 1));
if (failed.length || realErrors.length) process.exitCode = 1;
