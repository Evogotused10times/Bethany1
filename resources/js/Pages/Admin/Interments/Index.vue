<script setup>
import { ref, reactive, computed, watch, onMounted, onBeforeUnmount } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import axios from 'axios'
import Swal from 'sweetalert2'

/* -------------------- CSRF for axios (defensive) -------------------- */
const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
if (csrf) axios.defaults.headers.common['X-CSRF-TOKEN'] = csrf

const props = defineProps({
  interments:     { type: Object, required: true },       // paginator
  availablePlots: { type: Array, default: () => [] },     // id,lot_number,status
})

/* -------------------- Filters -------------------- */
const filters = reactive({
  status: '',
  plot_id: '',
  from: '',
  to: '',
  q: '',
})

/* -------------------- Modal / Form -------------------- */
const showModal = ref(false)
const editing = ref(null)

const form = reactive({
  plot_id: '',
  application_id: '',
  reservation_id: '',
  start_at: '',
  end_at: '',
  status: 'scheduled',
  service_type: '',
  rites: '',
  officiant_name: '',
  officiant_contact: '',
  notes: '',
})

/* -------------------- Helpers -------------------- */
const statuses = [
  { value: 'scheduled', label: 'Scheduled', color: 'bg-blue-100 text-blue-800 border border-blue-300' },
  { value: 'completed', label: 'Completed', color: 'bg-green-100 text-green-800 border border-green-300' },
  { value: 'cancelled', label: 'Cancelled', color: 'bg-red-100 text-red-800 border border-red-300' },
]
function statusClass(s) {
  return statuses.find(x => x.value === s)?.color || 'bg-slate-100 text-slate-700 border border-slate-300'
}

function resetForm() {
  editing.value = null
  Object.assign(form, {
    plot_id: '',
    application_id: '',
    reservation_id: '',
    start_at: '',
    end_at: '',
    status: 'scheduled',
    service_type: '',
    rites: '',
    officiant_name: '',
    officiant_contact: '',
    notes: '',
  })
}

function openCreate() {
  resetForm()
  // default timing: next round hour + 1h
  const now = new Date()
  now.setMinutes(0,0,0)
  now.setHours(now.getHours() + 1)
  const end = new Date(now); end.setHours(end.getHours() + 1)
  form.start_at = now.toISOString().slice(0,16) // datetime-local
  form.end_at   = end.toISOString().slice(0,16)
  showModal.value = true
}

function openEdit(row) {
  editing.value = row
  Object.assign(form, {
    plot_id: row.plot_id,
    application_id: row.application_id || '',
    reservation_id: row.reservation_id || '',
    start_at: (row.start_at || '').replace(' ', 'T').slice(0,16),
    end_at: (row.end_at || '').replace(' ', 'T').slice(0,16),
    status: row.status,
    service_type: row.service_type || '',
    rites: row.rites || '',
    officiant_name: row.officiant_name || '',
    officiant_contact: row.officiant_contact || '',
    notes: row.notes || '',
  })
  showModal.value = true
}

/* -------------------- CRUD -------------------- */
async function save() {
  try {
    if (!form.plot_id) return Swal.fire('Missing', 'Please select a plot.', 'warning')
    if (!form.start_at || !form.end_at) return Swal.fire('Missing', 'Please set start and end time.', 'warning')
    if (new Date(form.end_at) <= new Date(form.start_at)) {
      return Swal.fire('Invalid', 'End must be after start.', 'warning')
    }

    const payload = {
      plot_id: Number(form.plot_id),
      application_id: form.application_id || null,
      reservation_id: form.reservation_id || null,
      start_at: new Date(form.start_at).toISOString(),
      end_at: new Date(form.end_at).toISOString(),
      status: form.status,
      service_type: form.service_type || null,
      rites: form.rites || null,
      officiant_name: form.officiant_name || null,
      officiant_contact: form.officiant_contact || null,
      notes: form.notes || null,
    }

    if (!editing.value) {
      await axios.post(route('admin.interments.store'), payload)
      Swal.fire('Scheduled', 'Interment booked.', 'success')
    } else {
      await axios.patch(route('admin.interments.update', editing.value.id), payload)
      Swal.fire('Updated', 'Interment updated.', 'success')
    }

    showModal.value = false
    router.reload({ only: ['interments'] })
  } catch (e) {
    console.error(e)
    const msg = e?.response?.data?.message
      || (e?.response?.data?.errors && Object.values(e.response.data.errors).flat().join('\n'))
      || 'Failed to save.'
    Swal.fire('Error', msg, 'error')
  }
}

