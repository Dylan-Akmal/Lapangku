<script setup>
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import api, { errorMessage } from '../lib/api'
import BaseModal from '../components/BaseModal.vue'
import FlashMessage from '../components/FlashMessage.vue'

const route = useRoute()
const courtId = route.params.courtId

const court = ref(null)
const rules = ref([])
const closures = ref([])
const loading = ref(true)
const flash = ref({ message: '', type: 'success' })

const showRuleForm = ref(false)
const editingRule = ref(null)
const showClosureForm = ref(false)
const saving = ref(false)
const formError = ref('')

const emptyRule = () => ({
  day_type: 'weekday',
  start_time: '17:00',
  end_time: '22:00',
  price_per_hour: 100000,
})

const emptyClosure = () => ({
  date: '',
  start_time: '08:00',
  end_time: '12:00',
  reason: '',
})

const ruleForm = ref(emptyRule())
const closureForm = ref(emptyClosure())

const rupiah = (value) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 })
    .format(value ?? 0)

const dayLabel = (type) => (type === 'weekend' ? 'Akhir pekan' : 'Hari kerja')

async function load() {
  loading.value = true

  try {
    const [courtResponse, rulesResponse, closuresResponse] = await Promise.all([
      api.get(`/owner/courts/${courtId}`),
      api.get(`/owner/courts/${courtId}/price-rules`),
      api.get(`/owner/courts/${courtId}/closures`),
    ])

    court.value = courtResponse.data.court ?? courtResponse.data.data
    rules.value = rulesResponse.data.data
    closures.value = closuresResponse.data.data
  } catch (e) {
    flash.value = { message: errorMessage(e, 'Gagal memuat data lapangan.'), type: 'error' }
  } finally {
    loading.value = false
  }
}

function openRuleCreate() {
  editingRule.value = null
  ruleForm.value = emptyRule()
  formError.value = ''
  showRuleForm.value = true
}

function openRuleEdit(rule) {
  editingRule.value = rule
  ruleForm.value = {
    day_type: rule.day_type,
    start_time: rule.start_time,
    end_time: rule.end_time,
    price_per_hour: rule.price_per_hour,
  }
  formError.value = ''
  showRuleForm.value = true
}

async function saveRule() {
  saving.value = true
  formError.value = ''

  try {
    if (editingRule.value) {
      await api.put(`/owner/price-rules/${editingRule.value.id}`, ruleForm.value)
      flash.value = { message: 'Aturan harga berhasil diperbarui.', type: 'success' }
    } else {
      await api.post(`/owner/courts/${courtId}/price-rules`, ruleForm.value)
      flash.value = { message: 'Aturan harga berhasil ditambahkan.', type: 'success' }
    }

    showRuleForm.value = false
    await load()
  } catch (e) {
    formError.value = errorMessage(e, 'Gagal menyimpan aturan harga.')
  } finally {
    saving.value = false
  }
}

async function removeRule(rule) {
  if (!window.confirm('Hapus aturan harga ini?')) return

  try {
    await api.delete(`/owner/price-rules/${rule.id}`)
    flash.value = { message: 'Aturan harga berhasil dihapus.', type: 'success' }
    await load()
  } catch (e) {
    flash.value = { message: errorMessage(e, 'Gagal menghapus aturan harga.'), type: 'error' }
  }
}

function openClosureCreate() {
  closureForm.value = emptyClosure()
  formError.value = ''
  showClosureForm.value = true
}

async function saveClosure() {
  saving.value = true
  formError.value = ''

  // Backend menerima waktu penuh, bukan tanggal dan jam terpisah.
  const payload = {
    start_at: `${closureForm.value.date} ${closureForm.value.start_time}`,
    end_at: `${closureForm.value.date} ${closureForm.value.end_time}`,
    reason: closureForm.value.reason || null,
  }

  try {
    await api.post(`/owner/courts/${courtId}/closures`, payload)
    flash.value = { message: 'Jadwal penutupan berhasil ditambahkan.', type: 'success' }
    showClosureForm.value = false
    await load()
  } catch (e) {
    formError.value = errorMessage(e, 'Gagal menyimpan penutupan.')
  } finally {
    saving.value = false
  }
}

async function removeClosure(closure) {
  if (!window.confirm('Hapus jadwal penutupan ini?')) return

  try {
    await api.delete(`/owner/closures/${closure.id}`)
    flash.value = { message: 'Jadwal penutupan berhasil dihapus.', type: 'success' }
    await load()
  } catch (e) {
    flash.value = { message: errorMessage(e, 'Gagal menghapus penutupan.'), type: 'error' }
  }
}

onMounted(load)
</script>

