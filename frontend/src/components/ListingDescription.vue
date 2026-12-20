<script setup>
// INC-4: text interpolation escapes HTML and white-space keeps the line breaks agents type.
// Never render raw HTML here: descriptions come from agents and partner portals.
defineProps({ text: { type: String, default: '' } })
</script>

<template>
  <p class="description">{{ text }}</p>
</template>

<style scoped>
.description { white-space: pre-line; margin: 6px 0 0; color: #3b4656; font-size: 14px; }
</style>
