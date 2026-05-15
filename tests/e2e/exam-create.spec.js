// @ts-check
const { test, expect } = require('@playwright/test');
const { execSync } = require('child_process');

const BASE = 'http://localhost/eduexam';

async function loginAsAdmin(page) {
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', 'egitmen@eduexam.local');
 await page.fill('input[name="password"]', 'Egitmen123!');
 await page.click('button[type="submit"]');
 await page.waitForURL(/\/admin\/dashboard\.php/);
}

function deleteByTitle(title) {
 const fs = require('fs');
 const sqlFile = require('os').tmpdir() + '/cleanup-' + Date.now() + '.sql';
 fs.writeFileSync(sqlFile, `DELETE FROM exams WHERE title = '${title}';`);
 try {
 execSync(`"C:/xampp/php/php.exe" "C:/xampp/htdocs/eduexam/data/apply_sql.php" "${sqlFile}" --no-substitute`,
 { stdio: 'pipe' });
 } catch (e) {}
 fs.unlinkSync(sqlFile);
}

test.describe('Sınav oluştur', () => {
 const testTitle = 'Playwright Test Sınavı';
 test.beforeEach(() => deleteByTitle(testTitle));
 test.afterAll(() => deleteByTitle(testTitle));

 test('Form alanları render edilir', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 await page.goto(`${BASE}/admin/exam_create.php`);
 await expect(page.locator('input[name="title"]')).toBeVisible();
 await expect(page.locator('select[name="category_id"]')).toBeVisible();
 await expect(page.locator('input[name="duration_minutes"]')).toBeVisible();
 await expect(page.locator('input[name="pass_score"]')).toBeVisible();
 await expect(page.locator('input[name="start_at"]')).toBeVisible();
 await expect(page.locator('input[name="end_at"]')).toBeVisible();
 await expect(page.locator('select[name="status"]')).toBeVisible();
 });

 test('Başarılı kayıt → liste sayfasına yönlenir', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 await page.goto(`${BASE}/admin/exam_create.php`);
 await page.fill('input[name="title"]', testTitle);
 await page.selectOption('select[name="category_id"]', { label: 'Programlama' });
 await page.fill('input[name="duration_minutes"]', '30');
 await page.fill('input[name="pass_score"]', '60');
 await page.fill('input[name="start_at"]', '2026-06-01T09:00');
 await page.fill('input[name="end_at"]', '2026-07-01T23:59');
 await page.selectOption('select[name="status"]', 'draft');
 await page.click('button[type="submit"]');
 await expect(page).toHaveURL(/\/admin\/exams_list\.php/);
 await expect(page.locator('table')).toContainText(testTitle);
 });

 test('Boş başlık → hata', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 await page.goto(`${BASE}/admin/exam_create.php`);
 await page.selectOption('select[name="category_id"]', { index: 1 });
 await page.fill('input[name="duration_minutes"]', '30');
 await page.fill('input[name="pass_score"]', '60');
 await page.fill('input[name="start_at"]', '2026-06-01T09:00');
 await page.fill('input[name="end_at"]', '2026-07-01T23:59');
 // novalidate ile native required by-pass, JS de title boş gelirse PHP'e gönderir
 // ama HTML5 required hala devrede, manual JS preventDefault kullan
 await page.evaluate(() => {
 const f = document.querySelector('form[action*="exam_create.php"]');
 // novalidate var, doğrudan submit
 f.submit();
 });
 await expect(page).toHaveURL(/\/admin\/exam_create\.php/);
 await expect(page.locator('.alert-error')).toBeVisible();
 });

 test('Süre tavanını aşarsa hata (>180dk)', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 await page.goto(`${BASE}/admin/exam_create.php`);
 await page.fill('input[name="title"]', 'Çok Uzun Sınav');
 await page.selectOption('select[name="category_id"]', { index: 1 });
 await page.fill('input[name="duration_minutes"]', '999');
 await page.fill('input[name="pass_score"]', '60');
 await page.fill('input[name="start_at"]', '2026-06-01T09:00');
 await page.fill('input[name="end_at"]', '2026-07-01T23:59');
 await page.evaluate(() => document.querySelector('form[action*="exam_create.php"]').submit());
 await expect(page).toHaveURL(/\/admin\/exam_create\.php/);
 await expect(page.locator('.alert-error')).toBeVisible();
 });
});
