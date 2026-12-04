<script setup>
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const router = useRouter()
const auth = useAuthStore()

async function logout() {
  await auth.logout()
  router.push('/masuk')
}
</script>

<template>
  <div class="min-h-screen bg-slate-100">
    <header class="bg-white shadow-sm">
      <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4">
        <div class="flex items-center gap-6">
          <span class="text-lg font-semibold text-emerald-600">Lapangku</span>
          <nav class="flex gap-4 text-sm">
            <RouterLink to="/" class="text-slate-600 hover:text-emerald-600">Dashboard</RouterLink>
            <RouterLink to="/tempat" class="text-slate-600 hover:text-emerald-600">Tempat</RouterLink>
            <RouterLink to="/pemesanan" class="text-slate-600 hover:text-emerald-600">Pemesanan</RouterLink>
            <RouterLink to="/laporan" class="text-slate-600 hover:text-emerald-600">Laporan</RouterLink>
          </nav>
        </div>

        <div class="flex items-center gap-3 text-sm">
          <span class="text-slate-600">{{ auth.user?.name }}</span>
          <button class="rounded-lg border border-slate-300 px-3 py-1.5 hover:bg-slate-50" @click="logout">
            Keluar
          </button>
        </div>
      </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-6">
      <slot />
    </main>
  </div>
</template>