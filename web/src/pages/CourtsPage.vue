<script setup>
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import api, { errorMessage } from '../lib/api'
import BaseModal from '../components/BaseModal.vue'
import FlashMessage from '../components/FlashMessage.vue'

const route = useRoute()
const venueId = route.params.venueId

const venue = ref(null)
const courts = ref([])
const sportTypes = ref([])
const loading = ref(true)
const flash = ref({ message: '', type: 'success' })

const showForm = ref(false)
const editing = ref(null)
const saving = ref(false)
const formError = ref('')

const emptyForm = () => ({
  sport_type_id: '',
  name: '',
  surface: '',
  description: '',
  base_price_per_hour: 50000,
  is_active: true,
})

const form = ref(emptyForm())

const rupiah = (value) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 })
    .format(value ?? 0)

async function load() {
  loading.value = true

  try {
    const [venueResponse, courtsResponse, sportsResponse] = await Promise.all([
      api.get(`/owner/venues/${venueId}`),
      api.get(`/owner/venues/${venueId}/courts`),
      api.get('/sport-types'),
    ])

    venue.value = venueResponse.data.venue ?? venueResponse.data.data
    courts.value = courtsResponse.data.data
    sportTypes.value = sportsResponse.data.data
  } catch (e) {
    flash.value = { message: errorMessage(e, 'Gagal memuat data lapangan.'), type: 'error' }
  } finally {
    loading.value = false
  }
}

function openCreate() {
  editing.value = null
  form.value = emptyForm()
  form.value.sport_type_id = sportTypes.value[0]?.id ?? ''
  formError.value = ''
  showForm.value = true
}

function openEdit(court) {
  editing.value = court
  form.value = {
    sport_type_id: court.sport_type?.id ?? court.sport_type_id,
    name: court.name,
    surface: court.surface ?? '',
    description: court.description ?? '',
    base_price_per_hour: court.base_price_per_hour,
    is_active: court.is_active,
  }
  formError.value = ''
  showForm.value = true
}

async function save() {
  saving.value = true
  formError.value = ''

  const payload = Object.fromEntries(
    Object.entries(form.value).map(([key, value]) => [key, value === '' ? null : value]),
  )

  try {
    if (editing.value) {
      await api.put(`/owner/courts/${editing.value.id}`, payload)
      flash.value = { message: 'Lapangan berhasil diperbarui.', type: 'success' }
    } else {
      await api.post(`/owner/venues/${venueId}/courts`, payload)
      flash.value = { message: 'Lapangan berhasil ditambahkan.', type: 'success' }
    }

    showForm.value = false
    await load()
  } catch (e) {
    formError.value = errorMessage(e, 'Gagal menyimpan lapangan.')
  } finally {
    saving.value = false
  }
}

async function remove(court) {
  if (!window.confirm(`Hapus lapangan "${court.name}"?`)) {
    return
  }

  try {
    await api.delete(`/owner/courts/${court.id}`)
    flash.value = { message: 'Lapangan berhasil dihapus.', type: 'success' }
    await load()
  } catch (e) {
    flash.value = { message: errorMessage(e, 'Gagal menghapus lapangan.'), type: 'error' }
  }
}

onMounted(load)
</script>

