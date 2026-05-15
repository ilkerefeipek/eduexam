// @ts-check
const { test, expect } = require('@playwright/test');

const BASE = 'http://localhost/eduexam';

// auth guard mantığı kuruldu, gerçek login ile beslendi.
// Bu spec rol guard'larının ham davranışını doğrular (anonim erişim + cross-role).

test.describe('Auth guard — anonim ve cross-role', () => {
 test('Anonim kullanıcı admin/dashboard → login\'e yönlendirilir', async ({ context, page }) => {
 await context.clearCookies();
 await page.goto(`${BASE}/admin/dashboard.php`);
 await expect(page).toHaveURL(/\/auth\/login\.php/);
 await expect(page.locator('h1')).toContainText('Giriş');
 });

 test('Anonim kullanıcı user/dashboard → login\'e yönlendirilir', async ({ context, page }) => {
 await context.clearCookies();
 await page.goto(`${BASE}/user/dashboard.php`);
 await expect(page).toHaveURL(/\/auth\/login\.php/);
 });

 test('Öğrenci girişli iken admin sayfası → öğrenci dashboard\'a yönlenir', async ({ context, page }) => {
 await context.clearCookies();
 // Gerçek login (öğrenci)
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', 'ogrenci1@eduexam.local');
 await page.fill('input[name="password"]', 'Ogrenci123!');
 await page.click('button[type="submit"]');
 await expect(page).toHaveURL(/\/user\/dashboard\.php/);

 // Admin sayfasına girmeye çalış → öğrenci dashboard'a redirect
 await page.goto(`${BASE}/admin/dashboard.php`);
 await expect(page).toHaveURL(/\/user\/dashboard\.php/);
 await expect(page.locator('h1').first()).toContainText(/Hoş geldin|Öğrenci/);
 });

 test('Admin girişli iken user sayfası → admin dashboard\'a yönlenir', async ({ context, page }) => {
 await context.clearCookies();
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', 'egitmen@eduexam.local');
 await page.fill('input[name="password"]', 'Egitmen123!');
 await page.click('button[type="submit"]');
 await expect(page).toHaveURL(/\/admin\/dashboard\.php/);

 await page.goto(`${BASE}/user/dashboard.php`);
 await expect(page).toHaveURL(/\/admin\/dashboard\.php/);
 await expect(page.locator('h1').first()).toContainText('Hoş geldin');
 });
});
