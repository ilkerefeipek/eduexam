// @ts-check
const { test, expect } = require('@playwright/test');

const BASE = 'http://localhost/eduexam';

test.describe('Logout', () => {
 test('Login → logout form → admin sayfası artık erişilemez', async ({ context, page }) => {
 await context.clearCookies();

 // Login
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', 'egitmen@eduexam.local');
 await page.fill('input[name="password"]', 'Egitmen123!');
 await page.click('button[type="submit"]');
 await expect(page).toHaveURL(/\/admin\/dashboard\.php/);

 // logout POST-only — form'u JS ile submit (button type="button")
 await page.evaluate(() => {
 document.querySelector('form[action*="logout.php"]').submit();
 });
 await page.waitForURL(/\/auth\/login\.php/);

 // Korumalı sayfaya tekrar gir → login'e yönlenir
 await page.goto(`${BASE}/admin/dashboard.php`);
 await expect(page).toHaveURL(/\/auth\/login\.php/);
 });

 test('Anonim kullanıcı GET /logout → 405 (POST-only)', async ({ context, request }) => {
 await context.clearCookies();
 const resp = await request.get(`${BASE}/auth/logout.php`, { maxRedirects: 0 });
 expect(resp.status()).toBe(405);
 });
});
