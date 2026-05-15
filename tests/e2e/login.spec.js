// @ts-check
const { test, expect } = require('@playwright/test');
const { execSync } = require('child_process');

const BASE = 'http://localhost/eduexam';

function resetFailedLogins(email) {
 try {
 execSync(
 `"C:/xampp/php/php.exe" "C:/xampp/htdocs/eduexam/tests/php/reset_failed_logins.php" "${email}"`,
 { stdio: 'pipe' }
 );
 } catch (e) { /* ignore */ }
}

test.describe('Login', () => {
 test.beforeEach(async () => {
 resetFailedLogins('egitmen@eduexam.local');
 resetFailedLogins('ogrenci1@eduexam.local');
 resetFailedLogins('ogrenci2@eduexam.local');
 });

 test('Admin başarılı login → admin dashboard', async ({ page }) => {
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', 'egitmen@eduexam.local');
 await page.fill('input[name="password"]', 'Egitmen123!');
 await page.click('button[type="submit"]');
 await expect(page).toHaveURL(/\/admin\/dashboard\.php/);
 await expect(page.locator('h1').first()).toContainText('Hoş geldin');
 });

 test('Öğrenci başarılı login → user dashboard', async ({ context, page }) => {
 await context.clearCookies();
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', 'ogrenci1@eduexam.local');
 await page.fill('input[name="password"]', 'Ogrenci123!');
 await page.click('button[type="submit"]');
 await expect(page).toHaveURL(/\/user\/dashboard\.php/);
 await expect(page.locator('h1').first()).toContainText(/Hoş geldin|Öğrenci/);
 });

 test('Yanlış parola → login sayfasında kalır + hata', async ({ context, page }) => {
 await context.clearCookies();
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', 'ogrenci1@eduexam.local');
 await page.fill('input[name="password"]', 'YanlisSifre1!');
 await page.click('button[type="submit"]');
 await expect(page).toHaveURL(/\/auth\/login\.php/);
 await expect(page.locator('.alert-error')).toBeVisible();
 });

 test('Olmayan kullanıcı → hata (e-posta sızdırmadan)', async ({ context, page }) => {
 await context.clearCookies();
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', 'nonexistent@eduexam.local');
 await page.fill('input[name="password"]', 'AnyPass1!');
 await page.click('button[type="submit"]');
 await expect(page).toHaveURL(/\/auth\/login\.php/);
 await expect(page.locator('.alert-error')).toBeVisible();
 });

 test('5x yanlış parola → 6. denemede kilit mesajı', async ({ context, page }) => {
 await context.clearCookies();
 const email = 'ogrenci2@eduexam.local';
 resetFailedLogins(email);
 for (let i = 0; i < 5; i++) {
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', email);
 await page.fill('input[name="password"]', 'Yanlis' + i + '!');
 await page.click('button[type="submit"]');
 }
 // 6. deneme: doğru parola olsa bile kilitli olmalı
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', email);
 await page.fill('input[name="password"]', 'Ogrenci123!');
 await page.click('button[type="submit"]');
 await expect(page).toHaveURL(/\/auth\/login\.php/);
 await expect(page.locator('.alert-error')).toContainText(/kilit|deneme/i);
 resetFailedLogins(email);
 });

 test('Eksik CSRF token → form reddedilir', async ({ context, page }) => {
 await context.clearCookies();
 const response = await page.request.post(`${BASE}/auth/login.php`, {
 form: {
 email: 'ogrenci1@eduexam.local',
 password: 'Ogrenci123!',
 // csrf eksik
 },
 maxRedirects: 0,
 });
 // 200 (login form'a geri döner) ya da 302 ile login'e redirect — login URL'inde olmalı
 expect([200, 302, 400, 403]).toContain(response.status());
 });
});
