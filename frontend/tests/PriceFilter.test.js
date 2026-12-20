import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import PriceFilter from '../src/components/PriceFilter.vue'

async function applyMax(value) {
  const wrapper = mount(PriceFilter)
  await wrapper.find('input[name="max_price"]').setValue(value)
  await wrapper.find('form').trigger('submit')
  return wrapper
}

describe('INC-2 price filter reads prices the way visitors type them', () => {
  it.each([
    ['120 000', 120000],
    ['120\u00a0000 €', 120000],
    ['250.000', 250000],
    ['250,000', 250000],
    ['1.250.000', 1250000],
    ['99,5', 99.5],
    ['180000', 180000],
  ])('"%s" filters by %d', async (typed, expected) => {
    const wrapper = await applyMax(typed)
    expect(wrapper.emitted('change')[0][0].max_price).toBe(expected)
  })

  it('does not search with a value it cannot read, and says why', async () => {
    const wrapper = await applyMax('about 200k')
    expect(wrapper.emitted('change')).toBeUndefined()
    expect(wrapper.text()).toContain('Enter a price in euros')
  })
})
