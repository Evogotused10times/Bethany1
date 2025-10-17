<script setup>
import { ref, reactive, computed, watch, onMounted, onBeforeUnmount } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import axios from 'axios'
import Swal from 'sweetalert2'

/* -------------------- Props from controller -------------------- */
const props = defineProps({
  sections: { type: Array, required: true }, // [{id, name, plots_count}]
  plots:    { type: Object, required: true }, // paginator with plot.section
})

/* -------------------- CSRF (defensive) -------------------- */
const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
if (csrf) axios.defaults.headers.common['X-CSRF-TOKEN'] = csrf

/* -------------------- Filters / Search -------------------- */
const filters = reactive({
  status: '',
  section_id: '',
  q: '',
})

function applyFilters(pageUrl = null) {
  // Your controller currently doesn’t read filters,
  // but we preserve state for when you add them server-side.
  const params = {}
  if (filters.status) params.status = filters.status
  if (filters.section_id) params.section_id = filters.section_id
  if (filters.q) params.q = filters.q

  const url = pageUrl || route('admin.plots.index')
  router.visit(url, { method: 'get', data: params, preserveState: true, preserveScroll: true })
}
watch(() => filters.status, () => applyFilters())
watch(() => filters.section_id, () => applyFilters())

/* -------------------- Navigation -------------------- */
function goDashboard()    { router.visit(route('admin.dashboard')) }
function goApplications() { router.visit(route('admin.applications.index')) }
function goReservations() { router.visit(route('admin.reservations.index')) }
function goInterments()   { router.visit(route('admin.interments.index')) }
// function goMap()          { router.visit(route('admin.map')) }
function goMapGL()        { router.visit(route('admin.map.gl')) }
function goAddPlot()      { router.visit(route('admin.plots.create')) }

/* -------------------- Burger dropdown -------------------- */
const showNav = ref(false)
const navRef = ref(null)
function toggleNav() { showNav.value = !showNav.value }
function closeNav()  { showNav.value = false }
function goTo(href)  { closeNav(); router.visit(href) }
function logout()    { closeNav(); router.post('/logout', {}, { onSuccess: () => router.visit('/') }) }
function onDocClick(e) { if (navRef.value && !navRef.value.contains(e.target)) closeNav() }
onMounted(() => document.addEventListener('click', onDocClick))
onBeforeUnmount(() => document.removeEventListener('click', onDocClick))

/* -------------------- Shortcuts -------------------- */
onMounted(() => {
  const handler = (e) => {
    const k = e.key?.toLowerCase?.()
    if (e.shiftKey && k === 'd') goDashboard()
    if (e.shiftKey && k === 'a') goApplications()
    if (e.shiftKey && k === 'r') goReservations()
    if (e.shiftKey && k === 'i') goInterments()
    if (e.shiftKey && k === 'm') goMap()
  }
  window.addEventListener('keydown', handler)
  onBeforeUnmount(() => window.removeEventListener('keydown', handler))
})

/* -------------------- Data helpers -------------------- */
const rows  = computed(() => props.plots?.data ?? [])
const links = computed(() => props.plots?.links ?? [])
const totalAll = computed(() => props.plots?.total ?? 0)

const statusDefs = [
  { value: 'vacant',   label: 'Vacant',   pill: 'bg-green-100 text-green-800 border border-green-300' },
  { value: 'reserved', label: 'Reserved', pill: 'bg-amber-100 text-amber-800 border border-amber-300' },
  { value: 'occupied', label: 'Occupied', pill: 'bg-red-100 text-red-800 border border-red-300' },
]
function statusPill(s) {
  return statusDefs.find(x => x.value === s)?.pill || 'bg-slate-100 text-slate-700 border border-slate-300'
}

/* page counters (from current page only) */
const pageTotals = computed(() => {
  const c = { vacant: 0, reserved: 0, occupied: 0 }
  for (const r of rows.value) if (c[r.status] !== undefined) c[r.status]++
  return c
})

/* -------------------- Edit Modal -------------------- */
const showModal = ref(false)
const editing   = ref(null)
const form = reactive({
  section_id: '',
  lot_number: '',
  block_level: '',
  description: '',
  price: '',
  status: 'vacant',
  occupant_name: '',
  occupant_contact: '',
})

function openEdit(row) {
  editing.value = row
  Object.assign(form, {
    section_id: row.section_id ?? '',
    lot_number: row.lot_number ?? '',
    block_level: row.block_level ?? '',
    description: row.description ?? '',
    price: row.price ?? '',
    status: row.status ?? 'vacant',
    occupant_name: row.occupant_name ?? '',
    occupant_contact: row.occupant_contact ?? '',
  })
  showModal.value = true
}
function closeModal() { showModal.value = false; editing.value = null }

