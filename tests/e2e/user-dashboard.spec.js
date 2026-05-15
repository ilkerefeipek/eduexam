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

test.describe('Öğrenci dashboard', () => {
 test('Hero + CTA "Sınavlara Git" render edilir', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsStudent(page);
 await expect(page.locator('.user-hero')).toBeVisible();
 const cta = page.locator('.user-hero a[href*="/user/available_exams.php"]');
 await expect(cta).toBeVisible();
 await expect(cta).toContainText(/sınavlara/i);
 });

 test('Üst Bootstrap navbar görünür (AdminLTE değil)', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsStudent(page);
 await expect(page.locator('.user-navbar')).toBeVisible();
 // AdminLTE sidebar OLMAMALI
 await expect(page.locator('.main-sidebar')).toHaveCount(0);
 });

 test('Son sonuçlar bölümü seed attempt\'leri gösterir', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsStudent(page);
 // Seed: ogrenci1 attempt #1 score=70 (passed, JS Quiz pass_score=60)
 await expect(page.locator('.result-row')).toHaveCount(1);
 await expect(page.locator('.result-row__score--pass')).toContainText('70');
 });

 test('Ortalama puan tile gösterir', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsStudent(page);
 const avgTile = page.locator('.stat-tile', { hasText: 'Ortalama' });
 await expect(avgTile.locator('.stat-tile__value')).toContainText('70');
 });

 test('Sınavlar nav linki çalışır', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsStudent(page);
 await page.click('a[href$="/user/available_exams.php"]');
 await expect(page).toHaveURL(/\/user\/available_exams\.php/);
 });
});
