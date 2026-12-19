/**
 * QA otomasi landing publik: responsif, aksesibilitas dasar, PWA, console error,
 * dan proxy Core Web Vitals (LCP/CLS) via Playwright Chromium headless.
 *
 * Jalankan:
 *   php artisan serve --host=127.0.0.1 --port=8123
 *   node tests/Browser/landing-qa.mjs
 * Env opsional: QA_BASE (default http://127.0.0.1:8123), QA_SHOTS_DIR.
 */
import { chromium } from 'playwright';
import fs from 'node:fs';
import path from 'node:path';

const BASE = (process.env.QA_BASE || 'http://127.0.0.1:8123').replace(/\/$/, '');
const SHOTS_DIR = process.env.QA_SHOTS_DIR || path.join(process.env.TEMP || '/tmp', 'opencode', 'landing-qa');
fs.mkdirSync(SHOTS_DIR, { recursive: true });

const viewports = [
  ['desktop', { width: 1366, height: 900 }],
  ['tablet', { width: 768, height: 1024 }],
  ['mobile', { width: 390, height: 844 }],
];
const paths = ['/', '/produk', '/harga/pos-retail', '/fitur', '/tentang', '/kontak', '/wawasan'];

const browser = await chromium.launch({ headless: true });
const failures = [];
const rows = [];