/* -------------------- CRUD -------------------- */
async function save() {
  try {
    if (!editing.value?.id) return
    const payload = {
      section_id: Number(form.section_id),
      lot_number: form.lot_number,
      block_level: form.block_level || null,
      description: form.description || null,
      price: form.price ? Number(form.price) : null,
      status: form.status || null,
      occupant_name: form.occupant_name || null,
      occupant_contact: form.occupant_contact || null,
      // geojson is not edited here
    }
    await axios.patch(route('admin.plots.update', editing.value.id), payload)
    Swal.fire('Saved', 'Plot updated.', 'success')
    closeModal()
    router.reload({ only: ['plots'] })
  } catch (e) {
    console.error(e)
    const msg = e?.response?.data?.message
      || (e?.response?.data?.errors && Object.values(e.response.data.errors).flat().join('\n'))
      || 'Failed to save plot.'
    Swal.fire('Error', msg, 'error')
  }
}

async function updateStatusInline(row, next) {
  const prev = row.status
  row.status = next
  try {
    await axios.patch(route('admin.plots.update', row.id), { section_id: row.section_id, lot_number: row.lot_number, status: next })
    router.reload({ only: ['plots'] })
  } catch (e) {
    row.status = prev
    Swal.fire('Error', 'Failed to update status.', 'error')
  }
}

async function destroyPlot(id) {
  const yes = await Swal.fire({
    title: 'Delete plot?',
    text: 'This cannot be undone.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Delete'
  })
  if (!yes.isConfirmed) return
  try {
    await axios.post(route('admin.plots.destroy', id), { _method: 'DELETE' })
    router.reload({ only: ['plots'] })
  } catch (e) {
    console.error(e)
    Swal.fire('Error', 'Failed to delete plot.', 'error')
  }
}

/* -------------------- GeoJSON Import -------------------- */
const fileRef = ref(null)
function pickFile() { fileRef.value?.click() }
async function importGeoJSON(e) {
  const file = e.target.files?.[0]
  if (!file) return
  const fd = new FormData()
  fd.append('geojson', file) // MUST match controller validator key
  try {
    await axios.post(route('admin.plots.import'), fd, { headers: { 'Content-Type': 'multipart/form-data' } })
    Swal.fire('Imported', 'GeoJSON processed successfully.', 'success')
    e.target.value = '' // reset
    router.reload({ only: ['plots', 'sections'] })
  } catch (err) {
    console.error(err)
    const msg = err?.response?.data?.message
      || (err?.response?.data?.errors && Object.values(err.response.data.errors).flat().join('\n'))
      || 'Failed to import.'
    Swal.fire('Error', msg, 'error')
  }
}
</script>

