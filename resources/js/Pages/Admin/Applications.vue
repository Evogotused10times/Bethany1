<script setup>
import { computed, ref, onMounted, onBeforeUnmount } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import Swal from 'sweetalert2'
import ApplicationViewModal from '@/Components/Admin/ApplicationViewModal.vue'

/* -------- Modal state -------- */
const viewing = ref({ open:false, application:null, endpoints:null })

/** Open floating viewer (fetches JSON from inspect route) */
async function viewApplication(id) {
  try {
    const res = await fetch(route('admin.applications.inspect', id), {
      headers: { 'X-Requested-With':'XMLHttpRequest' }
    })
    if (!res.ok) throw new Error('Failed to load application')
    const data = await res.json()
    viewing.value = { open:true, application:data.application, endpoints:data.endpoints }
  } catch (e) {
    console.error(e)
    Swal.fire('Error', e.message || 'Failed to load application.', 'error')
  }
}
function closeViewer() { viewing.value.open = false }

/* -------- Props -------- */
const props = defineProps({
  applications: { type: Object, required: true },
  availablePlots: { type: Array, default: () => [] }
})

/* -------- Local state / filters -------- */
const q = ref('')
const statusFilter = ref('')
const busyId = ref(null)

/* -------- Burger dropdown -------- */
const showNav = ref(false)
const navRef = ref(null)
function toggleNav() { showNav.value = !showNav.value }
function closeNav() { showNav.value = false }
function onDocClick(e) {
  if (!navRef.value) return
  if (!navRef.value.contains(e.target)) closeNav()
}
onMounted(() => document.addEventListener('click', onDocClick))
onBeforeUnmount(() => document.removeEventListener('click', onDocClick))

/* -------- Data / filters -------- */
const rows = computed(() => props.applications?.data ?? [])
const filtered = computed(() => {
  const query = q.value.trim().toLowerCase()
  const s = statusFilter.value
  return rows.value.filter(r => {
    const matchStatus = !s || r.status === s
    if (!query) return matchStatus
    const hay = `${r.applicant_name ?? ''} ${r.applicant_email ?? ''} ${r.service_type ?? ''} ${r.deceased_name ?? ''}`.toLowerCase()
    return matchStatus && hay.includes(query)
  })
})
const counts = computed(() => {
  const c = { total: rows.value.length, pending: 0, approved: 0, denied: 0 }
  rows.value.forEach(r => { if (c[r.status] !== undefined) c[r.status]++ })
  return c
})

/* -------- Nav helpers -------- */
function go(href) { closeNav(); router.visit(href) }
function refresh() { closeNav(); router.reload({ only: ['applications', 'availablePlots'] }) }
function logout() { closeNav(); router.post('/logout', {}, { onSuccess: () => router.visit('/') }) }
function goDashboard()    { go(route('admin.dashboard')) }
function goApplications() { go(route('admin.applications.index')) }
function goReservations() { go(route('admin.reservations.index')) }
function goInterments()   { go(route('admin.interments.index')) }
function goPlots()        { go(route('admin.plots.index')) }
function goAddPlot()      { go(route('admin.plots.create')) }
function goMapGL()        { go(route('admin.map.gl')) }

/* -------- Lock logic -------- */
function isLocked(app) { return app?.status !== 'pending' }

/* -------- Reservation helper fields (per row) -------- */
function initReservationFields(app) {
  if (app._inited) return
  app.makeReservation = false
  const today = new Date()
  const toISO = d => d.toISOString().slice(0,10)
  app.res_start_date = toISO(today)
  const exp = new Date(today); exp.setDate(exp.getDate() + 7)
  app.res_expires_at = toISO(exp)
  app.res_notes = ''
  app._inited = true
}

function ensureCanUpdate(app) {
  if (isLocked(app)) {
    Swal.fire('Locked', 'This application has already been decided and can no longer be changed.', 'info')
    return false
  }
  initReservationFields(app)
  if (!app.newStatus) {
    Swal.fire('Select an action', 'Choose Approve or Deny first.', 'info'); return false
  }
  if (app.newStatus === 'approved' && !app.assigned_plot_id) {
    Swal.fire('Assign a plot', 'Please pick an available plot before approving.', 'warning'); return false
  }
  if (app.newStatus === 'approved' && app.makeReservation) {
    if (!app.res_start_date || !app.res_expires_at) {
      Swal.fire('Dates required', 'Provide reservation start and expiry dates.', 'warning'); return false
    }
    if (new Date(app.res_expires_at) < new Date(app.res_start_date)) {
      Swal.fire('Invalid dates', 'Expiry must be after start.', 'warning'); return false
    }
  }
  return true
}

