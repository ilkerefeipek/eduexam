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

async function getCookieHeader(page) {
 const cookies = await page.context().cookies();
 return cookies.map(c => `${c.name}=${c.value}`).join('; ');
}

test.describe('chart_data', () => {
 test('Anonim → 401', async ({ request }) => {
 const resp = await request.get(`${BASE}/api/chart_data.php?exam_id=1`);
 expect(resp.status()).toBe(401);
 });

 test('Öğrenci → 403', async ({ page, request }) => {
 await loginAsStudent(page);
 const cookieHeader = await getCookieHeader(page);
 const resp = await request.get(`${BASE}/api/chart_data.php?exam_id=1`, {
 headers: { 'Cookie': cookieHeader },
 });
 expect(resp.status()).toBe(403);
 });

 test('Admin → JSON ile sınıf ortalaması ve dağılım döner', async ({ page, request }) => {
 await loginAsAdmin(page);
 const cookieHeader = await getCookieHeader(page);
 const resp = await request.get(`${BASE}/api/chart_data.php?exam_id=1`, {
 headers: { 'Cookie': cookieHeader },
 });
 expect(resp.status()).toBe(200);
 const body = await resp.json();
 expect(body.success).toBe(true);
 expect(body).toHaveProperty('average');
 expect(body).toHaveProperty('distribution');
 expect(body.distribution).toHaveProperty('0_25');
 expect(body.distribution).toHaveProperty('25_50');
 expect(body.distribution).toHaveProperty('50_75');
 expect(body.distribution).toHaveProperty('75_100');
 expect(body).toHaveProperty('hardest_questions');
 expect(Array.isArray(body.hardest_questions)).toBe(true);
 });

 test('Olmayan sınav → 404', async ({ page, request }) => {
 await loginAsAdmin(page);
 const cookieHeader = await getCookieHeader(page);
 const resp = await request.get(`${BASE}/api/chart_data.php?exam_id=99999`, {
 headers: { 'Cookie': cookieHeader },
 });
 expect(resp.status()).toBe(404);
 });
});
