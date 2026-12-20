<script setup>
import { ref } from 'vue'

const emit = defineEmits(['change'])
const minPrice = ref('')
const maxPrice = ref('')

function apply() {
  emit('change', {
    min_price: minPrice.value ? parseInt(minPrice.value) : null,
    max_price: maxPrice.value ? parseInt(maxPrice.value) : null,
  })
}
</script>

<template>
  <form @submit.prevent="apply" aria-label="Price filter">
    <label>Min price, €<input v-model="minPrice" name="min_price" inputmode="decimal" /></label>
    <label>Max price, €<input v-model="maxPrice" name="max_price" inputmode="decimal" /></label>
    <button type="submit">Apply</button>
  </form>
</template>
