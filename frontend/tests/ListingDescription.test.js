import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import { readFileSync, readdirSync } from 'node:fs'
import { join } from 'node:path'
import ListingDescription from '../src/components/ListingDescription.vue'

// INC-4: an agent pasted a description from a partner portal; the HTML in it ran in visitors' browsers.
const pasted = 'Sea views.\n<img src="x" onerror="window.__stolen = document.cookie">'

describe('listing description', () => {
  it('shows pasted HTML as text and never creates elements from it', () => {
    const wrapper = mount(ListingDescription, { props: { text: pasted } })
    expect(wrapper.find('img').exists()).toBe(false)
    expect(wrapper.text()).toContain('<img src="x"')
  })

  it('keeps the line breaks agents type', () => {
    const wrapper = mount(ListingDescription, { props: { text: 'Bright flat.\nNear the beach.' } })
    expect(wrapper.find('br').exists()).toBe(false)
    expect(wrapper.element.textContent).toBe('Bright flat.\nNear the beach.')
    expect(wrapper.classes()).toContain('description')
  })
})

describe('recurrence guard', () => {
  it('no component renders raw HTML with v-html', () => {
    const dir = join(__dirname, '../src/components')
    const files = [join(__dirname, '../src/App.vue'), ...readdirSync(dir).map((f) => join(dir, f))]
    const offenders = files.filter((f) => readFileSync(f, 'utf8').includes('v-html'))
    expect(offenders).toEqual([])
  })
})
