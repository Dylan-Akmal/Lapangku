<script setup>
defineProps({
  message: { type: String, default: '' },
  type: { type: String, default: 'success' },
})
</script>

<template>
  <p
    v-if="message"
    class="rounded-lg px-3 py-2 text-sm"
    :class="type === 'error' ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700'"
  >
    {{ message }}
  </p>
</template>