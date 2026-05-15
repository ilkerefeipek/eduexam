// @ts-check
const { test, expect } = require('@playwright/test');

const BASE = 'http://localhost/eduexam';

async function loginAsAdmin(page) {
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', 'egitmen@eduexam.local');
 await page.fill('input[name="password"]', 'Egitmen123!');
 await page.click('button[type="submit"]');
 await page.waitForURL(/admin\/dashboard/);
}

test.describe('Logout POST', () => {
 test('GET /auth/logout.php → 405', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 const resp = await page.request.get(`${BASE}/auth/logout.php`, { maxRedirects: 0 });
 expect(resp.status()).toBe(405);
 });

 test('POST without CSRF → login redirect, oturum aktif kalır', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 const resp = await page.request.post(`${BASE}/auth/logout.php`, {
 form: { csrf: 'wrong' },
 maxRedirects: 0,
 });
 expect([302, 303]).toContain(resp.status());
 // Hâlâ login’li
 await page.goto(`${BASE}/admin/dashboard.php`);
 await expect(page).toHaveURL(/admin\/dashboard/);
 });

 test('Header logout form → login\'e redirect + flash success', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 // logout button type="button" (form-submit selector çakışmasını önler).
 // Form'u JS ile submit ediyoruz; browser flow gerçekçi davranır.
 await page.evaluate(() => {
 document.querySelector('form[action*="logout.php"]').submit();
 });
 await page.waitForURL(/auth\/login/);
 await expect(page.locator('.alert-success')).toBeVisible();
 });
});
