// @ts-check
const { test, expect } = require('@playwright/test');

const BASE = 'http://localhost/eduexam';

async function loginAs(page, email = 'ogrenci1@eduexam.local') {
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', email);
 await page.fill('input[name="password"]', 'Ogrenci123!');
 await page.click('button[type="submit"]');
 await page.waitForURL(/\/user\/dashboard\.php/);
}

test.describe('exam_result', () => {
 test('Anonim → login\'e yönlenir', async ({ page }) => {
 await page.goto(`${BASE}/user/exam_result.php?attempt_id=1`);
 await expect(page).toHaveURL(/\/auth\/login\.php/);
 });

 test('Tamamlanmış attempt: büyük puan kartı + geç/kal badge görünür', async ({ context, page }) => {
 await context.clearCookies();
 await loginAs(page, 'ogrenci1@eduexam.local');
 await page.goto(`${BASE}/user/exam_result.php?attempt_id=1`);
 await expect(page.locator('.result-card')).toBeVisible();
 await expect(page.locator('.result-card__score')).toContainText('70');
 await expect(page.locator('.result-card__badge')).toContainText(/geç/i);
 await expect(page.locator('.result-card__badge--pass')).toBeVisible();
 });

 test('Doğru / yanlış / boş sayıları görünür', async ({ context, page }) => {
 await context.clearCookies();
 await loginAs(page, 'ogrenci1@eduexam.local');
 await page.goto(`${BASE}/user/exam_result.php?attempt_id=1`);
 // Ahmet seed: 7 doğru, 2 yanlış, 1 boş
 await expect(page.locator('.result-stat--correct')).toContainText('7');
 await expect(page.locator('.result-stat--wrong')).toContainText('2');
 await expect(page.locator('.result-stat--empty')).toContainText('1');
 });

 test('Süre kullanımı görünür', async ({ context, page }) => {
 await context.clearCookies();
 await loginAs(page, 'ogrenci1@eduexam.local');
 await page.goto(`${BASE}/user/exam_result.php?attempt_id=1`);
 await expect(page.locator('.result-duration')).toContainText(/dakika|dk/i);
 });

 test('"Soruları İncele" toggle açılır + soru detayları', async ({ context, page }) => {
 await context.clearCookies();
 await loginAs(page, 'ogrenci1@eduexam.local');
 await page.goto(`${BASE}/user/exam_result.php?attempt_id=1`);
 const toggle = page.locator('.review-toggle');
 await toggle.click();
 await expect(page.locator('.review-question')).toHaveCount(10);
 });

 test('Doğru cevap yeşil, öğrenci yanlış cevabı kırmızı işaretli', async ({ context, page }) => {
 await context.clearCookies();
 await loginAs(page, 'ogrenci1@eduexam.local');
 await page.goto(`${BASE}/user/exam_result.php?attempt_id=1`);
 await page.click('.review-toggle');
 await expect(page.locator('.review-option--correct').first()).toBeVisible();
 await expect(page.locator('.review-option--wrong').first()).toBeVisible();
 });

 test('Başkasının attempt → redirect', async ({ context, page }) => {
 await context.clearCookies();
 await loginAs(page, 'ogrenci1@eduexam.local');
 // attempt#2 ogrenci2'ye ait
 await page.goto(`${BASE}/user/exam_result.php?attempt_id=2`);
 await expect(page).toHaveURL(/\/user\/(dashboard|available_exams)\.php/);
 });

 test('In_progress attempt → exam_play\'e yönlenir', async ({ context, page }) => {
 const { execSync } = require('child_process');
 // Strict cleanup: tüm test attempt'leri + ogrenci3 in_progress'i sil
 execSync(`"C:/xampp/php/php.exe" "C:/xampp/htdocs/eduexam/tests/php/reset_test_attempts.php"`, { stdio: 'pipe' });
 const aid = parseInt(execSync(`"C:/xampp/php/php.exe" "C:/xampp/htdocs/eduexam/tests/php/seed_test_attempt.php" ogrenci3@eduexam.local 1`, { stdio: 'pipe' }).toString().trim(), 10);
 await context.clearCookies();
 await loginAs(page, 'ogrenci3@eduexam.local');
 // Direkt URL'e git, redirect'in tetiklenmesini bekle
 await page.goto(`${BASE}/user/exam_result.php?attempt_id=${aid}`, { waitUntil: 'networkidle' });
 await expect(page).toHaveURL(new RegExp(`/user/exam_play\\.php\\?attempt_id=${aid}`));
 execSync(`"C:/xampp/php/php.exe" "C:/xampp/htdocs/eduexam/tests/php/reset_test_attempts.php"`, { stdio: 'pipe' });
 });
});
