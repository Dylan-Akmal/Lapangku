<script setup>
import { computed, onMounted, ref } from 'vue'
import api, { errorMessage } from '../lib/api'
import BaseModal from '../components/BaseModal.vue'
import FlashMessage from '../components/FlashMessage.vue'

const bookings = ref([])
const venues = ref([])
const loading = ref(true)
const flash = ref({ message: '', type: 'success' })

const filters = ref({
  venue_id: '',
  date: '',
  status: '',
  needs_review: false,
})

const selected = ref(null)
const proofUrl = ref('')
const proofLoading = ref(false)
const acting = ref(false)
const actionError = ref('')
const rejectReason = ref('')
const showReject = ref(false)
const cancelReason = ref('')
const showCancel = ref(false)

const rupiah = (value) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 })
    .format(value ?? 0)

const statusLabels = {
  pending_payment: 'Menunggu pembayaran',
  confirmed: 'Terkonfirmasi',
  completed: 'Selesai',
  cancelled: 'Dibatalkan',
  expired: 'Kedaluwarsa',
}

const statusClasses = {
  pending_payment: 'bg-amber-50 text-amber-700',
  confirmed: 'bg-emerald-50 text-emerald-700',
  completed: 'bg-slate-100 text-slate-600',
  cancelled: 'bg-red-50 text-red-700',
  expired: 'bg-slate-100 text-slate-500',
}

/** Pembayaran yang masih menunggu diperiksa pemilik. */
const pendingPayment = computed(
  () => selected.value?.payments?.find((payment) => payment.status === 'pending') ?? null,
)

const canCancel = computed(
  () => selected.value && ['pending_payment', 'confirmed'].includes(selected.value.status),
)

async function loadVenues() {
  try {
    const { data } = await api.get('/owner/venues')
    venues.value = data.data
  } catch {
    // Penyaring tempat bersifat opsional; daftar pemesanan tetap bisa dimuat.
  }
}

async function load() {
  loading.value = true

  const params = {}
  if (filters.value.venue_id) params.venue_id = filters.value.venue_id
  if (filters.value.date) params.date = filters.value.date
  if (filters.value.status) params.status = filters.value.status
  if (filters.value.needs_review) params.needs_review = 'true'

  try {
    const { data } = await api.get('/owner/bookings', { params })
    bookings.value = data.data
  } catch (e) {
    flash.value = { message: errorMessage(e, 'Gagal memuat pemesanan.'), type: 'error' }
  } finally {
    loading.value = false
  }
}

function resetFilters() {
  filters.value = { venue_id: '', date: '', status: '', needs_review: false }
  load()
}

function releaseProof() {
  if (proofUrl.value) {
    URL.revokeObjectURL(proofUrl.value)
    proofUrl.value = ''
  }
}

async function openDetail(booking) {
  selected.value = booking
  actionError.value = ''
  showReject.value = false
  showCancel.value = false
  rejectReason.value = ''
  cancelReason.value = ''
  releaseProof()

  const payment = booking.payments?.find((item) => item.status === 'pending')

  if (payment?.proof_url) {
    proofLoading.value = true

    try {
      // Bukti dilindungi token, jadi diambil lewat Axios lalu ditampilkan dari memori.
      const { data } = await api.get(`/payments/${payment.id}/proof`, { responseType: 'blob' })
      proofUrl.value = URL.createObjectURL(data)
    } catch {
      proofUrl.value = ''
    } finally {
      proofLoading.value = false
    }
  }
}

function closeDetail() {
  releaseProof()
  selected.value = null
}

async function verify() {
  if (!pendingPayment.value) return

  acting.value = true
  actionError.value = ''

  try {
    await api.post(`/owner/payments/${pendingPayment.value.id}/verify`)
    flash.value = { message: 'Pembayaran diverifikasi dan pemesanan dikonfirmasi.', type: 'success' }
    closeDetail()
    await load()
  } catch (e) {
    actionError.value = errorMessage(e, 'Gagal memverifikasi pembayaran.')
  } finally {
    acting.value = false
  }
}

async function reject() {
  if (!pendingPayment.value) return

  acting.value = true
  actionError.value = ''

  try {
    await api.post(`/owner/payments/${pendingPayment.value.id}/reject`, {
      reason: rejectReason.value,
    })
    flash.value = { message: 'Pembayaran ditolak. Pelanggan dapat mengunggah bukti baru.', type: 'success' }
    closeDetail()
    await load()
  } catch (e) {
    actionError.value = errorMessage(e, 'Gagal menolak pembayaran.')
  } finally {
    acting.value = false
  }
}

