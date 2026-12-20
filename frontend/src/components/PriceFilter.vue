<script setup>
import { ref } from 'vue'
import { parsePrice } from '../price.js'

const emit = defineEmits(['change'])
const minPrice = ref('')
const maxPrice = ref('')
const error = ref('')

function apply() {
  const min = parsePrice(minPrice.value)
  const max = parsePrice(maxPrice.value)
  if (Number.isNaN(min) || Number.isNaN(max)) {
    error.value = 'Enter a price in euros, for example 120 000.'
    return
  }
  error.value = ''
  emit('change', { min_price: min, max_price: max })
}
</script>

<template>
  <form @submit.prevent="apply" aria-label="Price filter">
    <label>Min price, €<input v-model="minPrice" name="min_price" inputmode="decimal" /></label>
    <label>Max price, €<input v-model="maxPrice" name="max_price" inputmode="decimal" /></label>
    <button type="submit">Apply</button>
    <p v-if="error" class="error" role="alert">{{ error }}</p>
  </form>
</template>
