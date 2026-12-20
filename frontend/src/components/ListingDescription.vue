<script setup>
import { computed } from 'vue'

const props = defineProps({ text: { type: String, default: '' } })

// Agents type descriptions with line breaks; show them as typed.
const html = computed(() => props.text.replace(/\n/g, '<br>'))
</script>

<template>
  <p class="description" v-html="html"></p>
</template>
