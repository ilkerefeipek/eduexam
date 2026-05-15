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

async function createDisposableExam(title) {
 const fs = require('fs');
 const sqlFile = require('os').tmpdir() + '/insert-' + Date.now() + '.sql';
 fs.writeFileSync(sqlFile, `
INSERT INTO exams (title, category_id, duration_minutes, pass_score, start_at, end_at, status, created_by, created_at)
VALUES ('${title}', 1, 30, 60, '2026-06-01 09:00:00', '2026-07-01 23:59:59', 'draft', 1, NOW());`);
 execSync(`"C:/xampp/php/php.exe" "C:/xampp/htdocs/eduexam/data/apply_sql.php" "${sqlFile}" --no-substitute`, { stdio: 'pipe' });
 fs.unlinkSync(sqlFile);
 // Get id
 const idFile = require('os').tmpdir() + '/getid-' + Date.now() + '.php';
 fs.writeFileSync(idFile, `<?php require 'C:/xampp/htdocs/eduexam/config/db.php'; $s=db()->prepare("SELECT id FROM exams WHERE title=? ORDER BY id DESC LIMIT 1"); $s->execute(['${title}']); echo (int)$s->fetchColumn();`);
 const id = execSync(`"C:/xampp/php/php.exe" "${idFile}"`, { stdio: 'pipe' }).toString().trim();
 fs.unlinkSync(idFile);
 return parseInt(id, 10);
}

function cleanupByTitle(title) {
 const fs = require('fs');
 const sqlFile = require('os').tmpdir() + '/cleanup-' + Date.now() + '.sql';
 fs.writeFileSync(sqlFile, `DELETE FROM exams WHERE title LIKE '${title}%';`);
 try { execSync(`"C:/xampp/php/php.exe" "C:/xampp/htdocs/eduexam/data/apply_sql.php" "${sqlFile}" --no-substitute`, { stdio: 'pipe' }); } catch (e) {}
 fs.unlinkSync(sqlFile);
}

test.describe('Sınav silme', () => {
 test.afterAll(() => {
 cleanupByTitle('Silinecek');
 cleanupByTitle('CSRF Test');
 });

 test('Silme onayı → DB\'den silinir + liste güncellenir', async ({ context, page }) => {
 const id = await createDisposableExam('Silinecek Sınav ' + Date.now());
 expect(id).toBeGreaterThan(0);

 await context.clearCookies();
 await loginAsAdmin(page);
 await page.goto(`${BASE}/admin/exams_list.php`);

 const csrfToken = await page.locator('input[name="csrf"]').first().inputValue();
 const response = await page.request.post(`${BASE}/admin/exam_delete.php`, {
 form: { csrf: csrfToken, exam_id: String(id) },
 maxRedirects: 0,
 });
 expect([302, 303]).toContain(response.status());

 await page.reload();
 await expect(page.locator('table')).not.toContainText('Silinecek Sınav');
 });

 test('Eksik CSRF → silmez', async ({ context, page }) => {
 const id = await createDisposableExam('CSRF Test ' + Date.now());

 await context.clearCookies();
 await loginAsAdmin(page);

 const response = await page.request.post(`${BASE}/admin/exam_delete.php`, {
 form: { exam_id: String(id) },
 maxRedirects: 0,
 });
 expect([302, 303, 400, 403]).toContain(response.status());

 await page.goto(`${BASE}/admin/exams_list.php`);
 await expect(page.locator('table')).toContainText('CSRF Test');
 });
});
