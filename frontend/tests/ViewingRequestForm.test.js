import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'

vi.mock('../src/api.js', () => ({ createViewingRequest: vi.fn() }))
import { createViewingRequest } from '../src/api.js'
import ViewingRequestForm from '../src/components/ViewingRequestForm.vue'

async function fillForm(wrapper) {
  await wrapper.find('input[name="name"]').setValue('Ana')
  await wrapper.find('input[name="phone"]').setValue('+34 600 000 000')
  await wrapper.find('input[name="preferred_date"]').setValue('2027-01-10')
}

describe('INC-1 viewing request double submit', () => {
  beforeEach(() => {
    createViewingRequest.mockReset()
  })

  it('sends one request when the button is clicked twice before the API answers', async () => {
    let answer
    createViewingRequest.mockImplementation(() => new Promise((resolve) => { answer = resolve }))
    const wrapper = mount(ViewingRequestForm, { props: { listingId: 4 } })
    await fillForm(wrapper)

    await wrapper.find('form').trigger('submit')
    await wrapper.find('form').trigger('submit')
    answer({ id: 1 })
    await flushPromises()

    expect(createViewingRequest).toHaveBeenCalledTimes(1)
  })

  it('reuses one idempotency key when the visitor retries after a network error', async () => {
    createViewingRequest.mockRejectedValueOnce(new Error('network')).mockResolvedValueOnce({ id: 1 })
    const wrapper = mount(ViewingRequestForm, { props: { listingId: 4 } })
    await fillForm(wrapper)

    await wrapper.find('form').trigger('submit')
    await flushPromises()
    await wrapper.find('form').trigger('submit')
    await flushPromises()

    const keys = createViewingRequest.mock.calls.map(([, headers]) => headers?.['Idempotency-Key'])
    expect(keys[0]).toBeTruthy()
    expect(keys[1]).toBe(keys[0])
    expect(wrapper.text()).toContain('Request sent')
  })
})