async function cancelBooking() {
  acting.value = true
  actionError.value = ''

  try {
    await api.post(`/owner/bookings/${selected.value.id}/cancel`, { reason: cancelReason.value })
    flash.value = { message: 'Pemesanan berhasil dibatalkan.', type: 'success' }
    closeDetail()
    await load()
  } catch (e) {
    actionError.value = errorMessage(e, 'Gagal membatalkan pemesanan.')
  } finally {
    acting.value = false
  }
}

onMounted(async () => {
  await loadVenues()
  await load()
})
</script>

<template>
  <div>
    <h1 class="text-xl font-semibold text-slate-900">Pemesanan</h1>

    <div class="mt-4 flex flex-wrap items-end gap-3 rounded-xl bg-white p-4 shadow-sm">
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

      <div>
        <label class="block text-xs font-medium text-slate-600">Tanggal main</label>
        <input
          v-model="filters.date"
          type="date"
          class="mt-1 rounded-lg border border-slate-300 px-3 py-2 text-sm"
          @change="load"
        />
      </div>

      <div>
        <label class="block text-xs font-medium text-slate-600">Status</label>
        <select
          v-model="filters.status"
          class="mt-1 rounded-lg border border-slate-300 px-3 py-2 text-sm"
          @change="load"
        >
          <option value="">Semua status</option>
          <option value="pending_payment">Menunggu pembayaran</option>
          <option value="confirmed">Terkonfirmasi</option>
          <option value="completed">Selesai</option>
          <option value="cancelled">Dibatalkan</option>
          <option value="expired">Kedaluwarsa</option>
        </select>
      </div>

      <label class="flex items-center gap-2 pb-2 text-sm text-slate-700">
        <input v-model="filters.needs_review" type="checkbox" class="rounded border-slate-300" @change="load" />
        Hanya yang perlu diperiksa
      </label>

      <button class="ml-auto rounded-lg border border-slate-300 px-3 py-2 text-sm hover:bg-slate-50" @click="resetFilters">
        Atur ulang
      </button>
    </div>

    <FlashMessage class="mt-4" :message="flash.message" :type="flash.type" />

    <p v-if="loading" class="mt-4 text-sm text-slate-500">Memuat...</p>
    <p v-else-if="bookings.length === 0" class="mt-4 text-sm text-slate-500">
      Tidak ada pemesanan yang cocok dengan penyaring ini.
    </p>

    <div v-else class="mt-4 overflow-hidden rounded-xl bg-white shadow-sm">
      <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-slate-600">
          <tr>
            <th class="px-4 py-3 font-medium">Kode</th>
            <th class="px-4 py-3 font-medium">Tanggal</th>
            <th class="px-4 py-3 font-medium">Jam</th>
            <th class="px-4 py-3 font-medium">Lapangan</th>
            <th class="px-4 py-3 font-medium">Pelanggan</th>
            <th class="px-4 py-3 font-medium">Total</th>
            <th class="px-4 py-3 font-medium">Status</th>
            <th class="px-4 py-3 font-medium"></th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <tr v-for="booking in bookings" :key="booking.id">
            <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ booking.code }}</td>
            <td class="px-4 py-3">{{ booking.booking_date }}</td>
            <td class="px-4 py-3">{{ booking.start_time }} - {{ booking.end_time }}</td>
            <td class="px-4 py-3">
              <p>{{ booking.court?.name }}</p>
              <p class="text-xs text-slate-500">{{ booking.court?.venue?.name }}</p>
            </td>
            <td class="px-4 py-3">
              <p>{{ booking.customer_name }}</p>
              <p class="text-xs text-slate-500">{{ booking.customer_phone }}</p>
            </td>
            <td class="px-4 py-3">{{ rupiah(booking.total_price) }}</td>
            <td class="px-4 py-3">
              <span class="rounded-full px-2 py-1 text-xs" :class="statusClasses[booking.status]">
                {{ statusLabels[booking.status] }}
              </span>
              <span
                v-if="booking.payments?.some((payment) => payment.status === 'pending')"
                class="ml-1 rounded-full bg-amber-100 px-2 py-1 text-xs text-amber-800"
              >
                Bukti baru
              </span>
            </td>
            <td class="px-4 py-3">
              <button class="text-emerald-600 hover:underline" @click="openDetail(booking)">Detail</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <BaseModal v-if="selected" title="Detail pemesanan" @close="closeDetail">
      <div class="space-y-4 text-sm">
        <div class="grid grid-cols-2 gap-3">
          <div>
            <p class="text-xs text-slate-500">Kode</p>
            <p class="font-mono">{{ selected.code }}</p>
          </div>
          <div>
            <p class="text-xs text-slate-500">Status</p>
            <span class="rounded-full px-2 py-1 text-xs" :class="statusClasses[selected.status]">
              {{ statusLabels[selected.status] }}
            </span>
          </div>
          <div>
            <p class="text-xs text-slate-500">Jadwal</p>
            <p>{{ selected.booking_date }}, {{ selected.start_time }} - {{ selected.end_time }}</p>
          </div>
          <div>
            <p class="text-xs text-slate-500">Lapangan</p>
            <p>{{ selected.court?.name }}</p>
          </div>
          <div>
            <p class="text-xs text-slate-500">Pelanggan</p>
            <p>{{ selected.customer_name }}</p>
            <p class="text-xs text-slate-500">{{ selected.customer_phone }}</p>
          </div>
          <div>
            <p class="text-xs text-slate-500">Total</p>
            <p class="font-semibold">{{ rupiah(selected.total_price) }}</p>
          </div>
        </div>

        <div v-if="selected.notes">
          <p class="text-xs text-slate-500">Catatan pelanggan</p>
          <p>{{ selected.notes }}</p>
        </div>

        <div v-if="selected.cancel_reason" class="rounded-lg bg-red-50 px-3 py-2 text-red-700">
          Alasan pembatalan: {{ selected.cancel_reason }}
        </div>

        <div v-if="pendingPayment" class="rounded-lg border border-slate-200 p-3">
          <p class="font-medium text-slate-900">Bukti transfer menunggu diperiksa</p>
          <p class="text-xs text-slate-500">Nominal tercatat {{ rupiah(pendingPayment.amount) }}</p>

          <p v-if="proofLoading" class="mt-2 text-xs text-slate-500">Memuat bukti...</p>
          <img
            v-else-if="proofUrl"
            :src="proofUrl"
            alt="Bukti transfer"
            class="mt-2 max-h-72 rounded-lg border border-slate-200"
          />
          <p v-else class="mt-2 text-xs text-slate-500">Bukti tidak dapat ditampilkan.</p>

          <div v-if="!showReject" class="mt-3 flex gap-2">
            <button
              :disabled="acting"
              class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700 disabled:opacity-60"
              @click="verify"
            >
              {{ acting ? 'Memproses...' : 'Verifikasi' }}
            </button>
            <button
              class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50"
              @click="showReject = true"
            >
              Tolak
            </button>
          </div>

          <form v-else class="mt-3 space-y-2" @submit.prevent="reject">
            <label class="block text-xs font-medium text-slate-600">Alasan penolakan</label>
            <input
              v-model="rejectReason"
              required
              minlength="5"
              placeholder="Contoh: nominal transfer tidak sesuai"
              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
            <div class="flex gap-2">
              <button
                type="submit"
                :disabled="acting"
                class="rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700 disabled:opacity-60"
              >
                {{ acting ? 'Memproses...' : 'Kirim penolakan' }}
              </button>
              <button
                type="button"
                class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50"
                @click="showReject = false"
              >
                Batal
              </button>
            </div>
          </form>
        </div>

        <div v-if="canCancel" class="border-t border-slate-200 pt-3">
          <button
            v-if="!showCancel"
            class="text-sm text-red-600 hover:underline"
            @click="showCancel = true"
          >
            Batalkan pemesanan ini
          </button>

          <form v-else class="space-y-2" @submit.prevent="cancelBooking">
            <label class="block text-xs font-medium text-slate-600">Alasan pembatalan</label>
            <input
              v-model="cancelReason"
              required
              minlength="5"
              placeholder="Contoh: lapangan rusak mendadak"
              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
            <div class="flex gap-2">
              <button
                type="submit"
                :disabled="acting"
                class="rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700 disabled:opacity-60"
              >
                {{ acting ? 'Memproses...' : 'Batalkan' }}
              </button>
              <button
                type="button"
                class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50"
                @click="showCancel = false"
              >
                Urung
              </button>
            </div>
          </form>
        </div>

        <FlashMessage :message="actionError" type="error" />
      </div>
    </BaseModal>
  </div>
</template>