<script setup>
defineProps({
  title: { type: String, required: true },
})

const emit = defineEmits(['close'])
</script>

<template>
  <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 px-4" @click.self="emit('close')">
    <div class="w-full max-w-lg rounded-xl bg-white shadow-lg">
      <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
        <h2 class="text-base font-semibold text-slate-900">{{ title }}</h2>
        <button class="text-slate-400 hover:text-slate-600" @click="emit('close')">&times;</button>
      </div>

      <div class="max-h-[70vh] overflow-y-auto px-5 py-4">
        <slot />
      </div>
    </div>
  </div>
</template>