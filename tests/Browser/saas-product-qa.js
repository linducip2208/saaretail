/**
 * Browser QA untuk modul Product Management & Application Audit Dashboard.
 * Jalankan terhadap server lokal dengan database QA:
 *   QA_BASE=http://127.0.0.1:8790 QA_VIEWPORT=desktop QA_SAAS_EMAIL=... QA_SAAS_PASSWORD=... node tests/Browser/saas-product-qa.js
 * Viewport: desktop | tablet | mobile.
 */
import puppeteer from 'puppeteer-core';
import fs from 'node:fs';
import { fileURLToPath } from 'node:url';

const BASE = process.env.QA_BASE || 'http://127.0.0.1:8790';
const VIEWPORT = process.env.QA_VIEWPORT || 'desktop';
const EMAIL = process.env.QA_SAAS_EMAIL || 'qa-saas@example.test';
const PASSWORD = process.env.QA_SAAS_PASSWORD || 'qa-secret-123';
const VP = VIEWPORT === 'mobile' ? { width: 390, height: 844 }
    : VIEWPORT === 'tablet' ? { width: 768, height: 1024 }
    : { width: 1366, height: 900 };
const SHOTS = new URL('./shots/', import.meta.url);
fs.mkdirSync(SHOTS, { recursive: true });
const shot = (name) => fileURLToPath(new URL(`./shots/saas-${VIEWPORT}-${name}.png`, import.meta.url));

const results = [];
const errors = [];
let stepNo = 0;

function assert(cond, msg) { if (!cond) throw new Error(msg || 'assert gagal'); }

async function step(page, name, fn) {
    stepNo += 1;
    try {
        await fn();
        results.push({ step: stepNo, name, ok: true });
        console.log(`ok ${stepNo} - ${name}`);
    } catch (e) {
        results.push({ step: stepNo, name, ok: false, error: String((e && e.message) || e).slice(0, 400) });
        console.log(`FAIL ${stepNo} - ${name}: ${String((e && e.message) || e).slice(0, 240)}`);
        try { await page.screenshot({ path: shot(`fail-${stepNo}`) }); } catch {}
    }
}

const browser = await puppeteer.launch({
    executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe',
    headless: 'new',
    args: ['--no-sandbox', '--disable-dev-shm-usage', `--window-size=${VP.width},${VP.height}`],
});
const page = await browser.newPage();
await page.setViewport({ ...VP, isMobile: VIEWPORT === 'mobile', hasTouch: VIEWPORT !== 'desktop' });
page.on('pageerror', (e) => errors.push('pageerror: ' + String((e && e.message) || e).slice(0, 240)));
page.on('console', (m) => { if (m.type() === 'error') errors.push('console: ' + m.text().slice(0, 240)); });
page.on('requestfailed', (r) => errors.push('reqfail: ' + r.url().slice(0, 140)));
page.on('response', (r) => { if (r.status() >= 400) errors.push('http-' + r.status() + ' ' + r.url().slice(0, 140)); });

let productUrl = null;
let auditUrl = null;

await step(page, 'login superadmin ke /saas', async () => {
    await page.goto(BASE + '/saas/masuk', { waitUntil: 'networkidle0', timeout: 30000 });
    await page.waitForSelector('input[name=email]');
    await page.type('input[name=email]', EMAIL);
    await page.type('input[name=password]', PASSWORD);
    await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle0', timeout: 30000 }),
        page.click('button[type=submit]'),
    ]);
    assert(page.url().includes('/saas'), 'URL setelah login bukan /saas: ' + page.url());
    const sidebar = await page.$('#saasSidebar');
    assert(!!sidebar, 'sidebar SAAS CORE tidak ditemukan');
    await page.screenshot({ path: shot('dashboard') });
});

await step(page, 'dashboard produk menampilkan metrik, grafik, perbandingan, aktivitas audit', async () => {
    await page.goto(BASE + '/saas/products', { waitUntil: 'networkidle0', timeout: 30000 });
    const body = await page.evaluate(() => document.body.innerText);
    assert(body.includes('Product Management'), 'judul Product Management tidak ada');
    assert(body.includes('SAAS CORE') && body.includes('SAARetail') && body.includes('POS RestO'), 'produk utama tidak tampil');
    assert(body.includes('Perbandingan seluruh produk'), 'tabel perbandingan tidak ada');
    assert(body.includes('Aktivitas audit terbaru'), 'aktivitas audit tidak ada');
    assert((await page.$$('.chart-row')).length > 0, 'grafik audit tidak dirender');
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
    assert(overflow <= 3, 'overflow horizontal halaman: ' + overflow + 'px');
    await page.screenshot({ path: shot('products-dashboard'), fullPage: false });
});

