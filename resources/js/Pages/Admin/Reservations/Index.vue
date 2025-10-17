<script setup>
import { ref, reactive, computed, watch, onMounted, onBeforeUnmount } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import axios from 'axios'
import Swal from 'sweetalert2'

/* -------------------- CSRF for axios (defensive) -------------------- */
const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
if (csrf) axios.defaults.headers.common['X-CSRF-TOKEN'] = csrf

const props = defineProps({
  reservations:   { type: Object, required: true },   // Inertia paginator
  availablePlots: { type: Array,  default: () => [] }
})

/* -------------------- State -------------------- */
const showModal = ref(false)
const filters = reactive({ status: '', plot_id: '', q: '' })

const form = reactive({
  plot_id: '',
  reserved_by_name: '',
  reserved_by_email: '',
  reserved_by_phone: '',
  application_id: '',
  start_date: '',
  expires_at: '',
  notes: '',
})

/* -------------------- Helpers -------------------- */
const statuses = [
  { value: 'pending',   label: 'Pending',   color: 'bg-gray-200 text-gray-800 border border-gray-300' },
  { value: 'reserved',  label: 'Reserved',  color: 'bg-yellow-100 text-yellow-900 border border-yellow-300' },
  { value: 'confirmed', label: 'Confirmed', color: 'bg-green-100 text-green-900 border border-green-300' },
  { value: 'cancelled', label: 'Cancelled', color: 'bg-red-100 text-red-900 border border-red-300' },
  { value: 'expired',   label: 'Expired',   color: 'bg-slate-100 text-slate-700 border border-slate-300' },
]

function statusClass(s) {
  const f = statuses.find(x => x.value === s)
  return f ? f.color : 'bg-slate-100 text-slate-700 border border-slate-300'
}

function resetForm() {
  form.plot_id = ''
  form.reserved_by_name = ''
  form.reserved_by_email = ''
  form.reserved_by_phone = ''
  form.application_id = ''
  form.start_date = ''
  form.expires_at = ''
  form.notes = ''
}

function openModal() {
  resetForm()
  showModal.value = true
}

/* -------------------- CRUD -------------------- */
async function saveReservation() {
  try {
    if (!form.plot_id) return Swal.fire('Missing', 'Please select a plot.', 'warning')
    if (!form.reserved_by_name.trim()) return Swal.fire('Missing', 'Please enter the reserver’s name.', 'warning')

    await axios.post('/admin/reservations', form)
    Swal.fire('Success', 'Reservation created successfully.', 'success')
    showModal.value = false
    router.reload({ only: ['reservations'] })
  } catch (e) {
    console.error(e)
    const msg =
      e?.response?.data?.message ||
      (e?.response?.data?.errors && Object.values(e.response.data.errors).flat().join('\n')) ||
      'Failed to create reservation.'
    Swal.fire('Error', msg, 'error')
  }
}

/** Optimistic status update with rollback on failure */
async function updateStatus(row, nextStatus) {
  const id = row.id
  const prev = row.status
  if (!id) return

  const url = `/admin/reservations/${encodeURIComponent(id)}/status`
  try {
    await axios.post(url, { _method: 'PATCH', status: nextStatus })
    router.reload({ only: ['reservations'] })
  } catch (e) {
    console.error(e)
    row.status = prev // rollback
    Swal.fire('Error', 'Failed to update reservation.', 'error')
  }
}

async function destroy(id) {
  const rid = Number(id)
  if (!Number.isFinite(rid)) {
    console.error('Invalid reservation id:', id)
    return Swal.fire('Error', 'Invalid reservation id.', 'error')
  }

  const url = `/admin/reservations/${rid}`

  const yes = await Swal.fire({
    title: 'Delete reservation?',
    text: 'This action cannot be undone.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes, delete it',
    cancelButtonText: 'Cancel'
  })
  if (!yes.isConfirmed) return

  try {
    await axios.post(url, { _method: 'DELETE' })
    router.reload({ only: ['reservations'] })
  } catch (e) {
    console.error(e)
    Swal.fire('Error', 'Failed to delete reservation.', 'error')
  }
}

