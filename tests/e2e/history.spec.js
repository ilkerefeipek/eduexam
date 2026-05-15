// @ts-check
const { test, expect } = require('@playwright/test');

const BASE = 'http://localhost/eduexam';

async function loginAs(page, email = 'ogrenci1@eduexam.local') {
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', email);
 await page.fill('input[name="password"]', 'Ogrenci123!');
 await page.click('button[type="submit"]');
 await page.waitForURL(/\/user\/dashboard\.php/);
}

test.describe('history', () => {
 test('Anonim → login\'e yönlenir', async ({ page }) => {
 await page.goto(`${BASE}/user/history.php`);
 await expect(page).toHaveURL(/\/auth\/login\.php/);
 });

 test('Öğrenci kendi attempt\'larını görür', async ({ context, page }) => {
 await context.clearCookies();
 await loginAs(page, 'ogrenci1@eduexam.local');
 await page.goto(`${BASE}/user/history.php`);
 await expect(page.locator('h1')).toContainText(/geçmiş/i);
 // ogrenci1 attempt#1 (completed) var
 await expect(page.locator('.history-row[role="row"]:not(.history-row--head)')).toHaveCount(1);
 await expect(page.locator('.history-row__score--pass')).toContainText('70');
 });

 test('Filtre form alanları görünür', async ({ context, page }) => {
 await context.clearCookies();
 await loginAs(page, 'ogrenci1@eduexam.local');
 await page.goto(`${BASE}/user/history.php`);
 await expect(page.locator('input[name="from"]')).toBeVisible();
 await expect(page.locator('input[name="to"]')).toBeVisible();
 await expect(page.locator('select[name="exam_id"]')).toBeVisible();
 });

 test('Detay linki exam_result\'a götürür', async ({ context, page }) => {
 await context.clearCookies();
 await loginAs(page, 'ogrenci1@eduexam.local');
 await page.goto(`${BASE}/user/history.php`);
 await page.locator('.history-row a[href*="exam_result"]').first().click();
 await expect(page).toHaveURL(/\/user\/exam_result\.php\?attempt_id=\d+/);
 });

 test('Olmayan tarih aralığı → boş + alert-info', async ({ context, page }) => {
 await context.clearCookies();
 await loginAs(page, 'ogrenci1@eduexam.local');
 await page.goto(`${BASE}/user/history.php?from=2020-01-01&to=2020-01-31`);
 await expect(page.locator('.history-row[role="row"]:not(.history-row--head)')).toHaveCount(0);
 await expect(page.locator('.alert-info')).toBeVisible();
 });

 test('Sadece kendi attempt\'larını görür', async ({ context, page }) => {
 await context.clearCookies();
 await loginAs(page, 'ogrenci3@eduexam.local');
 await page.goto(`${BASE}/user/history.php`);
 // ogrenci3 attempt yok seed'de
 await expect(page.locator('.alert-info')).toBeVisible();
 });
});
