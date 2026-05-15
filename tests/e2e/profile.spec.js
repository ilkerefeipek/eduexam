// @ts-check
const { test, expect } = require('@playwright/test');
const { execSync } = require('child_process');

const BASE = 'http://localhost/eduexam';

function restorePassword(email, plainPwd) {
 const fs = require('fs');
 const phpScript = `<?php require 'C:/xampp/htdocs/eduexam/config/db.php'; $h = password_hash('${plainPwd}', PASSWORD_BCRYPT); $s = db()->prepare("UPDATE users SET password_hash = ? WHERE email = ?"); $s->execute([$h, '${email}']);`;
 const tmpFile = require('os').tmpdir() + '/restore-pwd-' + Date.now() + '.php';
 fs.writeFileSync(tmpFile, phpScript);
 try { execSync(`"C:/xampp/php/php.exe" "${tmpFile}"`, { stdio: 'pipe' }); } catch (e) {}
 fs.unlinkSync(tmpFile);
}

test.describe('profile', () => {
 test.afterAll(() => {
 restorePassword('egitmen@eduexam.local', 'Egitmen123!');
 restorePassword('ogrenci1@eduexam.local', 'Ogrenci123!');
 restorePassword('ogrenci2@eduexam.local', 'Ogrenci123!');
 });

 test('Admin profil sayfası bilgileri ve form', async ({ context, page }) => {
 await context.clearCookies();
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', 'egitmen@eduexam.local');
 await page.fill('input[name="password"]', 'Egitmen123!');
 await page.click('button[type="submit"]');
 await page.waitForURL(/admin\/dashboard/);
 await page.goto(`${BASE}/admin/profile.php`);
 await expect(page.locator('h1').first()).toContainText('Profilim');
 await expect(page.locator('input[name="current_password"]')).toBeVisible();
 await expect(page.locator('input[name="new_password"]')).toBeVisible();
 });

 test('Yanlış mevcut şifre → hata', async ({ context, page }) => {
 await context.clearCookies();
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', 'ogrenci1@eduexam.local');
 await page.fill('input[name="password"]', 'Ogrenci123!');
 await page.click('button[type="submit"]');
 await page.waitForURL(/user\/dashboard/);
 await page.goto(`${BASE}/user/profile.php`);
 await page.fill('input[name="current_password"]', 'WrongOld1!');
 await page.fill('input[name="new_password"]', 'NewPass123!');
 await page.fill('input[name="new_password_confirm"]', 'NewPass123!');
 await page.click('button[type="submit"]');
 await expect(page.locator('.alert-danger,.alert-error')).toBeVisible();
 });

 test('Yeni şifre eşleşmiyor → hata', async ({ context, page }) => {
 await context.clearCookies();
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', 'ogrenci1@eduexam.local');
 await page.fill('input[name="password"]', 'Ogrenci123!');
 await page.click('button[type="submit"]');
 await page.waitForURL(/user\/dashboard/);
 await page.goto(`${BASE}/user/profile.php`);
 await page.fill('input[name="current_password"]', 'Ogrenci123!');
 await page.fill('input[name="new_password"]', 'NewPass123!');
 await page.fill('input[name="new_password_confirm"]', 'Different1!');
 await page.click('button[type="submit"]');
 await expect(page.locator('.alert-danger,.alert-error')).toBeVisible();
 });

 test('Başarılı şifre değişimi + yeni şifre ile login', async ({ context, page }) => {
 const newPwd = 'TempNew123!';
 await context.clearCookies();
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', 'ogrenci2@eduexam.local');
 await page.fill('input[name="password"]', 'Ogrenci123!');
 await page.click('button[type="submit"]');
 await page.waitForURL(/user\/dashboard/);
 await page.goto(`${BASE}/user/profile.php`);
 await page.fill('input[name="current_password"]', 'Ogrenci123!');
 await page.fill('input[name="new_password"]', newPwd);
 await page.fill('input[name="new_password_confirm"]', newPwd);
 await page.click('button[type="submit"]');
 await expect(page.locator('.alert-success')).toBeVisible();
 // logout POST-only — context.clearCookies oturum sıfırlama için yeterli
 await page.context().clearCookies();
 await page.goto(`${BASE}/auth/login.php`);
 await page.fill('input[name="email"]', 'ogrenci2@eduexam.local');
 await page.fill('input[name="password"]', newPwd);
 await page.click('button[type="submit"]');
 await page.waitForURL(/user\/dashboard/);
 restorePassword('ogrenci2@eduexam.local', 'Ogrenci123!');
 });
});
