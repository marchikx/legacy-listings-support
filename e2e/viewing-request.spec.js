import { test, expect } from '@playwright/test'

test('a visitor can book a viewing from the listings page', async ({ page, request }) => {
  await page.goto('/')
  await expect(page.locator('[data-test="listing"]').first()).toBeVisible()
  const listing = page.locator('[data-test="listing"]').nth(3)
  await listing.getByRole('button', { name: 'Book a viewing' }).click()
  await listing.getByLabel('Name').fill('Ana')
  await listing.getByLabel('Phone').fill('+34 600 000 000')
  await listing.getByLabel('Date').fill('2027-01-10')
  // INC-1: impatient visitors double-click the submit button
  await listing.getByRole('button', { name: 'Request viewing' }).dblclick()
  await expect(listing.getByText('Request sent')).toBeVisible()

  const res = await request.get('/api/viewing-requests?listing_id=4')
  expect((await res.json()).count).toBe(1)
})