for (const [vpName, viewport] of viewports) {
  const context = await browser.newContext({ viewport });
  const page = await context.newPage();
  await page.addInitScript(() => {
    window.__vitals = { lcp: 0, cls: 0 };
    try {
      new PerformanceObserver((list) => {
        for (const entry of list.getEntries()) window.__vitals.lcp = Math.max(window.__vitals.lcp, entry.startTime || 0);
      }).observe({ type: 'largest-contentful-paint', buffered: true });
      new PerformanceObserver((list) => {
        for (const entry of list.getEntries()) if (!entry.hadRecentInput) window.__vitals.cls += entry.value || 0;
      }).observe({ type: 'layout-shift', buffered: true });
    } catch (e) {}
  });
  for (const pathName of paths) {
    const url = BASE + pathName;
    const errors = [];
    page.removeAllListeners('console');
    page.removeAllListeners('pageerror');
    page.on('console', (m) => { if (m.type() === 'error') errors.push(m.text().slice(0, 200)); });
    page.on('pageerror', (e) => errors.push('PAGEERROR ' + String(e.message || e).slice(0, 200)));
    let res;
    try {
      res = await page.goto(url, { waitUntil: 'networkidle', timeout: 30000 });
      await page.waitForTimeout(350);
    } catch (e) {
      failures.push(`${vpName} ${pathName}: navigation error ${e.message}`);
      continue;
    }
    const status = res ? res.status() : 0;
    const audit = await page.evaluate(() => {
      const textOf = (el) => (el.getAttribute('aria-label') || el.getAttribute('title') || el.textContent || '').trim();
      const controls = [...document.querySelectorAll('input:not([type="hidden"]), select, textarea')].filter((el) => {
        const cs = getComputedStyle(el);
        const r = el.getBoundingClientRect();
        return cs.display !== 'none' && cs.visibility !== 'hidden' && r.width > 0 && r.height > 0;
      });
      const missingLabels = controls.filter((el) => {
        if (el.getAttribute('aria-label') || el.getAttribute('aria-labelledby')) return false;
        if (el.id) {
          const escaped = window.CSS && CSS.escape ? CSS.escape(el.id) : el.id.replace(/"/g, '\\"');
          if (document.querySelector(`label[for="${escaped}"]`)) return false;
        }
        if (el.closest('label')) return false;
        return true;
      }).map((el) => `${el.tagName.toLowerCase()}${el.name ? `[name=${el.name}]` : ''}${el.id ? `#${el.id}` : ''}`);
      const imgsNoAlt = [...document.querySelectorAll('img')].filter((el) => !el.hasAttribute('alt')).map((el) => el.src);
      const namelessButtons = [...document.querySelectorAll('button, [role="button"]')].filter((el) => textOf(el) === '').map((el) => el.outerHTML.slice(0, 80));
      const namelessLinks = [...document.querySelectorAll('a')].filter((el) => textOf(el) === '').map((el) => (el.getAttribute('href') || '').slice(0, 80));
      const headings = [...document.querySelectorAll('h1,h2,h3,h4,h5,h6')].map((el) => Number(el.tagName.slice(1)));
      const jump = headings.some((lvl, i) => i > 0 && lvl > headings[i - 1] + 1);
      return {
        sw: document.documentElement.scrollWidth,
        cw: document.documentElement.clientWidth,
        template: document.documentElement.getAttribute('data-template'),
        lang: document.documentElement.getAttribute('lang'),
        title: (document.title || '').trim(),
        viewportMeta: !!document.querySelector('meta[name="viewport"]'),
        manifest: !!document.querySelector('link[rel="manifest"]'),
        themeColor: !!document.querySelector('meta[name="theme-color"]'),
        h1: document.querySelectorAll('h1').length,
        headingJump: jump,
        missingLabels,
        imgsNoAlt,
        namelessButtons,
        namelessLinks,
        lcp: Math.round((window.__vitals && window.__vitals.lcp) || 0),
        cls: Number((((window.__vitals && window.__vitals.cls) || 0).toFixed(4))),
      };
    });
    const issues = [];
    if (status !== 200) issues.push(`status=${status}`);
    if (audit.sw > audit.cw) issues.push(`overflow ${audit.sw}>${audit.cw}`);
    if (errors.length) issues.push(`console=${errors.length}`);
    if (audit.lang !== 'id') issues.push('lang!=');
    if (!audit.title) issues.push('title kosong');
    if (!audit.viewportMeta) issues.push('viewport meta hilang');
    if (!audit.manifest) issues.push('manifest hilang');
    if (!audit.themeColor) issues.push('theme-color hilang');
    if (pathName === '/' && audit.h1 !== 1) issues.push(`h1=${audit.h1}`);
    if (audit.headingJump) issues.push('heading jump');
    if (audit.missingLabels.length) issues.push(`control tanpa label=${audit.missingLabels.length}`);
    if (audit.imgsNoAlt.length) issues.push(`img tanpa alt=${audit.imgsNoAlt.length}`);
    if (audit.namelessButtons.length) issues.push(`button tanpa nama=${audit.namelessButtons.length}`);
    if (audit.namelessLinks.length) issues.push(`link tanpa nama=${audit.namelessLinks.length}`);
    if (issues.length) failures.push(`${vpName} ${pathName}: ${issues.join('; ')}`);

    rows.push({ vp: vpName, path: pathName, status, ...audit, errors: errors.length, issues });
    if (pathName === '/' || pathName === '/kontak') {
      await page.screenshot({ path: path.join(SHOTS_DIR, `${vpName}${pathName === '/' ? '-home' : '-kontak'}-${audit.template || 'tpl'}.png`), fullPage: false });
    }
  }
  await context.close();
}
await browser.close();

for (const r of rows) {
  console.log(`${r.status} ${r.vp.padEnd(7)} ${r.path.padEnd(18)} tpl=${(r.template || '-').padEnd(7)} sw=${r.sw}/${r.cw} lcp=${r.lcp}ms cls=${r.cls} errors=${r.errors} ${r.issues.length ? 'ISSUES: ' + r.issues.join('; ') : 'OK'}`);
}
if (failures.length) {
  console.error(`\nQA FAILURES (${failures.length}):`);
  failures.forEach((f) => console.error(' - ' + f));
  process.exit(1);
}
console.log(`\nQA LULUS: ${rows.length} halaman x viewport diperiksa; screenshot di ${SHOTS_DIR}`);
