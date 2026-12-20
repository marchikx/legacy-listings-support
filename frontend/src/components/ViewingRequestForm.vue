<script setup>
import { ref } from 'vue'
import { createViewingRequest } from '../api.js'

const props = defineProps({ listingId: { type: Number, required: true } })
const name = ref('')
const phone = ref('')
const preferredDate = ref('')
const sent = ref(false)
const error = ref('')
const submitting = ref(false)
// INC-1: one key per form, so a retry after a network error reaches the API as the same request.
const idempotencyKey = crypto.randomUUID()

async function submit() {
  if (submitting.value) return
  submitting.value = true
  error.value = ''
  try {
    await createViewingRequest(
      {
        listing_id: props.listingId,
        name: name.value,
        phone: phone.value,
        preferred_date: preferredDate.value,
      },
      { 'Idempotency-Key': idempotencyKey },
    )
    sent.value = true
  } catch (e) {
    error.value = 'Could not send the request, please try again.'
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <p v-if="sent" class="ok">Request sent. An agent will call you to confirm.</p>
  <form v-else @submit.prevent="submit" aria-label="Viewing request">
    <label>Name<input v-model="name" name="name" required /></label>
    <label>Phone<input v-model="phone" name="phone" required /></label>
    <label>Date<input v-model="preferredDate" name="preferred_date" type="date" required /></label>
    <button type="submit" :disabled="submitting">Request viewing</button>
    <p v-if="error" class="error">{{ error }}</p>
  </form>
</template>
