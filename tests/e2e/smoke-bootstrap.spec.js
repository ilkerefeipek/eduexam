// @ts-check
const { test, expect } = require('@playwright/test');

const APP_URL = 'http://localhost/eduexam/';

test.describe('Bootstrap smoke', () => {
  test('index.php 200 döner ve EduExam başlığını içerir', async ({ context, page }) => {
    await context.clearCookies();
    const response = await page.goto(APP_URL);
    expect(response?.status()).toBe(200);
    await expect(page.locator('.welcome h1')).toContainText('EduExam');
  });

  test('Login ve Register linkleri tıklanabilir', async ({ context, page }) => {
    await context.clearCookies();
    await page.goto(APP_URL);
    const loginLink = page.locator('a[href*="login"]');
    const registerLink = page.locator('a[href*="register"]');
    await expect(loginLink).toBeVisible();
    await expect(registerLink).toBeVisible();
  });
});
