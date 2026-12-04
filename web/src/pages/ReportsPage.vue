<script setup>
import { computed, onMounted, ref } from 'vue'
import api, { errorMessage } from '../lib/api'
import FlashMessage from '../components/FlashMessage.vue'

const report = ref(null)
const venues = ref([])
const loading = ref(true)
const error = ref('')

const now = new Date()

const filters = ref({
  year: now.getFullYear(),
  month: now.getMonth() + 1,
  venue_id: '',
})

const monthNames = [
  'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
]

// Rentang tahun yang masuk akal untuk dipilih: tahun lalu sampai tahun depan.
const years = computed(() => {
  const current = now.getFullYear()
  return [current - 1, current, current + 1]
})

const statusLabels = {
  pending_payment: 'Menunggu pembayaran',
  confirmed: 'Terkonfirmasi',
  completed: 'Selesai',
  cancelled: 'Dibatalkan',
  expired: 'Kedaluwarsa',
}

const rupiah = (value) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 })
    .format(value ?? 0)

/** Lebar batang dibuat relatif terhadap lapangan dengan pendapatan tertinggi. */
const maxRevenue = computed(() => {
  const values = (report.value?.per_court ?? []).map((court) => court.revenue)
  return Math.max(1, ...values)
})

async function loadVenues() {
  try {
    const { data } = await api.get('/owner/venues')
    venues.value = data.data
  } catch {
    // Penyaring tempat opsional.
  }
}

async function load() {
  loading.value = true
  error.value = ''

  const params = {
    year: filters.value.year,
    month: filters.value.month,
  }

  if (filters.value.venue_id) {
    params.venue_id = filters.value.venue_id
  }

  try {
    const { data } = await api.get('/owner/reports/monthly', { params })
    report.value = data.report
  } catch (e) {
    error.value = errorMessage(e, 'Gagal memuat laporan.')
    report.value = null
  } finally {
    loading.value = false
  }
}

onMounted(async () => {
  await loadVenues()
  await load()
})
</script>

<template>
  <div>
    <h1 class="text-xl font-semibold text-slate-900">Laporan bulanan</h1>

    <div class="mt-4 flex flex-wrap items-end gap-3 rounded-xl bg-white p-4 shadow-sm">
      <div>
        <label class="block text-xs font-medium text-slate-600">Bulan</label>
        <select
          v-model.number="filters.month"
          class="mt-1 rounded-lg border border-slate-300 px-3 py-2 text-sm"
          @change="load"
        >
          <option v-for="(name, index) in monthNames" :key="name" :value="index + 1">{{ name }}</option>
        </select>
      </div>

      <div>
        <label class="block text-xs font-medium text-slate-600">Tahun</label>
        <select
          v-model.number="filters.year"
          class="mt-1 rounded-lg border border-slate-300 px-3 py-2 text-sm"
          @change="load"
        >
          <option v-for="year in years" :key="year" :value="year">{{ year }}</option>
        </select>
      </div>

      <div>
        <label class="block text-xs font-medium text-slate-600">Tempat</label>
        <select
          v-model="filters.venue_id"
          class="mt-1 rounded-lg border border-slate-300 px-3 py-2 text-sm"
          @change="load"
        >
          <option value="">Semua tempat</option>
          <option v-for="venue in venues" :key="venue.id" :value="venue.id">{{ venue.name }}</option>
        </select>
      </div>
    </div>

    <FlashMessage class="mt-4" :message="error" type="error" />

    <p v-if="loading" class="mt-4 text-sm text-slate-500">Memuat...</p>

    <template v-else-if="report">
      <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl bg-white p-4 shadow-sm">
          <p class="text-sm text-slate-500">Pendapatan</p>
          <p class="mt-1 text-2xl font-semibold text-emerald-600">{{ rupiah(report.revenue) }}</p>
          <p class="mt-1 text-xs text-slate-500">Dari pemesanan terkonfirmasi dan selesai</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm">
          <p class="text-sm text-slate-500">Pemesanan</p>
          <p class="mt-1 text-2xl font-semibold text-slate-900">{{ report.bookings_count }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm">
          <p class="text-sm text-slate-500">Jam terpakai</p>
          <p class="mt-1 text-2xl font-semibold text-slate-900">{{ report.hours_booked }} jam</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm">
          <p class="text-sm text-slate-500">Tingkat okupansi</p>
          <p class="mt-1 text-2xl font-semibold text-slate-900">{{ report.occupancy_rate }}%</p>
          <p class="mt-1 text-xs text-slate-500">Dari seluruh jam buka yang tersedia</p>
        </div>
      </div>

      <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="rounded-xl bg-white p-4 shadow-sm">
          <h2 class="text-base font-semibold text-slate-900">Pemesanan per status</h2>

          <ul class="mt-3 space-y-2 text-sm">
            <li
              v-for="(count, status) in report.bookings_by_status"
              :key="status"
              class="flex items-center justify-between"
            >
              <span class="text-slate-600">{{ statusLabels[status] ?? status }}</span>
              <span class="font-medium text-slate-900">{{ count }}</span>
            </li>
          </ul>
        </section>

        <section class="rounded-xl bg-white p-4 shadow-sm lg:col-span-2">
          <h2 class="text-base font-semibold text-slate-900">Pendapatan per lapangan</h2>

          <p v-if="report.per_court.length === 0" class="mt-3 text-sm text-slate-500">
            Belum ada lapangan.
          </p>

          <div v-else class="mt-3 space-y-3">
            <div v-for="court in report.per_court" :key="court.court_id">
              <div class="flex items-baseline justify-between text-sm">
                <div>
                  <span class="font-medium text-slate-900">{{ court.court_name }}</span>
                  <span class="ml-2 text-xs text-slate-500">{{ court.venue_name }}</span>
                </div>
                <div class="text-right">
                  <span class="font-medium text-slate-900">{{ rupiah(court.revenue) }}</span>
                  <span class="ml-2 text-xs text-slate-500">
                    {{ court.bookings_count }} pesanan, {{ court.hours_booked }} jam
                  </span>
                </div>
              </div>

              <div class="mt-1 h-2 overflow-hidden rounded-full bg-slate-100">
                <div
                  class="h-full rounded-full bg-emerald-500"
                  :style="{ width: `${Math.round((court.revenue / maxRevenue) * 100)}%` }"
                ></div>
              </div>
            </div>
          </div>
        </section>
      </div>

      <p class="mt-4 text-xs text-slate-500">
        Periode {{ report.period.start_date }} sampai {{ report.period.end_date }}.
      </p>
    </template>
  </div>
</template>