import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import App from '../src/App.vue'

describe('listings page', () => {
  beforeEach(() => {
    globalThis.fetch = vi.fn(async () => ({
      ok: true,
      json: async () => ({
        items: [{ id: 1, title: '2-room apartment #01', city: 'Málaga', price: 89500, rooms: 2 }],
        page: 1, per_page: 10, total: 1, total_pages: 1,
      }),
    }))
  })

  it('renders listings returned by the API', async () => {
    const wrapper = mount(App)
    await flushPromises()
    expect(wrapper.findAll('[data-test="listing"]')).toHaveLength(1)
    expect(wrapper.text()).toContain('€89,500')
  })
})
