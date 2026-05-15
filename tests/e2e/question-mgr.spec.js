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

function deleteQuestionByText(text) {
 const fs = require('fs');
 const sqlFile = require('os').tmpdir() + '/cleanup-q-' + Date.now() + '.sql';
 fs.writeFileSync(sqlFile, `DELETE FROM questions WHERE question_text = '${text.replace(/'/g, "''")}';`);
 try { execSync(`"C:/xampp/php/php.exe" "C:/xampp/htdocs/eduexam/data/apply_sql.php" "${sqlFile}" --no-substitute`, { stdio: 'pipe' }); } catch (e) {}
 fs.unlinkSync(sqlFile);
}

test.describe('Soru yönetimi', () => {
 const tQuestion = 'Playwright soru ' + Date.now();
 test.beforeEach(() => deleteQuestionByText(tQuestion));
 test.afterAll(() => deleteQuestionByText(tQuestion));

 test('Var olan sorular listelenir (seed: exam_id=1 için 10)', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 await page.goto(`${BASE}/admin/question_manager.php?exam_id=1`);
 await expect(page.locator('h1')).toContainText('Soru');
 const items = page.locator('.question-item');
 await expect(items).toHaveCount(10);
 });

 test('Yeni soru ekleme formu çalışır', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 await page.goto(`${BASE}/admin/question_manager.php?exam_id=1`);
 await page.fill('textarea[name="question_text"]', tQuestion);
 await page.fill('input[name="option_a"]', 'A şıkkı');
 await page.fill('input[name="option_b"]', 'B şıkkı');
 await page.fill('input[name="option_c"]', 'C şıkkı');
 await page.fill('input[name="option_d"]', 'D şıkkı');
 await page.click('input[name="correct_option"][value="B"]');
 await page.click('button[type="submit"]');
 await expect(page).toHaveURL(/\/admin\/question_manager\.php/);
 await expect(page.locator('.question-item', { hasText: tQuestion })).toBeVisible();
 });

 test('Olmayan exam_id → liste\'ye redirect', async ({ context, page }) => {
 await context.clearCookies();
 await loginAsAdmin(page);
 await page.goto(`${BASE}/admin/question_manager.php?exam_id=99999`);
 await expect(page).toHaveURL(/\/admin\/exams_list\.php/);
 });
});
