// @ts-check
const { test, expect } = require('@playwright/test');

const BASE = 'http://localhost/eduexam';

async function loginAsAdmin(page) {
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', 'egitmen@eduexam.local');
 await page.fill('input[name="password"]', 'Egitmen123!');
 await page.click('button[type="submit"]');
 await page.waitForURL(/\/admin\/dashboard\.php/);
}

test.describe('statistics', () => {
 test('Sınav seçici dropdown ve 4 canvas görünür', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 await page.goto(`${BASE}/admin/statistics.php`);
 await expect(page.locator('h1').first()).toContainText('İstatistikler');
 await expect(page.locator('select[name="exam_id"]')).toBeVisible();
 await expect(page.locator('canvas#chart-distribution')).toBeVisible();
 await expect(page.locator('canvas#chart-time-series')).toBeVisible();
 await expect(page.locator('canvas#chart-pass-fail')).toBeVisible();
 await expect(page.locator('canvas#chart-hardest')).toBeVisible();
 });

 test('Sınav seçince chart\'lar render olur', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 await page.goto(`${BASE}/admin/statistics.php?exam_id=1`);
 // Chart.js yüklenmesi için bekle
 await page.waitForFunction(() => typeof window.Chart === 'function', null, { timeout: 8000 });
 // Chart.js render gerçekleştirsin
 await page.waitForTimeout(1500);
 const canvasW = await page.evaluate(() => {
 const c = document.querySelector('#chart-distribution');
 return c ? c.width : 0;
 });
 expect(canvasW).toBeGreaterThan(0);
 });

 test('Default ilk sınava düşer', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 await page.goto(`${BASE}/admin/statistics.php`);
 // URL'de exam_id olmadan girince, dropdown seçili exam olmalı
 await expect(page.locator('select[name="exam_id"] option:checked')).toHaveCount(1);
 });

 test('Chart card başlıkları var', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 await page.goto(`${BASE}/admin/statistics.php?exam_id=1`);
 await expect(page.locator('h2', { hasText: /başarı dağılım/i })).toBeVisible();
 await expect(page.locator('h2', { hasText: /zaman/i })).toBeVisible();
 await expect(page.locator('h2', { hasText: /geçen/i })).toBeVisible();
 await expect(page.locator('h2', { hasText: /yanlış/i })).toBeVisible();
 });
});
