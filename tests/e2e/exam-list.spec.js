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

test.describe('Sınav listesi', () => {
 test('Sayfa başlığı doğru ve seed sınavları görünür', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 await page.goto(`${BASE}/admin/exams_list.php`);
 await expect(page.locator('h1')).toContainText('Sınavlar');
 await expect(page.locator('table')).toBeVisible();
 // Seed: 2 sınav; başka testler disposable sınav bırakabilir, bu yüzden ≥2 yeterli.
 const rowCount = await page.locator('table tbody tr').count();
 expect(rowCount).toBeGreaterThanOrEqual(2);
 await expect(page.locator('table')).toContainText('JavaScript Temelleri Quiz');
 await expect(page.locator('table')).toContainText('Genel Kültür');
 });

 test('Status badge çıktısı', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 await page.goto(`${BASE}/admin/exams_list.php`);
 await expect(page.locator('.status-badge--active')).toContainText(/aktif/i);
 await expect(page.locator('.status-badge--draft')).toContainText(/taslak/i);
 });

 test('Yeni sınav butonu çalışır', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 await page.goto(`${BASE}/admin/exams_list.php`);
 await page.click('a[href*="/admin/exam_create.php"]');
 await expect(page).toHaveURL(/\/admin\/exam_create\.php/);
 });

 test('Düzenle linki exam_edit.php\'ye gider', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 await page.goto(`${BASE}/admin/exams_list.php`);
 const editLink = page.locator('a[href*="/admin/exam_edit.php?exam_id="]').first();
 await expect(editLink).toBeVisible();
 await editLink.click();
 await expect(page).toHaveURL(/\/admin\/exam_edit\.php\?exam_id=\d+/);
 });
});
