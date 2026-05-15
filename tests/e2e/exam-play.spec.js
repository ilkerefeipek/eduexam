// @ts-check
const { test, expect } = require('@playwright/test');
const { execSync } = require('child_process');

const BASE = 'http://localhost/eduexam';

async function loginAs(page, email) {
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', email);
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

test.describe('exam_play', () => {
 test.beforeEach(() => resetAttempts());
 test.afterAll(() => resetAttempts());

 test('Anonim → login\'e yönlenir', async ({ page }) => {
 await page.goto(`${BASE}/user/exam_play.php?attempt_id=1`);
 await expect(page).toHaveURL(/\/auth\/login\.php/);
 });

 test('Sınav iskeleti render edilir', async ({ context, page }) => {
 await context.clearCookies();
 const aid = seedAttempt('ogrenci3@eduexam.local', 1);
 await loginAs(page, 'ogrenci3@eduexam.local');
 await page.goto(`${BASE}/user/exam_play.php?attempt_id=${aid}`);
 await expect(page.locator('#exam-timer-display')).toBeVisible();
 await expect(page.locator('#exam-navigator-grid')).toBeVisible();
 await expect(page.locator('#exam-question-panel')).toBeVisible();
 await expect(page.locator('.exam-nav-btn')).toHaveCount(10);
 await expect(page.locator('.exam-nav-btn.is-current')).toContainText('1');
 });

 test('Timer mm:ss formatında ve azalıyor', async ({ context, page }) => {
 await context.clearCookies();
 const aid = seedAttempt('ogrenci3@eduexam.local', 1);
 await loginAs(page, 'ogrenci3@eduexam.local');
 await page.goto(`${BASE}/user/exam_play.php?attempt_id=${aid}`);
 // Timer'ın gerçek mm:ss değerine set olmasını bekle (JS init süresi tolerans)
 await page.waitForFunction(
 () => /^\d{2}:\d{2}$/.test(document.querySelector('#exam-timer-display')?.textContent || ''),
 null, { timeout: 8000 }
 );
 const t1 = await page.locator('#exam-timer-display').textContent();
 expect(t1).toMatch(/^\d{2}:\d{2}$/);
 // Timer değerinin değişmesini bekle (1s tick)
 await page.waitForFunction(
 (initial) => document.querySelector('#exam-timer-display')?.textContent !== initial,
 t1, { timeout: 5000 }
 );
 });

 test('Şık tıkla → option selected + navigator answered', async ({ context, page }) => {
 await context.clearCookies();
 const aid = seedAttempt('ogrenci3@eduexam.local', 1);
 await loginAs(page, 'ogrenci3@eduexam.local');
 await page.goto(`${BASE}/user/exam_play.php?attempt_id=${aid}`);
 await page.click('input[type="radio"][value="B"]');
 await expect(page.locator('.exam-option--selected')).toContainText(/B/);
 await page.waitForTimeout(800);
 await expect(page.locator('.exam-nav-btn').first()).toHaveClass(/is-answered/);
 });

 test('Navigator butonu → soru değişir', async ({ context, page }) => {
 await context.clearCookies();
 const aid = seedAttempt('ogrenci3@eduexam.local', 1);
 await loginAs(page, 'ogrenci3@eduexam.local');
 await page.goto(`${BASE}/user/exam_play.php?attempt_id=${aid}`);
 await page.locator('.exam-nav-btn').nth(2).click();
 await expect(page.locator('.exam-question__index')).toContainText('3');
 await expect(page.locator('.exam-nav-btn.is-current')).toContainText('3');
 });

 test('Sınavı Bitir modal + onay → result page', async ({ context, page }) => {
 await context.clearCookies();
 const aid = seedAttempt('ogrenci3@eduexam.local', 1);
 await loginAs(page, 'ogrenci3@eduexam.local');
 await page.goto(`${BASE}/user/exam_play.php?attempt_id=${aid}`);
 await page.click('button[data-bs-target="#finishExamModal"]');
 await expect(page.locator('#finishExamModal')).toBeVisible();
 await page.click('#finishExamConfirm');
 await page.waitForURL(/\/user\/exam_result\.php\?attempt_id=\d+/);
 await expect(page.locator('h1')).toContainText(/JavaScript/);
 });

 test('Tamamlanmış attempt → exam_result\'a redirect', async ({ context, page }) => {
 await context.clearCookies();
 await loginAs(page, 'ogrenci1@eduexam.local');
 await page.goto(`${BASE}/user/exam_play.php?attempt_id=1`);
 await expect(page).toHaveURL(/\/user\/exam_result\.php\?attempt_id=1/);
 });
});
