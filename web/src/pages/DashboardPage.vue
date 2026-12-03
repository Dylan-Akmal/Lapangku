<script setup>
import { onMounted, ref } from 'vue'
import api, { errorMessage } from '../lib/api'

const summary = ref(null)
const upcoming = ref([])
const error = ref('')
const loading = ref(true)

const rupiah = (value) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 })
    .format(value ?? 0)

onMounted(async () => {
  try {
    const { data } = await api.get('/owner/summary')
    summary.value = data.summary
    upcoming.value = data.upcoming
  } catch (e) {
    error.value = errorMessage(e, 'Gagal memuat ringkasan.')
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <div>
    <h1 class="text-xl font-semibold text-slate-900">Dashboard</h1>

    <p v-if="loading" class="mt-4 text-sm text-slate-500">Memuat...</p>
    <p v-else-if="error" class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{{ error }}</p>

    <template v-else>
      <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl bg-white p-4 shadow-sm">
          <p class="text-sm text-slate-500">Pemesanan hari ini</p>
          <p class="mt-1 text-2xl font-semibold text-slate-900">{{ summary.bookings_today }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm">
          <p class="text-sm text-slate-500">Menunggu diperiksa</p>
          <p class="mt-1 text-2xl font-semibold text-amber-600">{{ summary.pending_reviews }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm">
          <p class="text-sm text-slate-500">Pendapatan bulan ini</p>
          <p class="mt-1 text-2xl font-semibold text-emerald-600">{{ rupiah(summary.revenue_this_month) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm">
          <p class="text-sm text-slate-500">Tempat dan lapangan</p>
          <p class="mt-1 text-2xl font-semibold text-slate-900">
            {{ summary.venues_count }} / {{ summary.courts_count }}
          </p>
        </div>
      </div>

      <h2 class="mt-8 text-lg font-semibold text-slate-900">Pemesanan terdekat</h2>

      <p v-if="upcoming.length === 0" class="mt-2 text-sm text-slate-500">Belum ada pemesanan mendatang.</p>

      <div v-else class="mt-2 overflow-hidden rounded-xl bg-white shadow-sm">
        <table class="w-full text-left text-sm">
          <thead class="bg-slate-50 text-slate-600">
            <tr>
              <th class="px-4 py-3 font-medium">Kode</th>
              <th class="px-4 py-3 font-medium">Tanggal</th>
              <th class="px-4 py-3 font-medium">Jam</th>
              <th class="px-4 py-3 font-medium">Lapangan</th>
              <th class="px-4 py-3 font-medium">Pelanggan</th>
              <th class="px-4 py-3 font-medium">Total</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="booking in upcoming" :key="booking.id">
              <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ booking.code }}</td>
              <td class="px-4 py-3">{{ booking.booking_date }}</td>
              <td class="px-4 py-3">{{ booking.start_time }} - {{ booking.end_time }}</td>
              <td class="px-4 py-3">{{ booking.court?.name }}</td>
              <td class="px-4 py-3">{{ booking.customer_name }}</td>
              <td class="px-4 py-3">{{ rupiah(booking.total_price) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>
  </div>
</template>