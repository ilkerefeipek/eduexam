// @ts-check
const { test, expect } = require('@playwright/test');
const { execSync } = require('child_process');

const BASE = 'http://localhost/eduexam';

async function loginAsStudent(page) {
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', 'ogrenci1@eduexam.local');
 await page.fill('input[name="password"]', 'Ogrenci123!');
 await page.click('button[type="submit"]');
 await page.waitForURL(/\/user\/dashboard\.php/);
}

function seedAttempt(email, examId) {
 return parseInt(execSync(`"C:/xampp/php/php.exe" "C:/xampp/htdocs/eduexam/tests/php/seed_test_attempt.php" "${email}" ${examId}`, { stdio: 'pipe' }).toString().trim(), 10);
}

function resetAttempts() {
 try { execSync(`"C:/xampp/php/php.exe" "C:/xampp/htdocs/eduexam/tests/php/reset_test_attempts.php"`, { stdio: 'pipe' }); } catch (e) {}
}

async function getCookieHeader(page) {
 const cookies = await page.context().cookies();
 return cookies.map(c => `${c.name}=${c.value}`).join('; ');
}

async function getCsrf(page) {
 return await page.evaluate(async () => {
 const r = await fetch('/eduexam/api/csrf_token.php');
 const j = await r.json();
 return j.token;
 });
}

test.describe('save_answer', () => {
 test.beforeEach(() => resetAttempts());
 test.afterAll(() => resetAttempts());

 test('Anonim → 401', async ({ request }) => {
 const resp = await request.post(`${BASE}/api/save_answer.php`, {
 data: { attempt_id: 1, question_id: 1, selected_option: 'A', csrf: 'x' },
 });
 expect(resp.status()).toBe(401);
 const body = await resp.json();
 expect(body.error).toBe('unauthorized');
 });

 test('Eksik CSRF → 403', async ({ page, request }) => {
 await loginAsStudent(page);
 const cookieHeader = await getCookieHeader(page);
 const resp = await request.post(`${BASE}/api/save_answer.php`, {
 headers: { 'Cookie': cookieHeader, 'Content-Type': 'application/json' },
 data: JSON.stringify({ attempt_id: 1, question_id: 1, selected_option: 'A' }),
 });
 expect(resp.status()).toBe(403);
 const body = await resp.json();
 expect(body.error).toBe('csrf_invalid');
 });

 test('Başka kullanıcının attempt\'ı → 403 (IDOR)', async ({ page, request }) => {
 const otherAttemptId = seedAttempt('ogrenci2@eduexam.local', 1);
 await loginAsStudent(page);
 const cookieHeader = await getCookieHeader(page);
 const csrf = await getCsrf(page);
 const resp = await request.post(`${BASE}/api/save_answer.php`, {
 headers: { 'Cookie': cookieHeader, 'Content-Type': 'application/json' },
 data: JSON.stringify({ attempt_id: otherAttemptId, question_id: 1, selected_option: 'A', csrf }),
 });
 expect(resp.status()).toBe(403);
 });

 test('Kendi attempt → 200 + remaining > 0', async ({ page, request }) => {
 const attemptId = seedAttempt('ogrenci1@eduexam.local', 1);
 await loginAsStudent(page);
 const cookieHeader = await getCookieHeader(page);
 const csrf = await getCsrf(page);
 const resp = await request.post(`${BASE}/api/save_answer.php`, {
 headers: { 'Cookie': cookieHeader, 'Content-Type': 'application/json' },
 data: JSON.stringify({ attempt_id: attemptId, question_id: 1, selected_option: 'B', csrf }),
 });
 expect(resp.status()).toBe(200);
 const body = await resp.json();
 expect(body.success).toBe(true);
 expect(body.remaining).toBeGreaterThan(0);
 });

 test('Tamamlanmış attempt → 409', async ({ page, request }) => {
 // Seed attempt id=1 'completed'
 await loginAsStudent(page);
 const cookieHeader = await getCookieHeader(page);
 const csrf = await getCsrf(page);
 const resp = await request.post(`${BASE}/api/save_answer.php`, {
 headers: { 'Cookie': cookieHeader, 'Content-Type': 'application/json' },
 data: JSON.stringify({ attempt_id: 1, question_id: 1, selected_option: 'A', csrf }),
 });
 expect(resp.status()).toBe(409);
 });
});
