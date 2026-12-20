import { test, expect } from '@playwright/test';

// Needs: npm run setup && npm run seed

test('homepage sections', async ({ page }) => {
  await page.goto('/');
  await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
  for (const slug of ['women', 'men', 'kids', 'classics']) {
    await expect(page.locator(`main a[href*="/product-category/${slug}/"]`).first()).toBeVisible();
  }
  await expect(page.locator('.memphis-featured')).toBeVisible();
  await expect(page.locator('.memphis-store')).toBeVisible();
  const footer = page.locator('footer');
  for (const word of ['Κάρτα', 'IRIS', 'Αντικαταβολή', 'ACS', 'ΕΛΤΑ Courier', 'Γενική Ταχυδρομική', 'BOX NOW']) {
    await expect(footer).toContainText(word);
  }
});

test('no horizontal scroll', async ({ page }) => {
  for (const path of ['/', '/product/pantofla-test/', '/product-category/women/']) {
    await page.goto(path);
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
    expect(overflow, path).toBeLessThanOrEqual(0);
  }
});

test('size buttons', async ({ page }) => {
  await page.goto('/product/pantofla-test/');
  await expect(page.locator('select#pa_size')).toBeHidden();
  const add = page.locator('.single_add_to_cart_button');
  await expect(add).toHaveClass(/disabled/);
  await page.locator('.memphis-options[data-attribute="attribute_pa_colour"] button', { hasText: 'Μπεζ' }).click();
  const forty = page.locator('.memphis-options[data-attribute="attribute_pa_size"] button', { hasText: '40' });
  await expect(forty).toBeDisabled();
  await expect(forty).toHaveCSS('text-decoration-line', 'line-through');
  await page.locator('.memphis-options[data-attribute="attribute_pa_size"] button', { hasText: '39' }).click();
  await expect(add).not.toHaveClass(/disabled/);
});

test('category filters', async ({ page }) => {
  await page.goto('/product-category/women/');
  await expect(page.locator('.memphis-filters')).toContainText('Μέγεθος');
  await expect(page.locator('.memphis-filters')).toContainText('Χρώμα');
  await expect(page.locator('.memphis-filters')).toContainText('Τιμή');
});

test('search ignores Greek accents', async ({ page }) => {
  await page.goto('/?s=παντοφλα&post_type=product');
  await expect(page.getByText('Παντόφλα Test').first()).toBeVisible();
});

test('no external font requests', async ({ page }) => {
  const external: string[] = [];
  page.on('request', (r) => { if (/fonts\.(googleapis|gstatic)\.com/.test(r.url())) external.push(r.url()); });
  await page.goto('/');
  await page.waitForLoadState('networkidle');
  expect(external).toEqual([]);
});
