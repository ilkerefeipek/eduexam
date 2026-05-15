// @ts-check
const { test, expect } = require('@playwright/test');
const { execSync } = require('child_process');

const BASE = 'http://localhost/eduexam';

// Her test başında bu e-postayı DB'den temizle (yeniden register olabilsin)
function cleanupUser(email) {
 const sqlFile = require('os').tmpdir() + '/cleanup-' + Date.now() + '.sql';
 require('fs').writeFileSync(sqlFile, `DELETE FROM users WHERE email = '${email}';`);
 try {
 execSync(`"C:/xampp/php/php.exe" "C:/xampp/htdocs/eduexam/data/apply_sql.php" "${sqlFile}" --no-substitute`,
 { stdio: 'pipe' });
 } catch (e) { /* user may not exist */ }
 require('fs').unlinkSync(sqlFile);
}

test.describe('Register', () => {
 const testEmail = 'newuser-pw@eduexam.local';

 test.beforeEach(async () => { cleanupUser(testEmail); });
 test.afterAll(async () => { cleanupUser(testEmail); });

 test('Başarılı kayıt → login sayfasına yönlenir + success flash', async ({ page }) => {
 await page.goto(`${BASE}/auth/register.php`);
 await page.fill('input[name="full_name"]', 'Test Newuser');
 await page.fill('input[name="email"]', testEmail);
 await page.fill('input[name="password"]', 'Test1234!');
 await page.fill('input[name="password_confirm"]', 'Test1234!');
 await page.click('button[type="submit"]');
 await expect(page).toHaveURL(/\/auth\/login\.php/);
 await expect(page.locator('.alert-success')).toBeVisible();
 });

 test('Boş e-posta → hata gösterilir, kayıt olmaz', async ({ page }) => {
 await page.goto(`${BASE}/auth/register.php`);
 await page.fill('input[name="full_name"]', 'Eksik Email');
 await page.fill('input[name="password"]', 'Test1234!');
 await page.fill('input[name="password_confirm"]', 'Test1234!');
 await page.click('button[type="submit"]');
 await expect(page).toHaveURL(/\/auth\/register\.php/);
 await expect(page.locator('.alert-error,.invalid-feedback')).toBeVisible();
 });

 test('Zayıf şifre (kısa) → hata', async ({ page }) => {
 await page.goto(`${BASE}/auth/register.php`);
 await page.fill('input[name="full_name"]', 'Zayif Sifre');
 await page.fill('input[name="email"]', 'weak-' + testEmail);
 await page.fill('input[name="password"]', 'Aa1');
 await page.fill('input[name="password_confirm"]', 'Aa1');
 await page.click('button[type="submit"]');
 await expect(page).toHaveURL(/\/auth\/register\.php/);
 await expect(page.locator('.alert-error,.invalid-feedback')).toBeVisible();
 });

 test('Şifreler eşleşmiyor → hata', async ({ page }) => {
 await page.goto(`${BASE}/auth/register.php`);
 await page.fill('input[name="full_name"]', 'Mismatch');
 await page.fill('input[name="email"]', 'mismatch-' + testEmail);
 await page.fill('input[name="password"]', 'Test1234!');
 await page.fill('input[name="password_confirm"]', 'Test9999!');
 await page.click('button[type="submit"]');
 await expect(page).toHaveURL(/\/auth\/register\.php/);
 await expect(page.locator('.alert-error,.invalid-feedback')).toBeVisible();
 });

 test('Var olan e-posta → hata (UNIQUE)', async ({ page }) => {
 // egitmen@eduexam.local seed'de var
 await page.goto(`${BASE}/auth/register.php`);
 await page.fill('input[name="full_name"]', 'Duplicate');
 await page.fill('input[name="email"]', 'egitmen@eduexam.local');
 await page.fill('input[name="password"]', 'Test1234!');
 await page.fill('input[name="password_confirm"]', 'Test1234!');
 await page.click('button[type="submit"]');
 await expect(page).toHaveURL(/\/auth\/register\.php/);
 await expect(page.locator('.alert-error')).toBeVisible();
 });
});
