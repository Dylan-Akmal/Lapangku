<script setup>
import { onMounted, ref } from 'vue'
import api, { errorMessage } from '../lib/api'
import BaseModal from '../components/BaseModal.vue'
import FlashMessage from '../components/FlashMessage.vue'

const venues = ref([])
const loading = ref(true)
const search = ref('')
const flash = ref({ message: '', type: 'success' })

const showForm = ref(false)
const editing = ref(null)
const saving = ref(false)
const formError = ref('')

const emptyForm = () => ({
  name: '',
  description: '',
  address: '',
  city: '',
  phone: '',
  open_time: '08:00',
  close_time: '22:00',
  cancellation_hours: 24,
  payment_bank_name: '',
  payment_account_number: '',
  payment_account_holder: '',
  is_active: true,
})

const form = ref(emptyForm())

async function load() {
  loading.value = true

  try {
    const { data } = await api.get('/owner/venues', {
      params: search.value ? { search: search.value } : {},
    })
    venues.value = data.data
  } catch (e) {
    flash.value = { message: errorMessage(e, 'Gagal memuat daftar tempat.'), type: 'error' }
  } finally {
    loading.value = false
  }
}

function openCreate() {
  editing.value = null
  form.value = emptyForm()
  formError.value = ''
  showForm.value = true
}

function openEdit(venue) {
  editing.value = venue
  form.value = {
    name: venue.name,
    description: venue.description ?? '',
    address: venue.address,
    city: venue.city,
    phone: venue.phone ?? '',
    open_time: venue.open_time,
    close_time: venue.close_time,
    cancellation_hours: venue.cancellation_hours,
    payment_bank_name: venue.payment_bank_name ?? '',
    payment_account_number: venue.payment_account_number ?? '',
    payment_account_holder: venue.payment_account_holder ?? '',
    is_active: venue.is_active,
  }
  formError.value = ''
  showForm.value = true
}

async function save() {
  saving.value = true
  formError.value = ''

  // Kolom opsional yang kosong dikirim sebagai null agar validasi tidak menolaknya.
  const payload = Object.fromEntries(
    Object.entries(form.value).map(([key, value]) => [key, value === '' ? null : value]),
  )

  try {
    if (editing.value) {
      await api.put(`/owner/venues/${editing.value.id}`, payload)
      flash.value = { message: 'Tempat berhasil diperbarui.', type: 'success' }
    } else {
      await api.post('/owner/venues', payload)
      flash.value = { message: 'Tempat berhasil ditambahkan.', type: 'success' }
    }

    showForm.value = false
    await load()
  } catch (e) {
    formError.value = errorMessage(e, 'Gagal menyimpan tempat.')
  } finally {
    saving.value = false
  }
}

async function remove(venue) {
  if (!window.confirm(`Hapus tempat "${venue.name}"? Tindakan ini tidak dapat dibatalkan.`)) {
    return
  }

  try {
    await api.delete(`/owner/venues/${venue.id}`)
    flash.value = { message: 'Tempat berhasil dihapus.', type: 'success' }
    await load()
  } catch (e) {
    flash.value = { message: errorMessage(e, 'Gagal menghapus tempat.'), type: 'error' }
  }
}

onMounted(load)
</script>

