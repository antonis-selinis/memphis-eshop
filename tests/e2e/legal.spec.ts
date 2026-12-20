import { test, expect } from '@playwright/test';

// Needs: npm run setup && npm run seed
const pages = ['oroi-chrisis', 'politiki-aporritou', 'politiki-cookies', 'epistrofes', 'odigos-megethon', 'epikoinonia'];

test('legal pages exist', async ({ request }) => {
  for (const slug of pages) expect((await request.get(`/${slug}/`)).status(), slug).toBe(200);
});

test('footer links the shop pages', async ({ page }) => {
  await page.goto('/');
  for (const slug of ['epistrofes', 'odigos-megethon', 'epikoinonia', 'oroi-chrisis', 'politiki-aporritou']) {
    await expect(page.locator(`footer a[href="/${slug}/"]`)).toHaveCount(1);
  }
});

test('returns page states the 14-day right', async ({ page }) => {
  await page.goto('/epistrofes/');
  await expect(page.locator('main')).toContainText('14 ημερών');
});

test('checkout asks to accept the terms', async ({ page }) => {
  await page.goto('/product/pantofla-test/');
  await page.locator('.memphis-options[data-attribute="attribute_pa_colour"] button', { hasText: 'Μπορντό' }).click();
  await page.locator('.memphis-options[data-attribute="attribute_pa_size"] button', { hasText: '38' }).click();
  await page.locator('.single_add_to_cart_button').click();
  await page.goto('/checkout/');
  await expect(page.getByRole('link', { name: /όρους|Όροι/ })).toBeVisible();
});
