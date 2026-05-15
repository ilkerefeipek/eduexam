// @ts-check
const { test, expect } = require('@playwright/test');

const BASE = 'http://localhost/eduexam';

test.describe('Security headers', () => {
 test('Login sayfası security header set', async ({ request }) => {
 const resp = await request.get(`${BASE}/auth/login.php`);
 const h = resp.headers();
 expect(h['x-content-type-options']).toBe('nosniff');
 expect(h['x-frame-options']).toBe('SAMEORIGIN');
 expect(h['referrer-policy']).toBe('strict-origin-when-cross-origin');
 expect(h['content-security-policy']).toContain("default-src 'self'");
 });

 test('Admin dashboard (auth\'lı) security header set', async ({ context, page }) => {
 await context.clearCookies();
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', 'egitmen@eduexam.local');
 await page.fill('input[name="password"]', 'Egitmen123!');
 await page.click('button[type="submit"]');
 await page.waitForURL(/admin\/dashboard/);
 const resp = await page.request.get(`${BASE}/admin/dashboard.php`);
 const h = resp.headers();
 expect(h['x-content-type-options']).toBe('nosniff');
 expect(h['x-frame-options']).toBe('SAMEORIGIN');
 });

 test('API endpoint da security header döndürür', async ({ request }) => {
 const resp = await request.get(`${BASE}/api/csrf_token.php`);
 const h = resp.headers();
 expect(h['x-content-type-options']).toBe('nosniff');
 });
});
