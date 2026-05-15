// @ts-check
const { test, expect } = require('@playwright/test');

const BASE = 'http://localhost/eduexam';

async function loginAsStudent(page) {
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', 'ogrenci1@eduexam.local');
 await page.fill('input[name="password"]', 'Ogrenci123!');
 await page.click('button[type="submit"]');
 await page.waitForURL(/\/user\/dashboard\.php/);
}

test.describe('available_exams', () => {
 test('Aktif sınav listesi exam-card içerir', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsStudent(page);
 await page.goto(`${BASE}/user/available_exams.php`);
 await expect(page.locator('h1')).toContainText(/sınav/i);
 // Seed: 1 active (JS Quiz), 1 draft → yalnız 1 aktif görünür
 await expect(page.locator('.exam-card')).toHaveCount(1);
 await expect(page.locator('.exam-card__title')).toContainText('JavaScript');
 });

 test('Kategori filtresi dropdown var', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsStudent(page);
 await page.goto(`${BASE}/user/available_exams.php`);
 await expect(page.locator('select[name="category"]')).toBeVisible();
 });

 test('Tamamlanmış sınav "Tamamlandı" gösterir', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsStudent(page);
 await page.goto(`${BASE}/user/available_exams.php`);
 // ogrenci1 zaten JS Quiz'i tamamladı (seed)
 await expect(page.locator('.exam-card--completed')).toHaveCount(1);
 await expect(page.locator('.exam-card--completed')).toContainText(/tamamland/i);
 });

 test('Olmayan kategori filtresi → boş liste', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsStudent(page);
 await page.goto(`${BASE}/user/available_exams.php?category=999`);
 await expect(page.locator('.exam-card')).toHaveCount(0);
 await expect(page.locator('.alert-info')).toBeVisible();
 });
});