async function updateStatus(app) {
  if (!ensureCanUpdate(app)) return
  busyId.value = app.id

  const approvePayload = {
    assigned_plot_id: app.assigned_plot_id ?? null,
    admin_notes: app.admin_notes ?? null
  }

  try {
    if (app.newStatus === 'approved' && app.makeReservation) {
      const resPayload = {
        plot_id: app.assigned_plot_id,
        application_id: app.id,
        status: 'reserved',
        start_date: app.res_start_date,
        expires_at: app.res_expires_at,
        notes: app.res_notes || null,
      }
      await router.post(route('admin.reservations.store'), resPayload, {
        preserveScroll: true,
        onError: () => { throw new Error('Reservation failed') },
      })
    }

    const endpoint = app.newStatus === 'approved'
      ? route('admin.applications.approve', app.id)
      : route('admin.applications.deny', app.id)

    await router.post(endpoint, approvePayload, {
      preserveScroll: true,
      onError: () => { throw new Error('Status update failed') },
    })

    Swal.fire({ icon: 'success', title: 'Updated', text: `Application #${app.id} marked as ${app.newStatus}.`, timer: 1400, showConfirmButton: false })
  } catch (e) {
    console.error(e)
    Swal.fire('Error', e.message || 'Failed to update.', 'error')
  } finally {
    busyId.value = null
  }
}

function deleteApplication(id, app) {
  if (isLocked(app)) return Swal.fire('Locked', 'Approved/Denied applications cannot be deleted.', 'info')
  Swal.fire({
    title: 'Delete application?', text: 'This cannot be undone.', icon: 'warning',
    showCancelButton: true, confirmButtonText: 'Delete', cancelButtonText: 'Cancel'
  }).then(res => {
    if (!res.isConfirmed) return
    router.delete(route('admin.applications.destroy', id), {
      onSuccess: () => Swal.fire('Deleted', 'The application was removed.', 'success'),
      onError: () => Swal.fire('Error', 'Could not delete application.', 'error')
    })
  })
}

/* -------- CSV export -------- */
function exportCsv() {
  closeNav()
  const cols = ['ID','Applicant','Email','Phone','Deceased','Service Type','Status','Assigned Plot','Created At']
  const lines = [cols.join(',')]
  filtered.value.forEach(r => {
    const vals = [
      r.id, r.applicant_name ?? '', r.applicant_email ?? '', r.applicant_phone ?? '',
      r.deceased_name ?? '', r.service_type ?? '', r.status ?? '', r.assigned_plot_id ?? '', r.created_at ?? ''
    ]
    lines.push(vals.map(v => `"${String(v).replace(/"/g,'""')}"`).join(','))
  })
  const blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' })
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = `applications_export_${new Date().toISOString().slice(0,10)}.csv`
  a.click()
  URL.revokeObjectURL(url)
}
</script>

