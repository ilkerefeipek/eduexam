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

function restoreStudentStatus() {
 const fs = require('fs');
 const sqlFile = require('os').tmpdir() + '/restore-' + Date.now() + '.sql';
 fs.writeFileSync(sqlFile, "UPDATE users SET status = 1 WHERE role = 'user';");
 try { execSync(`"C:/xampp/php/php.exe" "C:/xampp/htdocs/eduexam/data/apply_sql.php" "${sqlFile}" --no-substitute`, { stdio: 'pipe' }); } catch (e) {}
 fs.unlinkSync(sqlFile);
}

test.describe('users_manage', () => {
 test.beforeEach(() => restoreStudentStatus());
 test.afterAll(() => restoreStudentStatus());

 test('Anonim → login\'e yönlenir', async ({ page }) => {
 await page.goto(`${BASE}/admin/users_manage.php`);
 await expect(page).toHaveURL(/\/auth\/login\.php/);
 });

 test('Öğrenci listesi 3 satır + status badge', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 await page.goto(`${BASE}/admin/users_manage.php`);
 await expect(page.locator('h1').first()).toContainText('Öğrenciler');
 await expect(page.locator('.users-table tbody tr')).toHaveCount(3);
 });

 test('Status toggle çalışır (aktif → pasif)', async ({ context, page, request }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 await page.goto(`${BASE}/admin/users_manage.php`);
 // İlk başta tüm öğrenciler Aktif (beforeEach restore)
 const initialActiveCount = await page.locator('.status-badge--active').count();
 expect(initialActiveCount).toBeGreaterThanOrEqual(3);
 // Form data al + direkt POST (Playwright click event AdminLTE JS ile çakışıyor)
 const row = page.locator('.users-table tbody tr', { hasText: 'ogrenci1@eduexam.local' });
 const csrf = await row.locator('input[name="csrf"]').inputValue();
 const uid = await row.locator('input[name="user_id"]').inputValue();
 // page.request page context'ini paylaşır, cookie otomatik
 const resp = await page.request.post(`${BASE}/admin/users_manage.php`, {
 form: { csrf, user_id: uid },
 maxRedirects: 0,
 });
 expect([200, 302, 303]).toContain(resp.status());
 // Yeniden yükle, status değiştiğini doğrula
 await page.reload();
 await expect(page.locator('.status-badge--closed')).toHaveCount(1);
 await expect(page.locator('.users-table')).toContainText('Pasif');
 await expect(page.locator('.users-table')).toContainText('Aktifleştir');
 });

 test('Eğitmen listede yok (admin rolü filter)', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 await page.goto(`${BASE}/admin/users_manage.php`);
 await expect(page.locator('.users-table')).not.toContainText('egitmen@eduexam.local');
 });
});
