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

test.describe('results_overview', () => {
 test('Anonim → login\'e yönlenir', async ({ page }) => {
 await page.goto(`${BASE}/admin/results_overview.php`);
 await expect(page).toHaveURL(/\/auth\/login\.php/);
 });

 test('Tablo seed attempt\'leri gösterir', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 await page.goto(`${BASE}/admin/results_overview.php`);
 await expect(page.locator('h1')).toContainText(/sonuç/i);
 const rows = page.locator('.results-table tbody tr');
 await expect(rows.first()).toBeVisible();
 const count = await rows.count();
 expect(count).toBeGreaterThanOrEqual(2);
 });

 test('Sınav filtresi dropdown var', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 await page.goto(`${BASE}/admin/results_overview.php`);
 await expect(page.locator('select[name="exam_id"]')).toBeVisible();
 });

 test('Öğrenci adı filtre çalışır', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 await page.goto(`${BASE}/admin/results_overview.php?q=Ahmet`);
 await expect(page.locator('.results-table')).toContainText('Ahmet');
 });
});