<template>
  <div>
    <RouterLink to="/tempat" class="text-sm text-slate-500 hover:text-emerald-600">
      &larr; Kembali ke daftar tempat
    </RouterLink>

    <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 class="text-xl font-semibold text-slate-900">Lapangan</h1>
        <p v-if="venue" class="text-sm text-slate-500">
          {{ venue.name }} &middot; buka {{ venue.open_time }} - {{ venue.close_time }}
        </p>
      </div>

      <button
        class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700"
        @click="openCreate"
      >
        Tambah lapangan
      </button>
    </div>

    <FlashMessage class="mt-4" :message="flash.message" :type="flash.type" />

    <p v-if="loading" class="mt-4 text-sm text-slate-500">Memuat...</p>
    <p v-else-if="courts.length === 0" class="mt-4 text-sm text-slate-500">
      Belum ada lapangan di tempat ini.
    </p>

    <div v-else class="mt-4 overflow-hidden rounded-xl bg-white shadow-sm">
      <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-slate-600">
          <tr>
            <th class="px-4 py-3 font-medium">Nama</th>
            <th class="px-4 py-3 font-medium">Cabang</th>
            <th class="px-4 py-3 font-medium">Permukaan</th>
            <th class="px-4 py-3 font-medium">Harga dasar</th>
            <th class="px-4 py-3 font-medium">Status</th>
            <th class="px-4 py-3 font-medium">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <tr v-for="court in courts" :key="court.id">
            <td class="px-4 py-3 font-medium text-slate-900">{{ court.name }}</td>
            <td class="px-4 py-3">{{ court.sport_type?.name }}</td>
            <td class="px-4 py-3">{{ court.surface || '-' }}</td>
            <td class="px-4 py-3">{{ rupiah(court.base_price_per_hour) }} / jam</td>
            <td class="px-4 py-3">
              <span
                class="rounded-full px-2 py-1 text-xs"
                :class="court.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'"
              >
                {{ court.is_active ? 'Aktif' : 'Nonaktif' }}
              </span>
            </td>
            <td class="px-4 py-3">
            <div class="flex gap-2">
                <RouterLink
                  :to="`/lapangan/${court.id}/jadwal`"
                  class="text-emerald-600 hover:underline"
                >
                  Harga
                </RouterLink>
                <button class="text-slate-600 hover:text-emerald-600" @click="openEdit(court)">Ubah</button>
                <button class="text-slate-600 hover:text-red-600" @click="remove(court)">Hapus</button>
            </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <BaseModal
      v-if="showForm"
      :title="editing ? 'Ubah lapangan' : 'Tambah lapangan'"
      @close="showForm = false"
    >
      <form class="space-y-3" @submit.prevent="save">
        <div>
          <label class="block text-sm font-medium text-slate-700">Nama lapangan</label>
          <input
            v-model="form.name"
            required
            placeholder="Contoh: Lapangan Badminton 1"
            class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          />
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-sm font-medium text-slate-700">Cabang olahraga</label>
            <select
              v-model="form.sport_type_id"
              required
              class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            >
              <option v-for="sport in sportTypes" :key="sport.id" :value="sport.id">
                {{ sport.name }}
              </option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-slate-700">Permukaan</label>
            <input
              v-model="form.surface"
              placeholder="Vinyl, rumput sintetis, ..."
              class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
          </div>
        </div>

        <div>
          <label class="block text-sm font-medium text-slate-700">Harga dasar per jam (Rupiah)</label>
          <input
            v-model.number="form.base_price_per_hour"
            type="number"
            min="1000"
            max="10000000"
            step="1000"
            required
            class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          />
          <p class="mt-1 text-xs text-slate-500">
            Harga jam sibuk diatur terpisah lewat aturan harga.
          </p>
        </div>

        <div>
          <label class="block text-sm font-medium text-slate-700">Deskripsi</label>
          <textarea
            v-model="form.description"
            rows="2"
            class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          ></textarea>
        </div>

        <label class="flex items-center gap-2 pt-1 text-sm text-slate-700">
          <input v-model="form.is_active" type="checkbox" class="rounded border-slate-300" />
          Lapangan aktif dan bisa dipesan
        </label>

        <FlashMessage :message="formError" type="error" />

        <div class="flex justify-end gap-2 pt-2">
          <button
            type="button"
            class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50"
            @click="showForm = false"
          >
            Batal
          </button>
          <button
            type="submit"
            :disabled="saving"
            class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700 disabled:opacity-60"
          >
            {{ saving ? 'Menyimpan...' : 'Simpan' }}
          </button>
        </div>
      </form>
    </BaseModal>
  </div>
</template>