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

async function loginAsStudent(page) {
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', 'ogrenci1@eduexam.local');
 await page.fill('input[name="password"]', 'Ogrenci123!');
 await page.click('button[type="submit"]');
 await page.waitForURL(/\/user\/dashboard\.php/);
}

test.describe('Sınav düzenle', () => {
 test('Var olan sınav prefilled olarak yüklenir', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 await page.goto(`${BASE}/admin/exam_edit.php?exam_id=1`);
 await expect(page.locator('input[name="title"]')).toHaveValue(/JavaScript/);
 await expect(page.locator('input[name="duration_minutes"]')).toHaveValue('30');
 });

 test('Başlık güncellenebilir', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 await page.goto(`${BASE}/admin/exam_edit.php?exam_id=1`);
 await page.fill('input[name="title"]', 'JavaScript Temelleri Quiz (güncel)');
 await page.click('button[type="submit"]');
 await expect(page).toHaveURL(/\/admin\/exams_list\.php/);
 await expect(page.locator('table')).toContainText('güncel');
 // Geri al
 await page.goto(`${BASE}/admin/exam_edit.php?exam_id=1`);
 await page.fill('input[name="title"]', 'JavaScript Temelleri Quiz');
 await page.click('button[type="submit"]');
 });

 test('Olmayan exam_id → liste sayfasına yönlenir', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 await page.goto(`${BASE}/admin/exam_edit.php?exam_id=99999`);
 await expect(page).toHaveURL(/\/admin\/exams_list\.php/);
 });

 test('Öğrenci exam_edit\'e erişemez (require_admin)', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsStudent(page);
 await page.goto(`${BASE}/admin/exam_edit.php?exam_id=1`);
 await expect(page).toHaveURL(/\/user\/dashboard\.php/);
 });
});