<template>
  <div>
    <RouterLink
      v-if="court"
      :to="`/tempat/${court.venue?.id ?? court.venue_id}/lapangan`"
      class="text-sm text-slate-500 hover:text-emerald-600"
    >
      &larr; Kembali ke daftar lapangan
    </RouterLink>

    <h1 class="mt-2 text-xl font-semibold text-slate-900">Harga dan penutupan</h1>
    <p v-if="court" class="text-sm text-slate-500">
      {{ court.name }} &middot; harga dasar {{ rupiah(court.base_price_per_hour) }} / jam
    </p>

    <FlashMessage class="mt-4" :message="flash.message" :type="flash.type" />

    <p v-if="loading" class="mt-4 text-sm text-slate-500">Memuat...</p>

    <template v-else>
      <section class="mt-6">
        <div class="flex items-center justify-between">
          <div>
            <h2 class="text-lg font-semibold text-slate-900">Aturan harga</h2>
            <p class="text-xs text-slate-500">
              Jam mulai ikut terhitung, jam selesai tidak. Jam di luar aturan memakai harga dasar.
            </p>
          </div>
          <button
            class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700"
            @click="openRuleCreate"
          >
            Tambah aturan
          </button>
        </div>

        <p v-if="rules.length === 0" class="mt-3 text-sm text-slate-500">
          Belum ada aturan harga. Semua jam memakai harga dasar.
        </p>

        <div v-else class="mt-3 overflow-hidden rounded-xl bg-white shadow-sm">
          <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-slate-600">
              <tr>
                <th class="px-4 py-3 font-medium">Jenis hari</th>
                <th class="px-4 py-3 font-medium">Jam</th>
                <th class="px-4 py-3 font-medium">Harga</th>
                <th class="px-4 py-3 font-medium">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="rule in rules" :key="rule.id">
                <td class="px-4 py-3">{{ dayLabel(rule.day_type) }}</td>
                <td class="px-4 py-3">{{ rule.start_time }} - {{ rule.end_time }}</td>
                <td class="px-4 py-3 font-medium text-slate-900">{{ rupiah(rule.price_per_hour) }} / jam</td>
                <td class="px-4 py-3">
                  <div class="flex gap-2">
                    <button class="text-slate-600 hover:text-emerald-600" @click="openRuleEdit(rule)">Ubah</button>
                    <button class="text-slate-600 hover:text-red-600" @click="removeRule(rule)">Hapus</button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <section class="mt-8">
        <div class="flex items-center justify-between">
          <div>
            <h2 class="text-lg font-semibold text-slate-900">Penutupan lapangan</h2>
            <p class="text-xs text-slate-500">
              Jam yang ditutup tidak bisa dipesan pelanggan.
            </p>
          </div>
          <button
            class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50"
            @click="openClosureCreate"
          >
            Tambah penutupan
          </button>
        </div>

        <p v-if="closures.length === 0" class="mt-3 text-sm text-slate-500">
          Tidak ada jadwal penutupan mendatang.
        </p>

        <div v-else class="mt-3 overflow-hidden rounded-xl bg-white shadow-sm">
          <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-slate-600">
              <tr>
                <th class="px-4 py-3 font-medium">Mulai</th>
                <th class="px-4 py-3 font-medium">Selesai</th>
                <th class="px-4 py-3 font-medium">Alasan</th>
                <th class="px-4 py-3 font-medium">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="closure in closures" :key="closure.id">
                <td class="px-4 py-3">{{ closure.start_at }}</td>
                <td class="px-4 py-3">{{ closure.end_at }}</td>
                <td class="px-4 py-3">{{ closure.reason || '-' }}</td>
                <td class="px-4 py-3">
                  <button class="text-slate-600 hover:text-red-600" @click="removeClosure(closure)">Hapus</button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </template>

    <BaseModal
      v-if="showRuleForm"
      :title="editingRule ? 'Ubah aturan harga' : 'Tambah aturan harga'"
      @close="showRuleForm = false"
    >
      <form class="space-y-3" @submit.prevent="saveRule">
        <div>
          <label class="block text-sm font-medium text-slate-700">Jenis hari</label>
          <select
            v-model="ruleForm.day_type"
            class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          >
            <option value="weekday">Hari kerja (Senin sampai Jumat)</option>
            <option value="weekend">Akhir pekan (Sabtu dan Minggu)</option>
          </select>
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-sm font-medium text-slate-700">Jam mulai</label>
            <input
              v-model="ruleForm.start_time"
              type="time"
              step="3600"
              required
              class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
          </div>
          <div>
            <label class="block text-sm font-medium text-slate-700">Jam selesai</label>
            <input
              v-model="ruleForm.end_time"
              type="time"
              step="3600"
              required
              class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
          </div>
        </div>

        <div>
          <label class="block text-sm font-medium text-slate-700">Harga per jam (Rupiah)</label>
          <input
            v-model.number="ruleForm.price_per_hour"
            type="number"
            min="1000"
            step="1000"
            required
            class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          />
        </div>

        <FlashMessage :message="formError" type="error" />

        <div class="flex justify-end gap-2 pt-2">
          <button
            type="button"
            class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50"
            @click="showRuleForm = false"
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

    <BaseModal v-if="showClosureForm" title="Tambah penutupan" @close="showClosureForm = false">
      <form class="space-y-3" @submit.prevent="saveClosure">
        <div>
          <label class="block text-sm font-medium text-slate-700">Tanggal</label>
          <input
            v-model="closureForm.date"
            type="date"
            required
            class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          />
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-sm font-medium text-slate-700">Jam mulai</label>
            <input
              v-model="closureForm.start_time"
              type="time"
              step="3600"
              required
              class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
          </div>
          <div>
            <label class="block text-sm font-medium text-slate-700">Jam selesai</label>
            <input
              v-model="closureForm.end_time"
              type="time"
              step="3600"
              required
              class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
          </div>
        </div>

        <div>
          <label class="block text-sm font-medium text-slate-700">Alasan</label>
          <input
            v-model="closureForm.reason"
            placeholder="Perawatan lantai, turnamen, ..."
            class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          />
        </div>

        <FlashMessage :message="formError" type="error" />

        <div class="flex justify-end gap-2 pt-2">
          <button
            type="button"
            class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50"
            @click="showClosureForm = false"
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