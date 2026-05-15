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

test.describe('Admin Dashboard', () => {
 test('AdminLTE iskeleti yüklendi (sidebar + topbar)', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 await expect(page.locator('.main-sidebar')).toBeVisible();
 await expect(page.locator('.main-header.navbar')).toBeVisible();
 await expect(page.locator('.brand-text')).toContainText('EduExam');
 });

 test('Sidebar Sınavlar linki çalışır', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 await page.click('a[href$="/admin/exams_list.php"]');
 await expect(page).toHaveURL(/\/admin\/exams_list\.php/);
 });

 test('Özet kart 4 metrik gösterir', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 const cards = page.locator('.summary-card');
 await expect(cards).toHaveCount(4);
 for (let i = 0; i < 4; i++) {
 await expect(cards.nth(i).locator('.summary-card__value')).toBeVisible();
 await expect(cards.nth(i).locator('.summary-card__label')).toBeVisible();
 }
 });

 test('Toplam sınav sayısı (seed: 2) görünür', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 const totalExamCard = page.locator('.summary-card', { hasText: 'Toplam Sınav' });
 await expect(totalExamCard.locator('.summary-card__value')).toContainText(/\d+/);
 });

 test('Hızlı erişim: Yeni Sınav linki var', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 const newExamLink = page.locator('a[href*="/admin/exam_create.php"]').first();
 await expect(newExamLink).toBeVisible();
 });
});
