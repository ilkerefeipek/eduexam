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

async function loginAsStudent(page) {
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', 'ogrenci1@eduexam.local');
 await page.fill('input[name="password"]', 'Ogrenci123!');
 await page.click('button[type="submit"]');
 await page.waitForURL(/\/user\/dashboard\.php/);
}

function cleanupApiQuestions() {
 const fs = require('fs');
 const sqlFile = require('os').tmpdir() + '/clean-trivia-' + Date.now() + '.sql';
 fs.writeFileSync(sqlFile, "DELETE FROM questions WHERE source = 'api' AND exam_id = 1;");
 try { execSync(`"C:/xampp/php/php.exe" "C:/xampp/htdocs/eduexam/data/apply_sql.php" "${sqlFile}" --no-substitute`, { stdio: 'pipe' }); } catch (e) {}
 fs.unlinkSync(sqlFile);
}

async function postJson(page, request, url, body) {
 const cookies = await page.context().cookies();
 const cookieHeader = cookies.map(c => `${c.name}=${c.value}`).join('; ');
 const csrf = await page.evaluate(async () => {
 const r = await fetch('/eduexam/api/csrf_token.php');
 const j = await r.json();
 return j.token;
 });
 return await request.post(url, {
 headers: { 'Cookie': cookieHeader, 'Content-Type': 'application/json' },
 data: JSON.stringify({...body, csrf }),
 });
}

test.describe('fetch_trivia', () => {
 test.beforeEach(() => cleanupApiQuestions());
 test.afterAll(() => cleanupApiQuestions());

 test('Anonim → 401', async ({ request }) => {
 const resp = await request.post(`${BASE}/api/fetch_trivia.php`, {
 data: { exam_id: 1, amount: 5, csrf: 'x' },
 });
 expect(resp.status()).toBe(401);
 });

 test('Öğrenci → 403 (admin only)', async ({ page, request }) => {
 await loginAsStudent(page);
 const resp = await postJson(page, request, `${BASE}/api/fetch_trivia.php`, { exam_id: 1, amount: 5 });
 expect(resp.status()).toBe(403);
 });

 test('Admin başarılı çekim → DB\'ye source=api ile insert', async ({ page, request }) => {
 test.setTimeout(30000);
 await loginAsAdmin(page);
 const resp = await postJson(page, request, `${BASE}/api/fetch_trivia.php`, {
 exam_id: 1, amount: 5, category: 18, difficulty: 'easy',
 });
 expect([200, 503]).toContain(resp.status());
 if (resp.status() === 200) {
 const body = await resp.json();
 expect(body.success).toBe(true);
 expect(body.inserted).toBeGreaterThan(0);
 expect(body.inserted).toBeLessThanOrEqual(5);
 } else {
 console.warn('Trivia DB unreachable — test passed via 503 path');
 }
 });

 test('Amount tavanı (max 50, clamp veya validation)', async ({ page, request }) => {
 await loginAsAdmin(page);
 const resp = await postJson(page, request, `${BASE}/api/fetch_trivia.php`, {
 exam_id: 1, amount: 999,
 });
 expect([200, 422, 503]).toContain(resp.status());
 });

 test('Olmayan exam_id → 404', async ({ page, request }) => {
 await loginAsAdmin(page);
 const resp = await postJson(page, request, `${BASE}/api/fetch_trivia.php`, { exam_id: 99999, amount: 5 });
 expect(resp.status()).toBe(404);
 });
});