/* -------------------- Navigation (burger) -------------------- */
function goDashboard()    { router.visit(route('admin.dashboard')) }
function goApplications() { router.visit(route('admin.applications.index')) }
function goInterments()   { router.visit(route('admin.interments.index')) }
function goMap()          { router.visit(route('admin.map')) }
function goAddPlot()      { router.visit(route('admin.plots.create')) }
function goPlots()        { router.visit(route('admin.plots.index')) }

const showNav = ref(false)
const navRef = ref(null)
function toggleNav() { showNav.value = !showNav.value }
function closeNav()  { showNav.value = false }
function goTo(href)  { closeNav(); router.visit(href) }
function logout()    { closeNav(); router.post('/logout', {}, { onSuccess: () => router.visit('/') }) }

function onDocClick(e) {
  if (navRef.value && !navRef.value.contains(e.target)) closeNav()
}
function onEsc(e) {
  if (e.key === 'Escape') closeNav()
}
onMounted(() => {
  document.addEventListener('click', onDocClick)
  document.addEventListener('keydown', onEsc)
})
onBeforeUnmount(() => {
  document.removeEventListener('click', onDocClick)
  document.removeEventListener('keydown', onEsc)
})

/* -------------------- Filters + Search -------------------- */
function applyFilters(pageUrl = null) {
  const params = {}
  if (filters.status) params.status = filters.status
  if (filters.plot_id) params.plot_id = filters.plot_id
  if (filters.q) params.q = filters.q

  const url = pageUrl || route('admin.reservations.index')
  router.visit(url, { method: 'get', data: params, preserveState: true, preserveScroll: true })
}

watch(() => filters.status, () => applyFilters())
watch(() => filters.plot_id, () => applyFilters())

/* -------------------- Derived -------------------- */
const totalCount = computed(() => props.reservations?.total ?? 0)
const pageLinks  = computed(() => props.reservations?.links ?? [])
const pageTotals = computed(() => {
  const c = { pending: 0, reserved: 0, confirmed: 0, cancelled: 0, expired: 0 }
  for (const r of (props.reservations?.data || [])) {
    if (c[r.status] !== undefined) c[r.status]++
  }
  return c
})

/* -------------------- Shortcuts -------------------- */
onMounted(() => {
  const handler = (e) => {
    if (e.shiftKey && e.key.toLowerCase() === 'd') goDashboard()
    if (e.shiftKey && e.key.toLowerCase() === 'a') goApplications()
    if (e.shiftKey && e.key.toLowerCase() === 'i') goInterments()
    if (e.shiftKey && e.key.toLowerCase() === 'm') goMap()
  }
  window.addEventListener('keydown', handler)
  onBeforeUnmount(() => window.removeEventListener('keydown', handler))
})
</script>

