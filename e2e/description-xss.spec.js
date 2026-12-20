import { test, expect } from '@playwright/test'

// INC-4: the page and the API both send a CSP, so a pasted inline handler cannot run.
test('pages and API responses carry a Content-Security-Policy', async ({ page, request }) => {
  const res = await page.goto('/')
  expect(res.headers()['content-security-policy']).toContain("script-src 'self'")
  const errors = []
  page.on('pageerror', (e) => errors.push(e.message))
  await expect(page.locator('[data-test="listing"]').first()).toBeVisible()
  await expect(page.locator('.description').first()).toContainText('Walk to shops')
  expect(errors).toEqual([])
  const api = await request.get('/api/listings')
  expect(api.headers()['content-security-policy']).toContain("default-src 'none'")
})