<template>
  <div class="min-h-[80vh] bg-gradient-to-b from-green-50 to-white p-6 rounded-2xl border border-green-100">
    <!-- Header / Toolbar -->
    <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between mb-5">
      <div>
        <nav class="text-xs text-gray-500 mb-1">
          <button class="underline hover:text-gray-700" @click="goDashboard">Admin</button>
          <span class="mx-1">/</span>
          <span class="text-gray-700">Plots</span>
        </nav>
        <div class="flex items-center gap-3">
          <h2 class="text-2xl md:text-3xl font-extrabold text-green-800 tracking-tight">Plots</h2>
          <div class="hidden md:flex items-center gap-2">
            <span class="px-2 py-0.5 rounded-full text-[11px] bg-green-50 text-green-700 border border-green-200">Vacant: {{ pageTotals.vacant }}</span>
            <span class="px-2 py-0.5 rounded-full text-[11px] bg-amber-50 text-amber-800 border border-amber-200">Reserved: {{ pageTotals.reserved }}</span>
            <span class="px-2 py-0.5 rounded-full text-[11px] bg-red-50 text-red-700 border border-red-200">Occupied: {{ pageTotals.occupied }}</span>
          </div>
        </div>
        <p class="text-sm text-gray-600">Browse, update statuses, import GeoJSON, and jump to the map.</p>
      </div>

      <!-- Right: filters + burger + actions -->
      <div class="flex items-center gap-2">
        <!-- search -->
        <div class="hidden md:flex items-center gap-2">
          <input
            v-model="filters.q"
            @keyup.enter="applyFilters()"
            placeholder="Search lot # / description…"
            class="w-64 max-w-full px-3 py-2 rounded-lg text-sm bg-white border"
          />
          <select v-model="filters.status" class="px-3 py-2 rounded-lg text-sm bg-white border">
            <option value="">All statuses</option>
            <option v-for="s in statusDefs" :key="s.value" :value="s.value">{{ s.label }}</option>
          </select>
          <select v-model="filters.section_id" class="px-3 py-2 rounded-lg text-sm bg-white border min-w-[180px]">
            <option value="">All sections</option>
            <option v-for="s in sections" :key="s.id" :value="s.id">
              {{ s.name ?? ('Section #' + s.id) }} ({{ s.plots_count ?? 0 }})
            </option>
          </select>
          <button class="px-3 py-2 rounded-lg bg-green-600 text-white text-sm hover:bg-green-700" @click="applyFilters()">Search</button>
        </div>

        <!-- Burger dropdown -->
        <div class="relative" ref="navRef">
          <button
            type="button"
            @click.stop="toggleNav"
            class="h-10 w-10 rounded-lg bg-white border grid place-items-center"
            aria-label="Open navigation"
            :aria-expanded="showNav ? 'true' : 'false'"
          >
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-800" viewBox="0 0 24 24" fill="none" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6h18M3 12h18M3 18h18"/>
            </svg>
          </button>

          <div
            v-show="showNav"
            class="absolute right-0 mt-2 w-64 bg-white border border-gray-200 rounded-xl shadow-xl overflow-hidden z-50"
            role="menu"
            @click="closeNav"
          >
            <div class="px-3 py-2 text-[11px] uppercase tracking-wide text-gray-500">Navigate</div>
            <button class="w-full text-left px-3 py-2 hover:bg-gray-50" @click="goDashboard">🏠 Dashboard</button>
            <button class="w-full text-left px-3 py-2 hover:bg-gray-50" @click="goApplications">📝 Applications</button>
            <button class="w-full text-left px-3 py-2 hover:bg-gray-50" @click="goReservations">📌 Reservations</button>
            <button class="w-full text-left px-3 py-2 hover:bg-gray-50" @click="goInterments">🕯️ Interments</button>
            <div class="h-px bg-gray-200 my-1"></div>
            <!-- <button class="w-full text-left px-3 py-2 hover:bg-gray-50" @click="goMap">🗺️ Map</button> -->
            <button class="w-full text-left px-3 py-2 hover:bg-gray-50" @click="goMapGL">🗺️ Map (GL)</button>
            <div class="h-px bg-gray-200 my-1"></div>
            <button class="w-full text-left px-3 py-2 hover:bg-gray-50" @click="goAddPlot">➕ Add Plot</button>
            <div class="h-px bg-gray-200 my-1"></div>
            <button class="w-full text-left px-3 py-2 hover:bg-red-50 text-red-600" @click="logout">🚪 Logout</button>
          </div>
        </div>

        <!-- Actions -->
        <button @click="pickFile" class="px-3 py-2 rounded-lg bg-white border text-sm hover:bg-gray-50">Import GeoJSON</button>
        <input ref="fileRef" type="file" accept=".json,.geojson,.txt" class="hidden" @change="importGeoJSON" />
        <button @click="goAddPlot" class="px-3 py-2 rounded-lg bg-green-700 text-white text-sm hover:bg-green-800">+ Add Plot</button>
      </div>
    </div>

    <!-- Summary line (mobile) -->
    <div class="md:hidden mb-3 text-xs text-gray-600">
      Vacant: <b>{{ pageTotals.vacant }}</b> •
      Reserved: <b>{{ pageTotals.reserved }}</b> •
      Occupied: <b>{{ pageTotals.occupied }}</b>
    </div>

    <!-- Table -->
    <div class="overflow-x-auto bg-white rounded-xl shadow border">
      <table class="min-w-full text-sm">
        <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
          <tr>
            <th class="px-4 py-3 text-left">Lot #</th>
            <th class="px-4 py-3 text-left">Section</th>
            <th class="px-4 py-3 text-left">Status</th>
            <th class="px-4 py-3 text-left">Block / Level</th>
            <th class="px-4 py-3 text-left">Price</th>
            <th class="px-4 py-3 text-left">Description</th>
            <th class="px-4 py-3 text-left">Occupant</th>
            <th class="px-4 py-3 text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr
            v-for="(p, i) in rows"
            :key="p.id"
            class="border-t"
            :class="i % 2 ? 'bg-white' : 'bg-slate-50/20'"
          >
            <td class="px-4 py-3 font-medium">
              {{ p.lot_number ?? `#${p.id}` }}
              <div class="text-[11px] text-gray-500">ID: {{ p.id }}</div>
            </td>

            <td class="px-4 py-3">
              {{ p.section?.name ?? ('Section #' + (p.section_id ?? '—')) }}
            </td>

            <td class="px-4 py-3">
              <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 rounded-full text-[11px] font-medium" :class="statusPill(p.status)">
                  {{ p.status || '—' }}
                </span>
                <select
                  class="border rounded text-xs px-2 py-1 bg-white"
                  v-model="p.status"
                  @change="updateStatusInline(p, p.status)"
                >
                  <option v-for="s in statusDefs" :key="s.value" :value="s.value">{{ s.label }}</option>
                </select>
              </div>
            </td>

            <td class="px-4 py-3 text-xs">
              {{ p.block_level || '—' }}
            </td>

            <td class="px-4 py-3">
              <span v-if="p.price != null">₱ {{ Number(p.price).toLocaleString() }}</span>
              <span v-else>—</span>
            </td>

            <td class="px-4 py-3 text-xs max-w-[320px]">
              <span class="line-clamp-2">{{ p.description || '—' }}</span>
            </td>

            <td class="px-4 py-3 text-xs max-w-[260px]">
              <div v-if="p.occupant_name || p.occupant_contact">
                <div class="font-medium">{{ p.occupant_name || '—' }}</div>
                <div class="text-gray-500">{{ p.occupant_contact || '' }}</div>
              </div>
              <span v-else>—</span>
            </td>

            <td class="px-4 py-3 text-right space-x-2">
              <button class="px-2 py-1 text-xs border rounded hover:bg-gray-50" @click="openEdit(p)">Edit</button>
              <button class="px-2 py-1 text-xs text-red-600 hover:text-red-800" @click="destroyPlot(p.id)">Delete</button>
            </td>
          </tr>
        </tbody>
      </table>

      <div v-if="rows.length === 0" class="p-12 text-center text-gray-600">
        No plots found.
      </div>
    </div>

    <!-- Footer chips + totals -->
    <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
      <span class="px-2 py-1 rounded-full bg-white border">Total (page): <b>{{ rows.length }}</b></span>
      <span class="px-2 py-1 rounded-full bg-white border">Total (all): <b>{{ totalAll }}</b></span>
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

    <!-- Edit Modal -->
    <div v-if="showModal" class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-xl w-full max-w-2xl p-6 shadow-lg relative">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">Edit Plot</h3>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div>
            <label class="text-sm text-gray-600">Section</label>
            <select v-model="form.section_id" class="w-full border rounded px-3 py-2 bg-white">
              <option disabled value="">Select a section</option>
              <option v-for="s in sections" :key="s.id" :value="s.id">
                {{ s.name ?? ('Section #' + s.id) }}
              </option>
            </select>
          </div>

          <div>
            <label class="text-sm text-gray-600">Lot #</label>
            <input v-model="form.lot_number" class="w-full border rounded px-3 py-2" placeholder="e.g. A-0123" />
          </div>

          <div>
            <label class="text-sm text-gray-600">Block / Level</label>
            <input v-model="form.block_level" class="w-full border rounded px-3 py-2" placeholder="e.g. Block 2, Level 1" />
          </div>

          <div>
            <label class="text-sm text-gray-600">Price</label>
            <input v-model="form.price" type="number" step="0.01" min="0" class="w-full border rounded px-3 py-2" />
          </div>

          <div class="md:col-span-2">
            <label class="text-sm text-gray-600">Description</label>
            <textarea v-model="form.description" class="w-full border rounded px-3 py-2" rows="3" placeholder="Optional notes"></textarea>
          </div>

          <div>
            <label class="text-sm text-gray-600">Status</label>
            <select v-model="form.status" class="w-full border rounded px-3 py-2 bg-white">
              <option v-for="s in statusDefs" :key="s.value" :value="s.value">{{ s.label }}</option>
            </select>
          </div>

          <div>
            <label class="text-sm text-gray-600">Occupant Name</label>
            <input v-model="form.occupant_name" class="w-full border rounded px-3 py-2" />
          </div>

          <div>
            <label class="text-sm text-gray-600">Occupant Contact</label>
            <input v-model="form.occupant_contact" class="w-full border rounded px-3 py-2" />
          </div>
        </div>

        <div class="mt-5 flex justify-end gap-2">
          <button @click="closeModal" class="px-3 py-2 text-sm rounded bg-gray-100 hover:bg-gray-200">Cancel</button>
          <button @click="save" class="px-3 py-2 text-sm rounded bg-green-600 text-white hover:bg-green-700">Save</button>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
select, input, textarea, button { outline: none; }
</style>
