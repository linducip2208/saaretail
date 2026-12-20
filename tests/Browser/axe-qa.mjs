/**
 * Audit aksesibilitas otomatis (axe-core / WCAG 2.1 A+AA) untuk halaman publik,
 * dokumentasi, dan panel admin /saas via Playwright Chromium headless.
 *
 * Jalankan:
 *   php artisan serve --host=127.0.0.1 --port=8123
 *   node tests/Browser/axe-qa.mjs
 * Env opsional: QA_BASE (default http://127.0.0.1:8123),
 *   QA_SAAS_EMAIL, QA_SAAS_PASSWORD, QA_AXE_MAX_SERIOUS (default 0).
 */
import { chromium } from 'playwright';
import AxeBuilder from '@axe-core/playwright';

const BASE = (process.env.QA_BASE || 'http://127.0.0.1:8123').replace(/\/$/, '');
const EMAIL = process.env.QA_SAAS_EMAIL || 'superadmin@pos-retail.test';
const PASSWORD = process.env.QA_SAAS_PASSWORD || 'password';
const MAX_SERIOUS = Number(process.env.QA_AXE_MAX_SERIOUS || 0);

const publicPaths = [
  '/', '/produk', '/harga/pos-retail', '/fitur', '/solusi', '/tentang', '/kontak', '/wawasan', '/daftar',
  '/docs', '/docs/start', '/docs/start/ringkasan', '/docs/tenant/tambah-user-dan-scope',
];
const saasPaths = ['/saas', '/saas/tenants', '/saas/products', '/saas/plans', '/saas/cms', '/saas/rbac', '/saas/billing'];
const tenantPaths = ['/app', '/app/workspace', '/app/team/users', '/app/team/undangan'];

const browser = await chromium.launch({ headless: true });
const rows = [];
const failures = [];

async function audit(page, label, url) {
  const res = await page.goto(url, { waitUntil: 'networkidle', timeout: 30000 });
  await page.waitForTimeout(150);
  const status = res ? res.status() : 0;
  const results = await new AxeBuilder({ page })
    .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
    .analyze();
  const violations = results.violations.map((v) => ({
    id: v.id,
    impact: v.impact || 'minor',
    nodes: v.nodes.length,
    help: v.help,
    sample: v.nodes[0]?.target?.join(' ') || '',
  }));
  const serious = violations.filter((v) => v.impact === 'serious' || v.impact === 'critical');
  rows.push({ label, status, serious, all: violations });
  if (status !== 200) failures.push(`${label}: status=${status}`);
  for (const v of serious) {
    failures.push(`${label}: [${v.impact}] ${v.id} x${v.nodes} (${v.sample})`);
  }
  console.log(`${status} ${label.padEnd(38)} violations=${violations.length} serious/critical=${serious.length} ${serious.map((v) => `${v.id}x${v.nodes}`).join(', ') || 'OK'}`);
}

const pubCtx = await browser.newContext({ viewport: { width: 1366, height: 900 } });
const pubPage = await pubCtx.newPage();
for (const p of publicPaths) {
  await audit(pubPage, p, BASE + p);
}
await pubCtx.close();

const saasCtx = await browser.newContext({ viewport: { width: 1366, height: 900 } });
const saasPage = await saasCtx.newPage();
await saasPage.goto(BASE + '/saas/masuk', { waitUntil: 'networkidle' });
await saasPage.fill('input[name=email]', EMAIL);
await saasPage.fill('input[name=password]', PASSWORD);
await Promise.all([
  saasPage.waitForNavigation({ waitUntil: 'networkidle' }),
  saasPage.click('button[type=submit]'),
]);
for (const p of saasPaths) {
  await audit(saasPage, p, BASE + p);
}
await saasCtx.close();

if (process.env.QA_TENANT_OFF !== '1') {
  const tenantCtx = await browser.newContext({ viewport: { width: 1366, height: 900 } });
  const tenantPage = await tenantCtx.newPage();
  await tenantPage.goto(BASE + '/login', { waitUntil: 'networkidle' });
  await tenantPage.fill('input[name=email]', process.env.QA_TENANT_EMAIL || 'owner@pos-retail.test');
  await tenantPage.fill('input[name=password]', process.env.QA_TENANT_PASSWORD || 'password');
  await Promise.all([
    tenantPage.waitForNavigation({ waitUntil: 'networkidle' }),
    tenantPage.click('button[type=submit]'),
  ]);
  if (tenantPage.url().includes('/pilih-toko')) {
    const preferred = process.env.QA_TENANT_ID || '01a24149-c039-7693-95d8-02058e295f79';
    const form = tenantPage.locator(`form:has(input[name=tenant_id][value="${preferred}"])`).first();
    const target = (await form.count()) ? form.locator('button[type=submit]') : tenantPage.locator('form button[type=submit]').first();
    await Promise.all([tenantPage.waitForNavigation({ waitUntil: 'networkidle' }), target.click()]);
  }
  for (const p of tenantPaths) {
    await audit(tenantPage, p, BASE + p);
  }
  await tenantCtx.close();
}
await browser.close();

console.log('\n--- Ringkasan aturan dilanggar (semua dampak) ---');
const byRule = new Map();
for (const r of rows) {
  for (const v of r.all) {
    const cur = byRule.get(v.id) || { impact: v.impact, nodes: 0, pages: new Set(), help: v.help };
    cur.nodes += v.nodes;
    cur.pages.add(r.label);
    byRule.set(v.id, cur);
  }
}
for (const [id, v] of [...byRule.entries()].sort((a, b) => b[1].nodes - a[1].nodes)) {
  console.log(`${id.padEnd(28)} ${v.impact.padEnd(8)} nodes=${String(v.nodes).padEnd(4)} pages=${v.pages.size} - ${v.help}`);
}

const totalSerious = rows.reduce((n, r) => n + r.serious.length, 0);
if (failures.length && totalSerious > MAX_SERIOUS) {
  console.error(`\nAXE FAILURES (${failures.length}):`);
  failures.forEach((f) => console.error(' - ' + f));
  process.exit(1);
}
console.log(`\nAXE LULUS: ${rows.length} halaman diperiksa; serious/critical=0`);