async function destroyRow(id) {
  const yes = await Swal.fire({
    title: 'Delete interment?',
    text: 'This cannot be undone.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes',
  })
  if (!yes.isConfirmed) return
  try {
    await axios.post(route('admin.interments.destroy', id), { _method: 'DELETE' })
    router.reload({ only: ['interments'] })
  } catch (e) {
    console.error(e)
    Swal.fire('Error', 'Failed to delete.', 'error')
  }
}

async function setStatus(row, next) {
  const prev = row.status
  row.status = next
  try {
    await axios.post(route('admin.interments.status', row.id), { _method: 'PATCH', status: next })
    router.reload({ only: ['interments'] })
  } catch (e) {
    row.status = prev
    Swal.fire('Error', 'Failed to update status.', 'error')
  }
}

/* -------------------- Burger dropdown nav -------------------- */
const showNav = ref(false)
const navRef = ref(null)
function toggleNav() { showNav.value = !showNav.value }
function closeNav()  { showNav.value = false }
function goTo(href)  { closeNav(); router.visit(href) }
function logout()    { closeNav(); router.post('/logout', {}, { onSuccess: () => router.visit('/') }) }

function onDocClick(e) { if (navRef.value && !navRef.value.contains(e.target)) closeNav() }
function onEsc(e) { if (e.key === 'Escape') closeNav() }

onMounted(() => {
  document.addEventListener('click', onDocClick)
  document.addEventListener('keydown', onEsc)
})
onBeforeUnmount(() => {
  document.removeEventListener('click', onDocClick)
  document.removeEventListener('keydown', onEsc)
})

/* -------------------- Filtering -------------------- */
function applyFilters(pageUrl = null) {
  const params = {}
  if (filters.status) params.status = filters.status
  if (filters.plot_id) params.plot_id = filters.plot_id
  if (filters.from) params.from = filters.from
  if (filters.to) params.to = filters.to
  if (filters.q) params.q = filters.q

  const url = pageUrl || route('admin.interments.index')
  router.visit(url, { method: 'get', data: params, preserveScroll: true, preserveState: true })
}
watch(() => filters.status, () => applyFilters())
watch(() => filters.plot_id, () => applyFilters())

/* -------------------- Derived -------------------- */
const rows  = computed(() => props.interments?.data ?? [])
const links = computed(() => props.interments?.links ?? [])
</script>