await step(page, 'daftar produk: pencarian, filter, tabel, detail link', async () => {
    await page.goto(BASE + '/saas/products/list', { waitUntil: 'networkidle0', timeout: 30000 });
    await page.waitForSelector('input[name=q]');
    await page.type('input[name=q]', 'Resto');
    await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle0', timeout: 30000 }),
        page.click('form[action*="/saas/products/list"] button[type=submit]'),
    ]);
    const body = await page.evaluate(() => document.body.innerText);
    assert(body.includes('POS RestO'), 'hasil filter Resto tidak tampil');
    assert(!body.includes('POS Apotek'), 'filter tidak menyaring POS Apotek');
    await page.goto(BASE + '/saas/products/list', { waitUntil: 'networkidle0', timeout: 30000 });
    const links = await page.$$eval('a[href*="/saas/products/"]', (els) => els.map((a) => a.getAttribute('href')));
    assert(links.length > 0, 'link detail produk tidak ditemukan');
    const detail = links.find((h) => /\/saas\/products\/\d+$/.test(h));
    assert(!!detail, 'link detail numeric tidak ditemukan');
    productUrl = detail.startsWith('http') ? detail : BASE + detail;
});

await step(page, 'detail produk: tab Ringkasan/Repository/Version/Integration/Audit History', async () => {
    assert(!!productUrl, 'productUrl kosong');
    await page.goto(productUrl, { waitUntil: 'networkidle0', timeout: 30000 });
    const body = await page.evaluate(() => document.body.innerText);
    assert(body.includes('Ringkasan') && body.includes('Repository') && body.includes('Product Version') && body.includes('Integration Status') && body.includes('Audit History'), 'tab produk tidak lengkap');
    const expected = { 'tab-repository': 'Repository Management', 'tab-versions': 'Product Version', 'tab-integration': 'Integration Status', 'tab-audits': 'Audit History', 'tab-overview': 'Informasi Produk' };
    for (const [tab, text] of Object.entries(expected)) {
        await page.click(`[data-tab="${tab}"]`);
        const active = await page.$eval('#' + tab, (el, t) => el.classList.contains('active') && el.innerText.includes(t), text);
        assert(active, 'tab ' + tab + ' tidak aktif / konten tidak tampil');
    }
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
    assert(overflow <= 3, 'overflow horizontal detail produk: ' + overflow + 'px');
    await page.screenshot({ path: shot('product-detail') });
});

await step(page, 'audit history dan detail audit dapat dibuka', async () => {
    await page.goto(BASE + '/saas/audits', { waitUntil: 'networkidle0', timeout: 30000 });
    const body = await page.evaluate(() => document.body.innerText);
    assert(body.includes('Audit History'), 'halaman audit history tidak tampil');
    const links = await page.$$eval('a[href*="/saas/audits/"]', (els) => els.map((a) => a.getAttribute('href')));
    const detail = links.find((h) => /\/saas\/audits\/\d+$/.test(h));
    if (detail) {
        auditUrl = detail.startsWith('http') ? detail : BASE + detail;
        await page.goto(auditUrl, { waitUntil: 'networkidle0', timeout: 30000 });
        const ab = await page.evaluate(() => document.body.innerText);
        assert(ab.includes('Hasil per Kategori'), 'detail audit tidak menampilkan kategori');
        assert(ab.includes('Architecture & Code Quality'), 'kategori audit tidak lengkap');
        await page.screenshot({ path: shot('audit-detail') });
    }
});

await step(page, 'form buat audit manual merender 13 kategori', async () => {
    await page.goto(BASE + '/saas/audits/create', { waitUntil: 'networkidle0', timeout: 30000 });
    const rows = await page.$$eval('tbody tr', (els) => els.length);
    assert(rows === 13, 'jumlah kategori form audit bukan 13: ' + rows);
    const body = await page.evaluate(() => document.body.innerText);
    assert(body.includes('SAAS CORE Integration Readiness'), 'kategori integrasi tidak ada');
    await page.screenshot({ path: shot('audit-create') });
});

if (VIEWPORT === 'mobile') {
    await step(page, 'sidebar mobile dapat dibuka/ditutup', async () => {
        await page.goto(BASE + '/saas/products', { waitUntil: 'networkidle0', timeout: 30000 });
        await page.waitForSelector('#sidebarToggle', { visible: true });
        await page.click('#sidebarToggle');
        await new Promise((r) => setTimeout(r, 350));
        const open = await page.$eval('#saasSidebar', (el) => el.classList.contains('open'));
        assert(open, 'sidebar mobile tidak terbuka');
        await page.evaluate(() => document.getElementById('sidebarBackdrop').click());
        await new Promise((r) => setTimeout(r, 350));
        const closed = await page.$eval('#saasSidebar', (el) => !el.classList.contains('open'));
        assert(closed, 'sidebar mobile tidak tertutup');
        await page.screenshot({ path: shot('mobile-sidebar') });
    });
}

await browser.close();

const failed = results.filter((r) => !r.ok);
const realErrors = errors.filter((e) => !e.includes('favicon'));
console.log(JSON.stringify({ viewport: VIEWPORT, passed: results.length - failed.length, failed: failed.length, jsErrors: realErrors, results }, null, 2));
if (failed.length > 0 || realErrors.length > 0) process.exit(1);
