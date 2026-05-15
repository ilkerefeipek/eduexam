// @ts-check
const { test, expect } = require('@playwright/test');

const BASE = 'http://localhost/eduexam';
// iPhone SE viewport — devices[] webkit gerektiriyor, sadece viewport zorla
const PHONE = {
 viewport: { width: 375, height: 667 },
 userAgent: 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1',
 hasTouch: true,
 isMobile: false, // chromium destekli mobile=true gerektirir, kapalı
};

async function checkNoHorizontalScroll(page, url) {
 await page.goto(url);
 await page.waitForLoadState('domcontentloaded');
 const overflow = await page.evaluate(() => {
 return document.documentElement.scrollWidth > window.innerWidth + 1;
 });
 expect(overflow, `${url} yatay scroll var`).toBe(false);
}

async function checkButtonMinSize(page) {
 // Görünür submit/action button'ların min 32px (44 sıkı, 32 gerçekçi alt sınır)
 const small = await page.evaluate(() => {
 const btns = Array.from(document.querySelectorAll('button, a.btn'));
 return btns.filter(b => {
 const r = b.getBoundingClientRect();
 if (r.width === 0 || r.height === 0) return false;
 return r.height < 32;
 }).map(b => ({
 text: (b.textContent || '').trim().slice(0, 30),
 height: b.getBoundingClientRect().height,
 }));
 });
 expect(small, `Çok küçük buton: ${JSON.stringify(small)}`).toEqual([]);
}

test.use(PHONE);

test.describe('Mobile responsive', () => {
 test('Login mobile no h-scroll + button OK', async ({ page }) => {
 await checkNoHorizontalScroll(page, `${BASE}/auth/login.php`);
 await checkButtonMinSize(page);
 });

 test('Register mobile no h-scroll', async ({ page }) => {
 await checkNoHorizontalScroll(page, `${BASE}/auth/register.php`);
 });

 test('Admin dashboard mobile', async ({ context, page }) => {
 await context.clearCookies();
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', 'egitmen@eduexam.local');
 await page.fill('input[name="password"]', 'Egitmen123!');
 await page.click('button[type="submit"]');
 await page.waitForURL(/admin\/dashboard/);
 await checkNoHorizontalScroll(page, `${BASE}/admin/dashboard.php`);
 });

 test('User dashboard + available + history mobile', async ({ context, page }) => {
 await context.clearCookies();
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', 'ogrenci1@eduexam.local');
 await page.fill('input[name="password"]', 'Ogrenci123!');
 await page.click('button[type="submit"]');
 await page.waitForURL(/user\/dashboard/);
 await checkNoHorizontalScroll(page, `${BASE}/user/dashboard.php`);
 await checkNoHorizontalScroll(page, `${BASE}/user/available_exams.php`);
 await checkNoHorizontalScroll(page, `${BASE}/user/history.php`);
 });
});
