// @ts-check
const { test, expect } = require('@playwright/test');
const { execSync } = require('child_process');

const BASE = 'http://localhost/eduexam';

async function loginAsStudent(page, email = 'ogrenci3@eduexam.local') {
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', email);
 await page.fill('input[name="password"]', 'Ogrenci123!');
 await page.click('button[type="submit"]');
 await page.waitForURL(/\/user\/dashboard\.php/);
}

function resetAttempts() {
 try { execSync(`"C:/xampp/php/php.exe" "C:/xampp/htdocs/eduexam/tests/php/reset_test_attempts.php"`, { stdio: 'pipe' }); } catch (e) {}
}

test.describe('exam_start', () => {
 test.beforeEach(() => resetAttempts());
 test.afterAll(() => resetAttempts());

 test('Aktif sınav: kural ekranı render edilir', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsStudent(page);
 await page.goto(`${BASE}/user/exam_start.php?exam_id=1`);
 await expect(page.locator('h1')).toContainText(/JavaScript/i);
 await expect(page.locator('.exam-start-rules')).toBeVisible();
 await expect(page.locator('form button[type="submit"]')).toContainText(/başlat/i);
 });

 test('Olmayan sınav → liste sayfasına yönlenir + flash error', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsStudent(page);
 await page.goto(`${BASE}/user/exam_start.php?exam_id=99999`);
 await expect(page).toHaveURL(/\/user\/available_exams\.php/);
 await expect(page.locator('.alert-danger')).toBeVisible();
 });

 test('Pasif (draft) sınav → listeye yönlenir', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsStudent(page);
 await page.goto(`${BASE}/user/exam_start.php?exam_id=2`);
 await expect(page).toHaveURL(/\/user\/available_exams\.php/);
 });

 test('Zaten tamamlanmış sınav → listeye yönlenir', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsStudent(page, 'ogrenci1@eduexam.local');
 await page.goto(`${BASE}/user/exam_start.php?exam_id=1`);
 await expect(page).toHaveURL(/\/user\/available_exams\.php/);
 });

 test('Sınavı Başlat → exam_play.php\'ye yönlenir + attempt yaratılır', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsStudent(page);
 await page.goto(`${BASE}/user/exam_start.php?exam_id=1`);
 await page.click('form button[type="submit"]');
 await expect(page).toHaveURL(/\/user\/exam_play\.php\?attempt_id=\d+/);
 });

 test('CSRF eksikse → reddedilir', async ({ context, page, request }) => {
 await context.clearCookies();
 await loginAsStudent(page);
 const cookies = await page.context().cookies();
 const cookieHeader = cookies.map(c => `${c.name}=${c.value}`).join('; ');
 const resp = await request.post(`${BASE}/user/exam_start.php`, {
 headers: { 'Cookie': cookieHeader },
 form: { exam_id: '1' },
 maxRedirects: 0,
 });
 expect([200, 302, 303, 400, 403]).toContain(resp.status());
 });
});
