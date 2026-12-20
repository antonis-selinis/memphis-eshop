import { test, expect } from '@playwright/test';

test('homepage responds', async ({ request }) => {
  expect((await request.get('/')).status()).toBe(200);
  expect((await request.get('/shop/')).status()).toBe(200);
});
