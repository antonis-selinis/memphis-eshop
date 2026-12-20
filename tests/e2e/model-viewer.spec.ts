import { test, expect } from '@playwright/test';

// Needs: npm run setup && npm run seed
test('3D toggle swaps photo for viewer', async ({ page }) => {
  await page.goto('/product/pantofla-3d/');
  const toggle = page.getByRole('button', { name: 'Προβολή 3D' });
  const viewer = page.locator('model-viewer');
  const gallery = page.locator('.woocommerce-product-gallery');
  await expect(viewer).toBeHidden();
  await toggle.click();
  await expect(viewer).toBeVisible();
  await expect(gallery).toBeHidden();
  await page.getByRole('button', { name: 'Φωτογραφίες' }).click();
  await expect(viewer).toBeHidden();
  await expect(gallery).toBeVisible();
});

test('no 3D button on a product without a model', async ({ page }) => {
  await page.goto('/product/pantofla-test/');
  await expect(page.getByRole('button', { name: 'Προβολή 3D' })).toHaveCount(0);
});
