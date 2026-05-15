// @ts-check
const { test, expect } = require('@playwright/test');

const BASE = 'http://localhost/eduexam';

async function measure(page, url) {
 await page.goto(url, { waitUntil: 'load' });
 return await page.evaluate(() => {
 const nav = performance.getEntriesByType('navigation')[0];
 const paints = performance.getEntriesByType('paint');
 const fp = paints.find(p => p.name === 'first-paint')?.startTime ?? null;
 const fcp = paints.find(p => p.name === 'first-contentful-paint')?.startTime ?? null;
 return {
 domContentLoaded: nav.domContentLoadedEventEnd - nav.startTime,
 loadEvent: nav.loadEventEnd - nav.startTime,
 transferSize: nav.transferSize,
 fp, fcp,
 };
 });
}

async function loginAdmin(page) {
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', 'egitmen@eduexam.local');
 await page.fill('input[name="password"]', 'Egitmen123!');
 await page.click('button[type="submit"]');
 await page.waitForURL(/admin\/dashboard/);
}

test.describe('Performance (XAMPP local baseline)', () => {
 test('Login load < 1500ms', async ({ page }) => {
 const m = await measure(page, `${BASE}/auth/login.php`);
 console.log('login perf:', m);
 expect(m.loadEvent).toBeLessThan(1500);
 });

 test('Admin dashboard load < 2000ms', async ({ context, page }) => {
 await context.clearCookies();
 await loginAdmin(page);
 const m = await measure(page, `${BASE}/admin/dashboard.php`);
 console.log('admin dashboard perf:', m);
 expect(m.loadEvent).toBeLessThan(2000);
 });

 test('Statistics page (4 charts) load < 3000ms', async ({ context, page }) => {
 await context.clearCookies();
 await loginAdmin(page);
 const m = await measure(page, `${BASE}/admin/statistics.php?exam_id=1`);
 console.log('statistics perf:', m);
 expect(m.loadEvent).toBeLessThan(3000);
 });

 test('Vendor bundle total < 2.5MB (AdminLTE + jQuery + BS5 + BS-Icons font + Chart.js)', async ({ context, page }) => {
 await context.clearCookies();
 await loginAdmin(page);
 const sizes = [];
 page.on('response', async (resp) => {
 const url = resp.url();
 if (url.includes('/assets/vendor/')) {
 try {
 const buf = await resp.body();
 sizes.push({ url: url.split('/').slice(-2).join('/'), size: buf.length });
 } catch (e) {}
 }
 });
 await page.goto(`${BASE}/admin/statistics.php?exam_id=1`, { waitUntil: 'networkidle' });
 const total = sizes.reduce((s, r) => s + r.size, 0);
 console.log('vendor assets:', sizes, 'total:', total);
 // 2.5MB local baseline; bu eşik gelecekte vendor ekleme yapılırsa
 // regression sinyali (örneğin gereksiz adminlte plugin).
 expect(total).toBeLessThan(2.5 * 1024 * 1024);
 });
});
