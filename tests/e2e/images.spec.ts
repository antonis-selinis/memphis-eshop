import { test, expect, Locator } from '@playwright/test';

// Needs: npm run setup && npm run seed
async function expectLoaded(img: Locator, needsAlt = true) {
  await img.scrollIntoViewIfNeeded();
  await expect(img).toBeVisible();
  expect(await img.evaluate((el: HTMLImageElement) => el.complete && el.naturalWidth > 0)).toBe(true);
  if (needsAlt) expect((await img.getAttribute('alt')) ?? '').not.toBe('');
}

test('homepage hero picture loads', async ({ page }) => {
  await page.goto('/');
  await expectLoaded(page.locator('.memphis-hero img'));
});

test('each category tile has a picture', async ({ page }) => {
  await page.goto('/');
  const imgs = page.locator('.memphis-tile img');
  await expect(imgs).toHaveCount(4);
  for (let i = 0; i < 4; i++) await expectLoaded(imgs.nth(i), false);
});

test('shop section picture loads', async ({ page }) => {
  await page.goto('/');
  await expectLoaded(page.locator('.memphis-store img'));
});

test('demo product has a product photo', async ({ page }) => {
  await page.goto('/product/pantofla-test/');
  await expectLoaded(page.locator('.woocommerce-product-gallery img').first());
});