<template>
  <div class="p-6 bg-gradient-to-b from-green-50 to-white min-h-screen">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3 mb-6">
      <div>
        <h2 class="text-2xl font-extrabold text-green-700 tracking-tight">Applications</h2>
        <p class="text-sm text-gray-600">Review submissions, approve with plot assignment, or deny with notes.</p>
      </div>

      <!-- Burger -->
      <div class="relative" ref="navRef">
        <button
          type="button"
          @click.stop="toggleNav"
          class="inline-flex items-center justify-center w-10 h-10 rounded-lg border bg-white hover:bg-gray-50"
          aria-label="Open navigation"
          :aria-expanded="showNav ? 'true' : 'false'"
        >
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6h18M3 12h18M3 18h18"/>
          </svg>
        </button>

        <div
          v-show="showNav"
          class="absolute right-0 mt-2 w-64 rounded-lg border border-gray-200 bg-white shadow-lg overflow-hidden z-20"
          role="menu"
          @click="closeNav"
        >
          <div class="py-1">
            <div class="px-3 py-2 text-[11px] uppercase tracking-wide text-gray-500">Navigate</div>
            <button class="menu-item" @click="goDashboard">🏠 Dashboard</button>
            <button class="menu-item" @click="goApplications">📝 Applications</button>
            <button class="menu-item" @click="goReservations">📌 Reservations</button>
            <button class="menu-item" @click="goInterments">🕊 Interments</button>
            <button class="menu-item" @click="goPlots">📦 Plots</button>
            <button class="menu-item" @click="goAddPlot">➕ Add Plot</button>
            <button class="menu-item" @click="goMapGL">🗺️ Map (GL)</button>

            <div class="my-1 border-t"></div>
            <div class="px-3 py-2 text-[11px] uppercase tracking-wide text-gray-500">Actions</div>
            <button class="menu-item" @click="refresh">🔄 Refresh</button>
            <button class="menu-item" @click="exportCsv">⬇️ Export CSV</button>

            <div class="my-1 border-t"></div>
            <button class="menu-item text-red-600 hover:bg-red-50" @click="logout">🚪 Logout</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Filters / Stats -->
    <div class="bg-white border rounded-lg shadow-sm p-4 mb-4">
      <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
        <div class="flex items-center gap-2">
          <input v-model="q" type="text" placeholder="Search applicant, email, service, deceased…" class="w-72 px-3 py-2 border rounded-lg text-sm" />
          <select v-model="statusFilter" class="px-3 py-2 border rounded-lg text-sm">
            <option value="">All statuses</option>
            <option value="pending">Pending</option>
            <option value="approved">Approved</option>
            <option value="denied">Denied</option>
          </select>
        </div>

        <div class="flex gap-3 text-sm">
          <div class="px-3 py-1 rounded-full bg-gray-100 text-gray-700">Total: <span class="font-medium">{{ counts.total }}</span></div>
          <div class="px-3 py-1 rounded-full bg-yellow-100 text-yellow-800">Pending: <span class="font-medium">{{ counts.pending }}</span></div>
          <div class="px-3 py-1 rounded-full bg-green-100 text-green-800">Approved: <span class="font-medium">{{ counts.approved }}</span></div>
          <div class="px-3 py-1 rounded-full bg-red-100 text-red-800">Denied: <span class="font-medium">{{ counts.denied }}</span></div>
        </div>
      </div>
    </div>

    <!-- Table -->
    <div class="bg-white shadow-md rounded-lg overflow-hidden">
      <table class="w-full text-sm text-left border-collapse">
        <thead class="bg-green-100 text-green-800 uppercase text-xs font-semibold">
          <tr>
            <th class="px-4 py-3">Applicant</th>
            <th class="px-4 py-3">Email</th>
            <th class="px-4 py-3">Service</th>
            <th class="px-4 py-3">Status</th>
            <th class="px-4 py-3">Notes</th>
            <th class="px-4 py-3 w-[300px]">Actions</th>
          </tr>
        </thead>

        <tbody>
          <tr v-for="app in filtered" :key="app.id" class="border-t hover:bg-gray-50 transition">
            <td class="px-4 py-3 font-medium text-gray-800">
              <div class="flex items-center gap-2">
                <div class="flex flex-col">
                  <span>{{ app.applicant_name }}</span>
                  <span class="text-xs text-gray-500">#{{ app.id }} • {{ app.created_at?.slice(0,10) }}</span>
                </div>
                <span v-if="isLocked(app)" class="ml-2 inline-flex items-center text-xs px-2 py-0.5 rounded-full border border-gray-300 text-gray-600">
                  🔒 Locked
                </span>
              </div>
            </td>

            <td class="px-4 py-3 text-gray-600">{{ app.applicant_email }}</td>
            <td class="px-4 py-3">{{ app.service_type }}</td>

            <td class="px-4 py-3">
              <span :class="{
                'px-2 py-1 text-xs rounded-full font-medium': true,
                'bg-yellow-100 text-yellow-800': app.status === 'pending',
                'bg-green-100 text-green-800': app.status === 'approved',
                'bg-red-100 text-red-800': app.status === 'denied'
              }">
                {{ app.status }}
              </span>
              <div v-if="app.assigned_plot_id" class="text-xs text-gray-500 mt-1">Plot: {{ app.assigned_plot_id }}</div>
            </td>

            <td class="px-4 py-3">
              <textarea
                v-model="app.admin_notes"
                :disabled="isLocked(app)"
                class="w-full px-2 py-1 border rounded text-sm"
                :class="isLocked(app) ? 'bg-gray-100 text-gray-500 cursor-not-allowed' : ''"
                rows="2"
                placeholder="Optional admin notes…"
              />
            </td>

            <td class="px-4 py-3">
              <div class="flex flex-col gap-2">
                <select
                  v-model="app.newStatus"
                  :disabled="isLocked(app)"
                  class="border rounded px-2 py-1 text-sm"
                  :class="isLocked(app) ? 'bg-gray-100 text-gray-500 cursor-not-allowed' : ''"
                >
                  <option disabled value="" placeholder="Choose...">Select action</option>
                  <option value="approved">Approve</option>
                  <option value="denied">Deny</option>
                </select>

                <div v-if="app.newStatus === 'approved' && !isLocked(app)">
                  <label class="text-xs text-gray-600">Assign Plot</label>
                  <select v-model="app.assigned_plot_id" class="border rounded px-2 py-1 text-sm w-full">
                    <option disabled value="">Select a plot</option>
                    <option v-for="p in availablePlots" :key="p.id" :value="p.id">
                      {{ p.lot_number ?? `Plot #${p.id}` }}
                    </option>
                  </select>

                  <div v-if="!availablePlots.length" class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded px-2 py-1 mt-1">
                    No available plots yet.
                    <button class="underline ml-1" @click="goMapGL">Add/mark plots</button>
                  </div>

                  <!-- Reservation opt-in -->
                  <div class="mt-3 p-3 border rounded-lg bg-gray-50">
                    <label class="flex items-center gap-2 text-sm">
                      <input type="checkbox" v-model="app.makeReservation" @change="initReservationFields(app)" />
                      Create a reservation for this applicant
                    </label>

                    <div v-if="app.makeReservation" class="mt-2 grid grid-cols-1 sm:grid-cols-3 gap-2">
                      <div>
                        <label class="block text-xs text-gray-600 mb-1">Start date</label>
                        <input type="date" v-model="app.res_start_date" class="w-full border rounded px-2 py-1 text-sm" />
                      </div>
                      <div>
                        <label class="block text-xs text-gray-600 mb-1">Expires at</label>
                        <input type="date" v-model="app.res_expires_at" class="w-full border rounded px-2 py-1 text-sm" />
                      </div>
                      <div class="sm:col-span-3">
                        <label class="block text-xs text-gray-600 mb-1">Reservation notes</label>
                        <input type="text" v-model="app.res_notes" class="w-full border rounded px-2 py-1 text-sm" placeholder="Optional notes..." />
                      </div>
                    </div>
                  </div>
                </div>

                <div class="flex flex-wrap gap-2 mt-1">
                  <button
                    :disabled="isLocked(app) || busyId === app.id"
                    @click.prevent="updateStatus(app)"
                    class="bg-green-600 text-white px-3 py-1 rounded-lg hover:bg-green-700 transition text-sm disabled:opacity-50"
                  >
                    {{ busyId === app.id ? 'Saving…' : 'Update' }}
                  </button>

                  <button
                    @click="viewApplication(app.id)"
                    class="bg-white border px-3 py-1 rounded-lg hover:bg-gray-50 text-sm"
                  >
                    View
                  </button>

                  <button
                    :disabled="isLocked(app)"
                    @click="deleteApplication(app.id, app)"
                    class="bg-red-500 text-white px-3 py-1 rounded-lg hover:bg-red-600 transition text-sm disabled:opacity-50"
                  >
                    Delete
                  </button>
                </div>
              </div>
            </td>
          </tr>

          <tr v-if="!filtered.length">
            <td colspan="6" class="px-4 py-8 text-center text-gray-500">No applications match your filters.</td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <nav v-if="applications?.links?.length" class="mt-4 flex flex-wrap gap-2">
      <button
        v-for="l in applications.links"
        :key="l.label"
        :disabled="!l.url"
        @click="router.visit(l.url, { preserveScroll: true })"
        class="px-3 py-1 rounded border text-sm"
        :class="[ l.active ? 'bg-green-600 text-white border-green-600' : 'bg-white hover:bg-gray-50', !l.url ? 'opacity-50 cursor-not-allowed' : '' ]"
        v-html="l.label"
      />
    </nav>

    <!-- Floating Application Viewer -->
    <ApplicationViewModal
      v-model:open="viewing.open"
      :application="viewing.application"
      :endpoints="viewing.endpoints"
      @close="closeViewer"
    />
  </div>
</template>

<style scoped>
textarea, select, button, input { outline: none; }
.menu-item { @apply w-full text-left px-3 py-2 text-sm hover:bg-gray-50; }
</style>