<template>
  <div>
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h1 class="text-xl font-semibold text-slate-900">Tempat</h1>

      <div class="flex gap-2">
        <input
          v-model="search"
          type="search"
          placeholder="Cari nama tempat"
          class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none"
          @keyup.enter="load"
        />
        <button class="rounded-lg border border-slate-300 px-3 py-2 text-sm hover:bg-slate-50" @click="load">
          Cari
        </button>
        <button
          class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700"
          @click="openCreate"
        >
          Tambah tempat
        </button>
      </div>
    </div>

    <FlashMessage class="mt-4" :message="flash.message" :type="flash.type" />

    <p v-if="loading" class="mt-4 text-sm text-slate-500">Memuat...</p>
    <p v-else-if="venues.length === 0" class="mt-4 text-sm text-slate-500">
      Belum ada tempat. Tambahkan tempat pertama Anda.
    </p>

    <div v-else class="mt-4 overflow-hidden rounded-xl bg-white shadow-sm">
      <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-slate-600">
          <tr>
            <th class="px-4 py-3 font-medium">Nama</th>
            <th class="px-4 py-3 font-medium">Kota</th>
            <th class="px-4 py-3 font-medium">Jam buka</th>
            <th class="px-4 py-3 font-medium">Lapangan</th>
            <th class="px-4 py-3 font-medium">Status</th>
            <th class="px-4 py-3 font-medium">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <tr v-for="venue in venues" :key="venue.id">
            <td class="px-4 py-3">
              <p class="font-medium text-slate-900">{{ venue.name }}</p>
              <p class="text-xs text-slate-500">{{ venue.address }}</p>
            </td>
            <td class="px-4 py-3">{{ venue.city }}</td>
            <td class="px-4 py-3">{{ venue.open_time }} - {{ venue.close_time }}</td>
            <td class="px-4 py-3">
              <RouterLink :to="`/tempat/${venue.id}/lapangan`" class="text-emerald-600 hover:underline">
                Kelola lapangan
              </RouterLink>
            </td>
            <td class="px-4 py-3">
              <span
                class="rounded-full px-2 py-1 text-xs"
                :class="venue.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'"
              >
                {{ venue.is_active ? 'Aktif' : 'Nonaktif' }}
              </span>
            </td>
            <td class="px-4 py-3">
              <div class="flex gap-2">
                <button class="text-slate-600 hover:text-emerald-600" @click="openEdit(venue)">Ubah</button>
                <button class="text-slate-600 hover:text-red-600" @click="remove(venue)">Hapus</button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <BaseModal
      v-if="showForm"
      :title="editing ? 'Ubah tempat' : 'Tambah tempat'"
      @close="showForm = false"
    >
      <form class="space-y-3" @submit.prevent="save">
        <div>
          <label class="block text-sm font-medium text-slate-700">Nama tempat</label>
          <input
            v-model="form.name"
            required
            class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          />
        </div>

        <div>
          <label class="block text-sm font-medium text-slate-700">Alamat</label>
          <input
            v-model="form.address"
            required
            class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          />
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-sm font-medium text-slate-700">Kota</label>
            <input
              v-model="form.city"
              required
              class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
          </div>
          <div>
            <label class="block text-sm font-medium text-slate-700">Telepon</label>
            <input
              v-model="form.phone"
              class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
          </div>
        </div>

        <div class="grid grid-cols-3 gap-3">
          <div>
            <label class="block text-sm font-medium text-slate-700">Jam buka</label>
            <input
              v-model="form.open_time"
              type="time"
              required
              class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
          </div>
          <div>
            <label class="block text-sm font-medium text-slate-700">Jam tutup</label>
            <input
              v-model="form.close_time"
              type="time"
              required
              class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
          </div>
          <div>
            <label class="block text-sm font-medium text-slate-700">Batas batal (jam)</label>
            <input
              v-model.number="form.cancellation_hours"
              type="number"
              min="0"
              max="168"
              class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
          </div>
        </div>

        <div>
          <label class="block text-sm font-medium text-slate-700">Deskripsi</label>
          <textarea
            v-model="form.description"
            rows="2"
            class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          ></textarea>
        </div>

        <p class="pt-2 text-sm font-medium text-slate-700">Rekening pembayaran</p>

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-sm font-medium text-slate-700">Nama bank</label>
            <input
              v-model="form.payment_bank_name"
              class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
          </div>
          <div>
            <label class="block text-sm font-medium text-slate-700">Nomor rekening</label>
            <input
              v-model="form.payment_account_number"
              class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
          </div>
        </div>

        <div>
          <label class="block text-sm font-medium text-slate-700">Atas nama</label>
          <input
            v-model="form.payment_account_holder"
            class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          />
        </div>

        <label class="flex items-center gap-2 pt-1 text-sm text-slate-700">
          <input v-model="form.is_active" type="checkbox" class="rounded border-slate-300" />
          Tempat aktif dan tampil di katalog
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