<template>
  <div class="min-h-[80vh] bg-gradient-to-b from-green-50 to-white p-6 rounded-2xl border border-green-100">
    <!-- Header: breadcrumb + title + burger -->
    <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between mb-5">
      <div>
        <nav class="text-xs text-gray-500 mb-1">
          <button class="underline hover:text-gray-700" @click="goDashboard">Admin</button>
          <span class="mx-1">/</span>
          <span class="text-gray-700">Reservations</span>
        </nav>
        <div class="flex items-center gap-3">
          <h2 class="text-2xl md:text-3xl font-extrabold text-green-800 tracking-tight">Reservations</h2>
          <div class="hidden md:flex items-center gap-2">
            <span class="px-2 py-0.5 rounded-full text-[11px] bg-gray-50 text-gray-700 border border-gray-200">Pending: {{ pageTotals.pending }}</span>
            <span class="px-2 py-0.5 rounded-full text-[11px] bg-amber-50 text-amber-800 border border-amber-200">Reserved: {{ pageTotals.reserved }}</span>
            <span class="px-2 py-0.5 rounded-full text-[11px] bg-green-50 text-green-700 border border-green-200">Confirmed: {{ pageTotals.confirmed }}</span>
            <span class="px-2 py-0.5 rounded-full text-[11px] bg-red-50 text-red-700 border border-red-200">Cancelled: {{ pageTotals.cancelled }}</span>
            <span class="px-2 py-0.5 rounded-full text-[11px] bg-slate-50 text-slate-700 border border-slate-200">Expired: {{ pageTotals.expired }}</span>
          </div>
        </div>
        <p class="text-sm text-gray-600">Manage plot reservations, statuses, and expiries.</p>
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

    <!-- Filters / Summary -->
    <div class="bg-white/90 backdrop-blur border rounded-lg shadow-sm p-4 mb-4">
      <div class="flex flex-wrap items-center gap-2">
        <select v-model="filters.status" class="px-3 py-2 border rounded-lg text-sm bg-white">
          <option value="">All statuses</option>
          <option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option>
        </select>

        <select v-model="filters.plot_id" class="px-3 py-2 border rounded-lg text-sm bg-white min-w-[180px]">
          <option value="">All plots</option>
          <option v-for="p in availablePlots" :key="p.id" :value="p.id">
            {{ p.lot_number }} ({{ p.status }})
          </option>
        </select>

        <div class="relative">
          <input
            v-model="filters.q"
            @keyup.enter="applyFilters()"
            placeholder="Search name / email / phone…"
            class="pl-9 pr-3 py-2 border rounded-lg text-sm w-64 bg-white"
          />
          <span class="absolute left-2 top-2.5 text-gray-400">🔎</span>
        </div>

        <button
          @click="applyFilters()"
          class="px-3 py-2 rounded-lg bg-green-600 text-white text-sm hover:bg-green-700"
        >
          Search
        </button>

        <div class="ml-auto flex items-center gap-2 text-xs">
          <span class="px-2 py-1 rounded-full bg-white border">Total (page): <b>{{ reservations.data?.length || 0 }}</b></span>
          <span class="px-2 py-1 rounded-full bg-white border">Total (all): <b>{{ totalCount }}</b></span>
          <button @click="openModal" class="px-3 py-1.5 rounded-lg bg-green-700 text-white text-xs hover:bg-green-800">
            + Add Reservation
          </button>
        </div>
      </div>
      <p class="text-[11px] text-gray-500 mt-2">
        Shortcuts: <b>Shift+D</b> (Dashboard) • <b>Shift+A</b> (Applications) • <b>Shift+I</b> (Interments) • <b>Shift+M</b> (Map)
      </p>
    </div>

    <!-- Table -->
    <div class="overflow-x-auto bg-white rounded-xl shadow border">
      <table class="min-w-full text-sm">
        <thead class="bg-gray-50 text-gray-600 uppercase text-xs sticky top-0 z-10">
          <tr>
            <th class="px-4 py-3 text-left">Plot</th>
            <th class="px-4 py-3 text-left">Reserved By</th>
            <th class="px-4 py-3 text-left">Status</th>
            <th class="px-4 py-3 text-left">Dates</th>
            <th class="px-4 py-3 text-left">Notes</th>
            <th class="px-4 py-3 text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr
            v-for="(res, i) in reservations.data"
            :key="res.id"
            class="border-t"
            :class="i % 2 ? 'bg-white' : 'bg-slate-50/20'"
          >
            <td class="px-4 py-3 font-medium">
              {{ res.plot?.lot_number ?? '—' }}
              <div class="text-[11px] text-gray-500">Status: {{ res.plot?.status ?? '—' }}</div>
            </td>

            <td class="px-4 py-3">
              <div class="font-semibold">{{ res.reserved_by_name }}</div>
              <div class="text-xs text-gray-500">
                {{ res.reserved_by_phone || res.reserved_by_email || '—' }}
              </div>
            </td>

            <td class="px-4 py-3">
              <span class="px-2 py-1 rounded-full text-xs font-medium" :class="statusClass(res.status)">
                {{ res.status }}
              </span>
            </td>

            <td class="px-4 py-3 text-xs">
              {{ res.start_date || '—' }} → {{ res.expires_at || '—' }}
            </td>

            <td class="px-4 py-3 text-xs max-w-[280px]">
              <span class="line-clamp-2">{{ res.notes || '—' }}</span>
            </td>

            <td class="px-4 py-3 text-right space-x-2">
              <select
                class="border rounded text-xs px-2 py-1 bg-white"
                v-model="res.status"
                @change="updateStatus(res, res.status)"
              >
                <option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option>
              </select>
              <button class="px-2 py-1 text-xs text-red-600 hover:text-red-800" @click="destroy(res.id)">
                Delete
              </button>
            </td>
          </tr>
        </tbody>
      </table>

      <div v-if="reservations.data.length === 0" class="p-12 text-center">
        <div class="text-5xl mb-3">📌</div>
        <p class="text-gray-600">No reservations match your filters.</p>
        <button @click="openModal" class="mt-4 px-4 py-2 bg-green-700 text-white rounded-lg hover:bg-green-800">
          + Add Reservation
        </button>
      </div>
    </div>

    <!-- Pagination -->
    <div v-if="pageLinks.length" class="mt-4 flex flex-wrap gap-2">
      <button
        v-for="(lnk, i) in pageLinks"
        :key="i"
        :disabled="!lnk.url"
        class="px-3 py-1.5 text-sm rounded border"
        :class="[
          lnk.active ? 'bg-green-600 text-white border-green-600'
                     : 'bg-white text-gray-700 hover:bg-gray-50 border-gray-300',
          !lnk.url && 'opacity-50 cursor-not-allowed'
        ]"
        @click="lnk.url && applyFilters(lnk.url)"
        v-html="lnk.label"
      />
    </div>

    <!-- Create Modal -->
    <div v-if="showModal" class="fixed inset-0 bg-black/40 flex items-center justify-center z-50">
      <div class="bg-white rounded-xl w-full max-w-lg p-6 shadow-lg relative">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">New Reservation</h3>

        <div class="space-y-3">
          <div>
            <label class="text-sm text-gray-600">Plot</label>
            <select v-model="form.plot_id" class="w-full border rounded px-3 py-2 bg-white">
              <option disabled value="">Select a Plot</option>
              <option v-for="p in availablePlots" :key="p.id" :value="p.id">
                {{ p.lot_number }} ({{ p.status }})
              </option>
            </select>
            <p class="text-[11px] text-gray-500 mt-1">Tip: “Vacant” plots are ideal for new reservations.</p>
          </div>

          <div>
            <label class="text-sm text-gray-600">Name</label>
            <input v-model="form.reserved_by_name" class="w-full border rounded px-3 py-2" placeholder="e.g. Juan Dela Cruz" />
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="text-sm text-gray-600">Email</label>
              <input v-model="form.reserved_by_email" type="email" class="w-full border rounded px-3 py-2" />
            </div>
            <div>
              <label class="text-sm text-gray-600">Phone</label>
              <input v-model="form.reserved_by_phone" class="w-full border rounded px-3 py-2" placeholder="09xx xxx xxxx" />
            </div>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="text-sm text-gray-600">Start Date</label>
              <input v-model="form.start_date" type="date" class="w-full border rounded px-3 py-2" />
            </div>
            <div>
              <label class="text-sm text-gray-600">Expires At</label>
              <input v-model="form.expires_at" type="date" class="w-full border rounded px-3 py-2" />
            </div>
          </div>

          <div>
            <label class="text-sm text-gray-600">Notes</label>
            <textarea v-model="form.notes" class="w-full border rounded px-3 py-2" placeholder="Optional instructions or context"></textarea>
          </div>
        </div>

        <div class="mt-5 flex justify-end gap-2">
          <button @click="showModal=false" class="px-3 py-2 text-sm rounded bg-gray-100 hover:bg-gray-200">
            Cancel
          </button>
          <button @click="saveReservation" class="px-3 py-2 text-sm rounded bg-green-600 text-white hover:bg-green-700">
            Save
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
textarea, select, button, input { outline: none; }
</style>
