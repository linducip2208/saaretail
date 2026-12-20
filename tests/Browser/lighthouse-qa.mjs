/**
 * Audit Lighthouse (Performance, Accessibility, Best Practices, SEO) untuk
 * halaman publik & dokumentasi, dijalankan lokal via Chrome headless.
 *
 * Jalankan:
 *   php artisan serve --host=127.0.0.1 --port=8123
 *   node tests/Browser/lighthouse-qa.mjs
 * Env opsional: QA_BASE, QA_LH_PATHS (pisahkan koma), QA_LH_FORM_FACTOR
 *   (mobile|desktop), QA_LH_MIN_PERF / _A11Y / _BP / _SEO, QA_LH_OUT_DIR.
 */
import lighthouse from 'lighthouse';
import desktopConfig from 'lighthouse/core/config/lr-desktop-config.js';
import * as chromeLauncher from 'chrome-launcher';
import fs from 'node:fs';
import path from 'node:path';
import os from 'node:os';

const BASE = (process.env.QA_BASE || 'http://localhost:8123').replace(/\/$/, '');
const PATHS = (process.env.QA_LH_PATHS || '/,/produk,/harga/pos-retail,/docs,/docs/start/ringkasan').split(',').map((p) => p.trim()).filter(Boolean);
const FORM_FACTOR = process.env.QA_LH_FORM_FACTOR || 'mobile';
const OUT_DIR = process.env.QA_LH_OUT_DIR || path.join(os.tmpdir(), 'opencode', 'lighthouse-qa');
const MIN = {
  performance: Number(process.env.QA_LH_MIN_PERF || (FORM_FACTOR === 'desktop' ? 80 : 55)),
  accessibility: Number(process.env.QA_LH_MIN_A11Y || 95),
  'best-practices': Number(process.env.QA_LH_MIN_BP || 90),
  seo: Number(process.env.QA_LH_MIN_SEO || 90),
};
fs.mkdirSync(OUT_DIR, { recursive: true });

const chromePath = process.env.CHROME_PATH || (fs.existsSync('C:/Program Files/Google/Chrome/Application/chrome.exe') ? 'C:/Program Files/Google/Chrome/Application/chrome.exe' : undefined);
const chrome = await chromeLauncher.launch({
  chromePath,
  chromeFlags: ['--headless=new', '--no-sandbox', '--disable-gpu', '--disable-dev-shm-usage'],
});

const failures = [];
const summary = [];
const configForRun = FORM_FACTOR === 'desktop'
  ? {
      ...desktopConfig,
      settings: {
        ...desktopConfig.settings,
        skipAudits: ['is-on-https', 'redirects-http', 'bf-cache'],
      },
    }
  : undefined;
try {
  for (const p of PATHS) {
    const url = BASE + p;
    const flags = {
      port: chrome.port,
      output: 'json',
      logLevel: 'error',
      onlyCategories: ['performance', 'accessibility', 'best-practices', 'seo'],
      formFactor: FORM_FACTOR,
      // Lingkungan lokal HTTP + proxy/antivirus dapat menyuntik request http;
      // HTTPS produksi ditangani Nginx. Audit ini di-skip agar skor BP jujur.
      skipAudits: ['is-on-https', 'redirects-http'],
    };
    if (FORM_FACTOR === 'desktop') {
      flags.screenEmulation = { disabled: true };
    }
    let result = await lighthouse(url, flags, configForRun);
    // Trace kadang gagal terekam (NO_NAVSTART) pada server lokal; coba ulang.
    for (let attempt = 0; attempt < 3 && result.lhr.runtimeError; attempt++) {
      await new Promise((r) => setTimeout(r, 1000));
      result = await lighthouse(url, flags, configForRun);
    }
    const lhr = result.lhr;
    const scores = Object.fromEntries(Object.entries(lhr.categories).map(([k, v]) => [k, Math.round((v.score ?? 0) * 100)]));
    const m = (id) => lhr.audits[id]?.displayValue || '-';
    const row = {
      path: p,
      scores,
      metrics: { fcp: m('first-contentful-paint'), lcp: m('largest-contentful-paint'), tbt: m('total-blocking-time'), cls: m('cumulative-layout-shift'), si: m('speed-index') },
    };
    summary.push(row);
    const bad = Object.entries(MIN).filter(([k, min]) => (scores[k] ?? 0) < min);
    if (bad.length) failures.push(`${p}: ${bad.map(([k, min]) => `${k}=${scores[k]}<${min}`).join(', ')}`);
    const auditFails = Object.values(lhr.audits)
      .filter((a) => a.score !== null && a.score !== undefined && a.score < 0.9 && !['informative', 'notApplicable', 'manual'].includes(a.scoreDisplayMode) && a.scoreDisplayMode !== 'notApplicable')
      .map((a) => a.id);
    const fileName = (FORM_FACTOR + p.replace(/[^a-z0-9]+/gi, '-').replace(/^-|-$/g, '') || 'home') + '.json';
    fs.writeFileSync(path.join(OUT_DIR, fileName), JSON.stringify(lhr, null, 2));
    console.log(`${p.padEnd(26)} perf=${String(scores.performance).padStart(3)} a11y=${String(scores.accessibility).padStart(3)} bp=${String(scores['best-practices']).padStart(3)} seo=${String(scores.seo).padStart(3)} | FCP=${row.metrics.fcp} LCP=${row.metrics.lcp} TBT=${row.metrics.tbt} CLS=${row.metrics.cls} | below90=${auditFails.slice(0, 8).join(',') || '-'}`);
  }
} finally {
  chrome.kill();
}

console.log(`\nRingkasan (${FORM_FACTOR}) disimpan ke ${OUT_DIR}`);
if (failures.length) {
  console.error(`LIGHTHOUSE FAILURES (${failures.length}):`);
  failures.forEach((f) => console.error(' - ' + f));
  process.exit(1);
}
console.log('LIGHTHOUSE LULUS: semua ambang terpenuhi');
