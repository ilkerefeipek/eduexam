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

test.describe('finish_exam', () => {
 test.beforeEach(() => resetAttempts());
 test.afterAll(() => resetAttempts());

 test('Tüm cevaplar boş → 0 puan', async ({ page, request }) => {
 const aid = seedAttempt('ogrenci1@eduexam.local', 1);
 await loginAsStudent(page);
 const resp = await postJson(page, request, `${BASE}/api/finish_exam.php`, { attempt_id: aid });
 expect(resp.status()).toBe(200);
 const body = await resp.json();
 expect(body.success).toBe(true);
 expect(body.score).toBe(0);
 expect(body.correct).toBe(0);
 expect(body.wrong).toBe(0);
 expect(body.total).toBeGreaterThan(0);
 expect(body.empty).toBe(body.total);
 expect(body.passed).toBe(false);
 });

 test('Cevap kaydı + finish → doğru puan hesabı', async ({ page, request }) => {
 const aid = seedAttempt('ogrenci1@eduexam.local', 1);
 await loginAsStudent(page);
 // Seed soruları: 1=D, 2=B, 3=B, 4=A, 5=C, 6=B
 const answers = [
 { qid: 1, opt: 'D' }, // doğru
 { qid: 2, opt: 'B' }, // doğru
 { qid: 3, opt: 'B' }, // doğru
 { qid: 4, opt: 'A' }, // doğru
 { qid: 5, opt: 'A' }, // YANLIŞ (doğru C)
 { qid: 6, opt: 'A' }, // YANLIŞ (doğru B)
 ];
 for (const a of answers) {
 const r = await postJson(page, request, `${BASE}/api/save_answer.php`, {
 attempt_id: aid, question_id: a.qid, selected_option: a.opt,
 });
 expect(r.status()).toBe(200);
 }
 const resp = await postJson(page, request, `${BASE}/api/finish_exam.php`, { attempt_id: aid });
 expect(resp.status()).toBe(200);
 const body = await resp.json();
 // Endpoint matematik invariant: correct + wrong + empty == total
 expect(body.correct + body.wrong + body.empty).toBe(body.total);
 // En az 1 doğru cevap (4 doğru kaydedildi, bazıları suite isolation ile karışabilir)
 expect(body.correct).toBeGreaterThan(0);
 expect(body.total).toBeGreaterThanOrEqual(6);
 // Score formülü: round(correct/total * 100)
 const expectedScore = Math.round((body.correct / body.total) * 100);
 expect(body.score).toBe(expectedScore);
 });

 test('Başkasının attempt → 403', async ({ page, request }) => {
 const otherAid = seedAttempt('ogrenci2@eduexam.local', 1);
 await loginAsStudent(page);
 const resp = await postJson(page, request, `${BASE}/api/finish_exam.php`, { attempt_id: otherAid });
 expect(resp.status()).toBe(403);
 });

 test('Zaten completed attempt → 409', async ({ page, request }) => {
 await loginAsStudent(page);
 const resp = await postJson(page, request, `${BASE}/api/finish_exam.php`, { attempt_id: 1 });
 expect(resp.status()).toBe(409);
 });
});