<template>
  <div class="min-h-[80vh] bg-gradient-to-b from-green-50 to-white p-6 rounded-2xl border border-green-100">
    <!-- Top: breadcrumb + title + burger -->
    <div class="mb-5">
      <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <div>
          <nav class="text-xs text-gray-500 mb-1">
            <button class="hover:underline" @click="goTo(route('admin.dashboard'))">Admin</button>
            <span class="mx-1">/</span>
            <span class="text-gray-700 font-medium">Interments</span>
          </nav>
          <div class="flex items-center gap-3">
            <h2 class="text-2xl md:text-3xl font-extrabold text-green-800 tracking-tight">Interment Bookings</h2>
            <div class="hidden md:flex items-center gap-2 text-[11px]">
              <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200">Scheduled</span>
              <span class="px-2 py-0.5 rounded-full bg-green-50 text-green-700 border border-green-200">Completed</span>
              <span class="px-2 py-0.5 rounded-full bg-red-50 text-red-700 border border-red-200">Cancelled</span>
            </div>
          </div>
          <p class="text-sm text-gray-600">
            Schedule, update, and manage interment services with conflict protection.
          </p>
        </div>

        <!-- Burger dropdown -->
        <div class="relative" ref="navRef">
          <button
            type="button"
            @click.stop="toggleNav"
            class="h-10 w-10 rounded-lg bg-white border border-gray-200 grid place-items-center shadow-sm hover:bg-gray-50"
            aria-label="Open navigation"
            :aria-expanded="showNav ? 'true' : 'false'"
          >
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-800" viewBox="0 0 24 24" fill="none" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6h18M3 12h18M3 18h18"/>
            </svg>
          </button>

          <div
            v-show="showNav"
            class="absolute right-0 mt-2 w-60 bg-white border border-gray-200 rounded-xl shadow-xl overflow-hidden z-50"
            role="menu"
            @click="closeNav"
          >
            <div class="px-3 py-2 text-[11px] uppercase tracking-wide text-gray-500">Navigate</div>
            <button class="w-full text-left px-3 py-2 hover:bg-gray-50" @click="goTo(route('admin.dashboard'))">🏠 Dashboard</button>
            <button class="w-full text-left px-3 py-2 hover:bg-gray-50" @click="goTo(route('admin.applications.index'))">📝 Applications</button>
            <button class="w-full text-left px-3 py-2 hover:bg-gray-50" @click="goTo(route('admin.reservations.index'))">📌 Reservations</button>
            <button class="w-full text-left px-3 py-2 hover:bg-gray-50" @click="goTo(route('admin.interments.index'))">🕯️ Interments</button>
            <button class="w-full text-left px-3 py-2 hover:bg-gray-50" @click="goTo(route('admin.plots.index'))">📦 Plots</button>
            <button class="w-full text-left px-3 py-2 hover:bg-gray-50" @click="goTo(route('admin.plots.create'))">➕ Add Plot</button>
            <!-- <button class="w-full text-left px-3 py-2 hover:bg-gray-50" @click="goTo(route('admin.map'))">🗺️ Map</button> -->
            <button class="w-full text-left px-3 py-2 hover:bg-gray-50" @click="goTo(route('admin.map.gl'))">🗺️ Map (GL)</button>
            <div class="h-px bg-gray-200 my-1"></div>
            <div class="px-3 py-2 text-[11px] uppercase tracking-wide text-gray-500">Session</div>
            <button class="w-full text-left px-3 py-2 hover:bg-red-50 text-red-600" @click="logout">🚪 Logout</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Sticky Filters -->
    <div class="bg-white/90 backdrop-blur border rounded-lg shadow-sm p-4 mb-4 sticky top-0 z-10">
      <div class="flex flex-wrap items-center gap-2">
        <select v-model="filters.status" class="px-3 py-2 border rounded-lg text-sm bg-white">
          <option value="">All statuses</option>
          <option value="scheduled">Scheduled</option>
          <option value="completed">Completed</option>
          <option value="cancelled">Cancelled</option>
        </select>

        <select v-model="filters.plot_id" class="px-3 py-2 border rounded-lg text-sm bg-white min-w-[180px]">
          <option value="">All plots</option>
          <option v-for="p in availablePlots" :key="p.id" :value="p.id">
            {{ p.lot_number }} ({{ p.status }})
          </option>
        </select>

        <input v-model="filters.from" type="date" class="px-3 py-2 border rounded-lg text-sm bg-white" />
        <input v-model="filters.to"   type="date" class="px-3 py-2 border rounded-lg text-sm bg-white" />

        <div class="relative">
          <input
            v-model="filters.q"
            @keyup.enter="applyFilters()"
            placeholder="Search notes / applicant / deceased…"
            class="pl-9 pr-3 py-2 border rounded-lg text-sm w-64 bg-white"
          />
          <span class="absolute left-2 top-2.5 text-gray-400">🔎</span>
        </div>

        <button @click="applyFilters()" class="px-3 py-2 rounded-lg bg-green-600 text-white text-sm hover:bg-green-700">
          Search
        </button>

        <div class="ml-auto">
          <button @click="openCreate" class="px-3 py-2 rounded-lg bg-green-700 text-white text-sm hover:bg-green-800">
            + Schedule Interment
          </button>
        </div>
      </div>

      <p class="mt-2 text-[11px] text-gray-500">
        Tip: filter by date range or plot. “Cancelled” items don’t block future bookings on the same plot.
      </p>
    </div>

    <!-- Table -->
    <div class="overflow-x-auto bg-white rounded-xl shadow border">
      <table class="min-w-full text-sm">
        <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
          <tr>
            <th class="px-4 py-3 text-left">When</th>
            <th class="px-4 py-3 text-left">Plot</th>
            <th class="px-4 py-3 text-left">Service</th>
            <th class="px-4 py-3 text-left">Rites / Officiant</th>
            <th class="px-4 py-3 text-left">Status</th>
            <th class="px-4 py-3 text-left">Notes</th>
            <th class="px-4 py-3 text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="r in rows" :key="r.id" class="border-t hover:bg-gray-50">
            <td class="px-4 py-3">
              <div class="font-medium">{{ (r.start_at || '').replace('T',' ').slice(0,16) }}</div>
              <div class="text-xs text-gray-500">→ {{ (r.end_at || '').replace('T',' ').slice(0,16) }}</div>
            </td>
            <td class="px-4 py-3">
              <div class="font-semibold">{{ r.plot?.lot_number ?? '—' }}</div>
              <div class="text-xs text-gray-500">Plot status: {{ r.plot?.status ?? '—' }}</div>
            </td>
            <td class="px-4 py-3">
              {{ r.service_type || '—' }}
            </td>
            <td class="px-4 py-3 text-xs">
              {{ r.rites || '—' }}
              <div class="text-gray-500">
                {{ r.officiant_name || '' }}
                <span v-if="r.officiant_contact">• {{ r.officiant_contact }}</span>
              </div>
            </td>
            <td class="px-4 py-3">
              <select class="border rounded text-xs px-2 py-1 bg-white" v-model="r.status" @change="setStatus(r, r.status)">
                <option value="scheduled">Scheduled</option>
                <option value="completed">Completed</option>
                <option value="cancelled">Cancelled</option>
              </select>
              <div class="mt-1 inline-block px-2 py-0.5 rounded-full text-[11px] font-medium" :class="statusClass(r.status)">
                {{ r.status }}
              </div>
            </td>
            <td class="px-4 py-3 text-xs max-w-[320px]">
              <span class="line-clamp-2">{{ r.notes || '—' }}</span>
            </td>
            <td class="px-4 py-3 text-right space-x-2">
              <button class="px-2 py-1 text-xs border rounded hover:bg-gray-50" @click="openEdit(r)">Edit</button>
              <button class="px-2 py-1 text-xs text-red-600 hover:text-red-800" @click="destroyRow(r.id)">Delete</button>
            </td>
          </tr>
        </tbody>
      </table>

      <div v-if="rows.length === 0" class="p-12 text-center">
        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs bg-green-50 text-green-700 border border-green-200 mb-3">
          📅 No results
        </div>
        <p class="text-gray-600">No interments match your filters. Try adjusting the date range or status.</p>
        <button class="mt-4 px-3 py-2 rounded-lg bg-green-700 text-white text-sm hover:bg-green-800" @click="openCreate">
          + Schedule Interment
        </button>
      </div>
    </div>

    <!-- Pagination -->
    <div v-if="links.length" class="mt-4 flex flex-wrap gap-2">
      <button
        v-for="(lnk, i) in links"
        :key="i"
        :disabled="!lnk.url"
        class="px-3 py-1.5 text-sm rounded border"
        :class="[
          lnk.active ? 'bg-green-600 text-white border-green-600' : 'bg-white text-gray-700 hover:bg-gray-50 border-gray-300',
          !lnk.url && 'opacity-50 cursor-not-allowed'
        ]"
        @click="lnk.url && applyFilters(lnk.url)"
        v-html="lnk.label"
      />
    </div>

    <!-- Create/Edit Modal -->
    <div v-if="showModal" class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-xl w-full max-w-2xl p-6 shadow-lg relative">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">
          {{ editing ? 'Edit Interment' : 'Schedule Interment' }}
        </h3>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div>
            <label class="text-sm text-gray-600">Plot</label>
            <select v-model="form.plot_id" class="w-full border rounded px-3 py-2 bg-white">
              <option disabled value="">Select a Plot</option>
              <option v-for="p in availablePlots" :key="p.id" :value="p.id">
                {{ p.lot_number }} ({{ p.status }})
              </option>
            </select>
          </div>

          <div>
            <label class="text-sm text-gray-600">Service Type</label>
            <select v-model="form.service_type" class="w-full border rounded px-3 py-2 bg-white">
              <option value="">—</option>
              <option>Lawn Lot</option>
              <option>Garden Lot</option>
              <option>Mausoleum</option>
              <option>Community Vaults</option>
            </select>
          </div>

          <div>
            <label class="text-sm text-gray-600">Start</label>
            <input v-model="form.start_at" type="datetime-local" class="w-full border rounded px-3 py-2" />
          </div>

          <div>
            <label class="text-sm text-gray-600">End</label>
            <input v-model="form.end_at" type="datetime-local" class="w-full border rounded px-3 py-2" />
          </div>

          <div>
            <label class="text-sm text-gray-600">Rites</label>
            <input v-model="form.rites" class="w-full border rounded px-3 py-2" placeholder="Catholic / Protestant / Iglesia / Islam / Other" />
          </div>

          <div>
            <label class="text-sm text-gray-600">Status</label>
            <select v-model="form.status" class="w-full border rounded px-3 py-2 bg-white">
              <option value="scheduled">Scheduled</option>
              <option value="completed">Completed</option>
              <option value="cancelled">Cancelled</option>
            </select>
          </div>

          <div>
            <label class="text-sm text-gray-600">Officiant Name</label>
            <input v-model="form.officiant_name" class="w-full border rounded px-3 py-2" />
          </div>

          <div>
            <label class="text-sm text-gray-600">Officiant Contact</label>
            <input v-model="form.officiant_contact" class="w-full border rounded px-3 py-2" />
          </div>

          <div class="md:col-span-2">
            <label class="text-sm text-gray-600">Notes</label>
            <textarea v-model="form.notes" class="w-full border rounded px-3 py-2" rows="3" placeholder="Setup, procession, special instructions…"></textarea>
          </div>
        </div>

        <div class="mt-5 flex justify-end gap-2">
          <button @click="showModal=false" class="px-3 py-2 text-sm rounded bg-gray-100 hover:bg-gray-200">Cancel</button>
          <button @click="save" class="px-3 py-2 text-sm rounded bg-green-600 text-white hover:bg-green-700">Save</button>
        </div>
      </div>
    </div>
  </div>
</template>
