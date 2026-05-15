// @ts-check
const { test, expect } = require('@playwright/test');
const { execSync } = require('child_process');
const fs = require('fs');
const os = require('os');

const BASE = 'http://localhost/eduexam';

function runSql(sql) {
 const tmp = os.tmpdir() + '/eduexam-faz10-' + Date.now() + '-' + Math.random().toString(36).slice(2, 8) + '.sql';
 fs.writeFileSync(tmp, sql);
 try { execSync(`"C:/xampp/php/php.exe" "C:/xampp/htdocs/eduexam/data/apply_sql.php" "${tmp}" --no-substitute`, { stdio: 'pipe' }); } catch (e) {}
 fs.unlinkSync(tmp);
}

const DEMO_EMAIL = 'demo-faz10@eduexam.local';
const DEMO_NAME = 'Demo Demo';
const DEMO_PWD = 'DemoPwd123!';
const DEMO_EXAM_TITLE = 'Tam Demo Sınav';

test.describe.serial('Uçtan uca demo akışı', () => {
 test.beforeAll(() => {
 runSql(`DELETE FROM users WHERE email = '${DEMO_EMAIL}';`);
 runSql(`DELETE FROM exams WHERE title = '${DEMO_EXAM_TITLE}';`);
 });

 test.afterAll(() => {
 runSql(`DELETE FROM users WHERE email = '${DEMO_EMAIL}';`);
 runSql(`DELETE FROM exams WHERE title = '${DEMO_EXAM_TITLE}';`);
 });

 test('1) Yeni öğrenci kaydı → login → user dashboard', async ({ context, page }) => {
 await context.clearCookies();
 await page.goto(`${BASE}/auth/register.php`);
 await page.fill('input[name="full_name"]', DEMO_NAME);
 await page.fill('input[name="email"]', DEMO_EMAIL);
 await page.fill('input[name="password"]', DEMO_PWD);
 await page.fill('input[name="password_confirm"]', DEMO_PWD);
 await page.click('button[type="submit"]');
 await page.waitForURL(/auth\/login/);
 await expect(page.locator('.alert-success')).toBeVisible();
 await page.fill('input[name="email"]', DEMO_EMAIL);
 await page.fill('input[name="password"]', DEMO_PWD);
 await page.click('button[type="submit"]');
 await page.waitForURL(/user\/dashboard/);
 });

 test('2) Eğitmen sınav oluştur + 3 soru ekle', async ({ context, page }) => {
 await context.clearCookies();
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', 'egitmen@eduexam.local');
 await page.fill('input[name="password"]', 'Egitmen123!');
 await page.click('button[type="submit"]');
 await page.waitForURL(/admin\/dashboard/);

 await page.goto(`${BASE}/admin/exam_create.php`);
 await page.fill('input[name="title"]', DEMO_EXAM_TITLE);
 await page.selectOption('select[name="category_id"]', { index: 1 });
 await page.fill('input[name="duration_minutes"]', '30');
 await page.fill('input[name="pass_score"]', '60');
 await page.fill('input[name="start_at"]', '2026-01-01T09:00');
 await page.fill('input[name="end_at"]', '2027-12-31T23:59');
 await page.selectOption('select[name="status"]', 'active');
 await page.evaluate(() => document.querySelector('form[action*="exam_create.php"]').submit());
 await page.waitForURL(/admin\/exams_list/);

 // Yeni exam_id'yi DB'den bul (en güvenilir)
 const examIdRaw = execSync(
 `"C:/xampp/php/php.exe" -r "require 'C:/xampp/htdocs/eduexam/config/db.php'; $s=db()->prepare('SELECT id FROM exams WHERE title=? LIMIT 1'); $s->execute(['${DEMO_EXAM_TITLE}']); echo $s->fetchColumn();"`,
 { stdio: 'pipe' }
 ).toString().trim();
 const examId = parseInt(examIdRaw, 10);
 expect(examId).toBeGreaterThan(0);
 process.env.FAZ10_EXAM_ID = String(examId);

 // 3 soru ekle (manuel form, doğru cevap A)
 await page.goto(`${BASE}/admin/question_manager.php?exam_id=${examId}`);
 const questions = [
 { text: "PHP'de değişken hangi sembolle başlar?", a: '$', b: '@', c: '#', d: '&' },
 { text: 'HTTP 200 ne anlama gelir?', a: 'Başarılı', b: 'Hata', c: 'Yönlendirme', d: 'Yetkisiz' },
 { text: 'MySQL bir ___ veritabanıdır.', a: 'İlişkisel', b: 'Doküman', c: 'Grafik', d: 'Anahtar-değer' },
 ];
 for (const q of questions) {
 await page.fill('textarea[name="question_text"]', q.text);
 await page.fill('input[name="option_a"]', q.a);
 await page.fill('input[name="option_b"]', q.b);
 await page.fill('input[name="option_c"]', q.c);
 await page.fill('input[name="option_d"]', q.d);
 await page.check('input[name="correct_option"][value="A"]');
 await page.evaluate(() => document.querySelector('form[action*="question_manager.php"]').submit());
 await page.waitForLoadState('domcontentloaded');
 }

 await page.goto(`${BASE}/admin/question_manager.php?exam_id=${examId}`);
 // Soru listesi: <li class="question-item"> + başlıkta "Mevcut Sorular (3)"
 await expect(page.getByRole('heading', { name: /Mevcut Sorular \(3\)/ })).toBeVisible();
 });

 test('3) Demo öğrenci sınava girer + 2 doğru / 1 boş + finish', async ({ context, page }) => {
 const examId = parseInt(process.env.FAZ10_EXAM_ID || '0', 10);
 expect(examId).toBeGreaterThan(0);

 await context.clearCookies();
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', DEMO_EMAIL);
 await page.fill('input[name="password"]', DEMO_PWD);
 await page.click('button[type="submit"]');
 await page.waitForURL(/user\/dashboard/);

 await page.goto(`${BASE}/user/available_exams.php`);
 await expect(page.locator('main')).toContainText(DEMO_EXAM_TITLE);

 // exam_start.php sayfasına git
 await page.goto(`${BASE}/user/exam_start.php?exam_id=${examId}`);
 // Kural ekranı → form POST
 await page.evaluate(() => document.querySelector('form[action*="exam_start.php"]').submit());
 await page.waitForURL(/exam_play/, { timeout: 10000 });

 // Soru 1: A şıkkını işaretle (doğru) - exam_play render edilince ilk soruyu tıkla
 await page.waitForSelector('.exam-option', { timeout: 5000 });
 await page.click('.exam-option:nth-of-type(1)');
 await page.waitForTimeout(800);

 // Soru 2: navigator 2'ye git, A şıkkını seç (doğru)
 await page.click('.exam-nav-btn[data-question-index="1"]');
 await page.waitForTimeout(300);
 await page.click('.exam-option:nth-of-type(1)');
 await page.waitForTimeout(800);

 // Soru 3: boş bırak

 // Bitir modal aç + confirm
 await page.click('button[data-bs-target="#finishExamModal"]');
 await page.waitForSelector('#finishExamModal.show', { timeout: 3000 });
 await page.click('#finishExamConfirm');
 await page.waitForURL(/exam_result/, { timeout: 15000 });

 // Sonuç: 2 doğru / 3 toplam = 67 puan (round(2/3 * 100) = 67)
 await expect(page.locator('.result-card')).toBeVisible();
 const scoreText = await page.locator('.result-card').textContent();
 expect(scoreText).toMatch(/6[67]/);
 });

 test('4) Eğitmen rapor sayfasında demo sonucu görür', async ({ context, page }) => {
 await context.clearCookies();
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', 'egitmen@eduexam.local');
 await page.fill('input[name="password"]', 'Egitmen123!');
 await page.click('button[type="submit"]');
 await page.waitForURL(/admin\/dashboard/);

 await page.goto(`${BASE}/admin/results_overview.php`);
 await expect(page.locator('table')).toContainText(DEMO_NAME);
 await expect(page.locator('table')).toContainText(DEMO_EXAM_TITLE);
 });
});
