<script setup>
import { onMounted, ref } from 'vue'
import { fetchListings } from './api.js'
import PriceFilter from './components/PriceFilter.vue'
import ViewingRequestForm from './components/ViewingRequestForm.vue'
import ListingDescription from './components/ListingDescription.vue'

const filters = ref({ min_price: null, max_price: null })
const page = ref(1)
const result = ref({ items: [], total: 0, total_pages: 0 })
const selected = ref(null)

async function load() {
  result.value = await fetchListings({ ...filters.value, page: page.value, per_page: 10 })
}

function onFilter(next) {
  filters.value = next
  page.value = 1
  load()
}

function goTo(next) {
  page.value = next
  load()
}

onMounted(load)
</script>

<template>
  <main>
    <h1>Listings</h1>
    <PriceFilter @change="onFilter" />
    <p>{{ result.total }} listings</p>
    <ul>
      <li v-for="item in result.items" :key="item.id" data-test="listing">
        <strong>{{ item.title }}</strong> · {{ item.city }} · €{{ item.price.toLocaleString('en') }}
        <ListingDescription :text="item.description" />
        <button v-if="selected !== item.id" type="button" @click="selected = item.id">Book a viewing</button>
        <ViewingRequestForm v-else :listing-id="item.id" />
      </li>
    </ul>
    <nav aria-label="Pages">
      <button v-for="n in result.total_pages" :key="n" type="button" :disabled="n === page" @click="goTo(n)">{{ n }}</button>
    </nav>
  </main>
</template>
