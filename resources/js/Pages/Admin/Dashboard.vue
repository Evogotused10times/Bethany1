<script setup>
import { useForm, Link, router, usePage } from '@inertiajs/vue3'
import { onMounted, onBeforeUnmount, ref, reactive, computed, watch } from 'vue'

const props = defineProps({
  appsCounts:          { type: Object, default: () => ({}) },
  resCounts:           { type: Object, default: () => ({}) },
  plotCounts:          { type: Object, default: () => ({}) },
  intermentCounts:     { type: Object, default: () => ({}) },
  recentApplications:  { type: Array,  default: () => [] },
  recentReservations:  { type: Array,  default: () => [] },
})

const C = {
  yellow: '#F5D146',
  green:  '#4FA07F',
  purple: '#6E63A6',
  brown:  '#7A5B43',
  ink:    '#1C1C1C',
}
const HERO_IMG = '/images/admin-bg.jpg'

/* -------- Command palette (no keyboard shortcuts) -------- */
const query = ref('')
function go() {
  const q = query.value.trim().toLowerCase()
  if (!q) return
  if (q.startsWith('app'))     return router.visit(route('admin.applications.index'))
  if (q.startsWith('res'))     return router.visit(route('admin.reservations.index'))
  if (q.startsWith('inter'))   return router.visit(route('admin.interments.index'))
  if (q.startsWith('map gl'))  return router.visit(route('admin.map.gl'))
  if (q.startsWith('map'))     return router.visit(route('admin.map'))
  if (q.startsWith('plots c')) return router.visit(route('admin.plots.create'))
  if (q.startsWith('plots'))   return router.visit(route('admin.plots.index'))
  return router.visit(route('admin.applications.index'))
}

/* -------- Clean header menu -------- */
const showNav = ref(false)
const navRef = ref(null)
function toggleNav() { showNav.value = !showNav.value }
function closeNav()  { showNav.value = false }
function goTo(href)  { closeNav(); router.visit(href) }
function logout()    { closeNav(); router.post('/logout', {}, { onSuccess: () => router.visit('/') }) }

function onDocClick(e) {
  if (navRef.value && !navRef.value.contains(e.target)) closeNav()
}
onMounted(() => document.addEventListener('click', onDocClick))
onBeforeUnmount(() => document.removeEventListener('click', onDocClick))

/* -------- KPI Cards -------- */
const cards = computed(() => ([
  {
    title: 'Applications',
    kpi: props.appsCounts.total ?? 0,
    chips: [
      { label: 'Pending',  value: props.appsCounts.pending ?? 0,   bg:'bg-amber-100',   tone:'text-amber-900' },
      { label: 'Approved', value: props.appsCounts.approved ?? 0,  bg:'bg-violet-600',  tone:'text-white' },
      { label: 'Denied',   value: props.appsCounts.denied ?? 0,    bg:'bg-rose-500',    tone:'text-white' },
    ],
    cta: { text: 'Open', to: route('admin.applications.index') },
    icon: '📝',
    accent: C.purple,
  },
  {
    title: 'Reservations',
    kpi: props.resCounts.total ?? 0,
    chips: [
      { label: 'Pending',   value: props.resCounts.pending ?? 0,   bg:'bg-slate-200',   tone:'text-slate-800' },
      { label: 'Reserved',  value: props.resCounts.reserved ?? 0,  bg:'bg-amber-100',   tone:'text-amber-900' },
      { label: 'Confirmed', value: props.resCounts.confirmed ?? 0, bg:'bg-emerald-600', tone:'text-white' },
    ],
    cta: { text: 'Open', to: route('admin.reservations.index') },
    icon: '📌',
    accent: C.brown,
  },
  {
    title: 'Interments',
    kpi: props.intermentCounts.total ?? 0,
    chips: [
      { label: 'Upcoming',   value: props.intermentCounts.upcoming ?? 0, bg:'bg-sky-500',    tone:'text-white' },
      { label: 'This Week',  value: props.intermentCounts.week ?? 0,     bg:'bg-indigo-500', tone:'text-white' },
      { label: 'Completed',  value: props.intermentCounts.done ?? 0,     bg:'bg-emerald-600',tone:'text-white' },
    ],
    cta: { text: 'Open', to: route('admin.interments.index') },
    icon: '🕯️',
    accent: C.yellow,
  },
  {
    title: 'Plots',
    kpi: props.plotCounts.total ?? 0,
    chips: [
      { label: 'Vacant',   value: props.plotCounts.vacant ?? 0,    bg:'bg-emerald-600', tone:'text-white' },
      { label: 'Reserved', value: props.plotCounts.reserved ?? 0,  bg:'bg-amber-100',   tone:'text-amber-900' },
      { label: 'Occupied', value: props.plotCounts.occupied ?? 0,  bg:'bg-rose-500',    tone:'text-white' },
      { label: 'Unmapped', value: props.plotCounts.unmapped ?? 0,  bg:'bg-slate-300',   tone:'text-slate-900' },
    ],
    cta: { text: 'Manage', to: route('admin.plots.index') },
    icon: '🗺️',
    accent: C.purple,
  },
]))

/* ===============================
   ANNOUNCEMENTS: quick composer
   ============================== */
const showAnn = ref(false)
function openAnnModal() { showAnn.value = true }
function closeAnnModal() { showAnn.value = false }

const annForm = useForm({
  title: '',
  category: 'news',    // news | event | notice
  date: new Date().toISOString().slice(0,10),
  pinned: false,
  href: '',
  body: '',
})

const annCats = [
  { value: 'news',   label: 'News'   },
  { value: 'event',  label: 'Event'  },
  { value: 'notice', label: 'Notice' },
]

function submitAnnouncement() {
  annForm.post(route('admin.announcements.store'), {
    preserveScroll: true,
    onSuccess: () => {
      annForm.reset('title','body','href','pinned')
      showAnn.value = false
      if (!getFlash().success) {
        Object.assign(toast, { show:true, text:'Announcement posted.', kind:'success' })
        setTimeout(() => (toast.show = false), 2500)
     }
    },
  })
}

/* -------- Toast from Inertia flash -------- */
const toast = reactive({ show:false, text:'', kind:'success' })
const page = usePage()
const getFlash = () => {
  const p = page?.props?.value ?? page?.props ?? {}
  return p.flash ?? { success: null, error: null }
}


watch(
  () => getFlash().success,  (msg) => {
    if (!msg) return
     Object.assign(toast, { show:true, text: msg, kind:'success' })
     setTimeout(() => (toast.show = false), 2500)
  },
  { immediate: true }
)
watch(
  () => getFlash().error,  (msg) => {
    if (!msg) return
    Object.assign(toast, { show:true, text: msg, kind:'error' })
    setTimeout(() => (toast.show = false), 3000)
  },
  { immediate: true }
)
</script>

<template>
  <div class="min-h-screen text-[color:var(--ink)]" style="--ink:#1C1C1C">
    <!-- HERO -->
    <div
      class="relative w-full bg-center bg-cover h-[320px] md:h-[360px] lg:h-[400px]"
      :style="{
        backgroundImage: `linear-gradient(180deg, rgba(0,0,0,.55), rgba(0,0,0,.20)), url('${HERO_IMG}')`,
        backgroundPosition: 'center 42%'
      }"
      role="img"
      aria-label="Administrative area background"
    >
      <div class="absolute inset-0 pointer-events-none mix-blend-soft-light"
           :style="{ background: `linear-gradient(90deg, ${C.yellow}66, ${C.purple}55)` }"></div>

      <div class="max-w-7xl mx-auto h-full flex flex-col">
        <!-- Top bar -->
        <div class="flex items-center justify-between gap-3 px-6 pt-4">
          <div class="flex items-center gap-2">
            <div class="h-9 w-9 rounded-xl bg-[#6E63A6] text-white grid place-items-center font-extrabold shadow-lg">BM</div>
            <div class="text-white/95 font-semibold tracking-tight">Bethany Memorial • Admin</div>
          </div>

          <!-- Command input -->
          <div class="hidden md:flex gap-2 items-center">
            <label for="cmdk" class="sr-only">Command palette search</label>
            <input
              id="cmdk"
              v-model="query"
              @keyup.enter="go"
              placeholder="Type to jump: apps, reservations, interments, announcements…"
              class="w-80 max-w-full px-3 py-2 rounded-lg text-sm bg-white/90 border border-white/70 backdrop-blur
                     focus:outline-none focus:ring-2 focus:ring-[#6E63A6] focus:border-[#6E63A6]"
            />
            <button
              class="px-3 py-2 rounded-lg text-sm font-medium text-[color:var(--ink)]
                     bg-[color:var(--y,transparent)] hover:brightness-95"
              :style="{ '--y': C.yellow }"
              @click="go"
              aria-label="Go"
            >Go</button>
          </div>

          <!-- Burger -->
          <div class="relative" ref="navRef">
            <button
              type="button"
              @click.stop="toggleNav"
              class="h-10 w-10 rounded-lg bg-white/95 border border-white/70 grid place-items-center focus:outline-none
                     focus:ring-2 focus:ring-offset-2 focus:ring-[#6E63A6]"
              aria-label="Open navigation"
              :aria-expanded="showNav ? 'true' : 'false'"
              aria-haspopup="menu"
            >
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-800" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6h18M3 12h18M3 18h18"/>
              </svg>
            </button>

            <div
              v-show="showNav"
              class="absolute right-0 mt-2 w-60 bg-white border border-gray-200 rounded-xl shadow-xl overflow-hidden z-50"
              role="menu"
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

        <!-- Center title -->
        <div class="flex-1 flex items-end px-6 pb-8">
          <div class="text-white drop-shadow">
            <div class="text-3xl md:text-5xl font-extrabold tracking-tight">Admin Dashboard</div>
            <div class="mt-2 text-sm md:text-base opacity-90">Quick navigation, live counters, and recent activity.</div>
          </div>
        </div>
      </div>

      <div class="h-4"></div>
    </div>

    <!-- Content -->
    <div class="max-w-7xl mx-auto px-6 py-6">
      <!-- KPI Cards -->
      <section class="grid gap-6 lg:grid-cols-3">
        <div
          v-for="c in cards" :key="c.title"
          class="rounded-2xl border border-[rgba(17,24,39,0.08)] bg-white/90 backdrop-blur shadow-sm p-5 transition
                 hover:shadow-md focus-within:ring-2 focus-within:ring-[color:var(--accent)]/30"
          :style="{ '--accent': c.accent }"
        >
          <div class="flex items-start justify-between">
            <div>
              <div class="text-sm text-gray-600">{{ c.title }}</div>
              <div class="text-3xl font-extrabold text-gray-900">{{ c.kpi }}</div>
            </div>
            <div class="text-3xl select-none" aria-hidden="true">{{ c.icon }}</div>
          </div>

          <div class="mt-3 flex flex-wrap gap-2">
            <span
              v-for="chip in c.chips" :key="chip.label"
              class="px-2.5 py-1 rounded-full text-xs font-medium ring-1 ring-black/5"
              :class="[chip.bg, chip.tone]"
            >
              {{ chip.label }}: {{ chip.value }}
            </span>
          </div>

          <div class="mt-4 flex items-center gap-2">
            <Link
              :href="c.cta.to"
              class="px-3 py-2 rounded-lg text-sm font-semibold text-white
                     bg-[color:var(--accent)] hover:brightness-110 focus:outline-none focus:ring-2 focus:ring-[color:var(--accent)]/40"
            >{{ c.cta.text }}</Link>

            <template v-if="c.title==='Plots'">
              <Link :href="route('admin.plots.create')" class="px-3 py-2 rounded-lg bg-white border text-sm hover:bg-gray-50">
                + Add Plot
              </Link>
              <Link :href="route('admin.map.gl')" class="px-3 py-2 rounded-lg bg-white border text-sm hover:bg-gray-50">
                Map (GL)
              </Link>
            </template>
          </div>
        </div>
      </section>

      <!-- Quick Actions + Recents -->
      <section class="mt-8 grid gap-6 md:grid-cols-3">
        <!-- Quick Actions -->
        <div class="rounded-2xl border border-[rgba(17,24,39,0.08)] bg-white/90 backdrop-blur shadow-sm p-5">
          <h3 class="font-semibold text-[#6E63A6] mb-3">Quick Actions</h3>
          <div class="grid gap-2">
            <button @click="openAnnModal" class="px-3 py-2 rounded-lg border bg-white text-sm hover:bg-[#EFFEFA] text-left">
              📣 New Announcement
            </button>
            <Link :href="route('admin.announcements.index')" class="px-3 py-2 rounded-lg border bg-white text-sm hover:bg-gray-50 text-left">
              📜 Manage Announcements
            </Link>
            <Link :href="route('admin.applications.index')" class="px-3 py-2 rounded-lg border bg-white text-sm hover:bg-gray-50 text-left">📝 View Applications</Link>
            <Link :href="route('admin.reservations.index')" class="px-3 py-2 rounded-lg border bg-white text-sm hover:bg-gray-50 text-left">📌 Manage Reservations</Link>
            <Link :href="route('admin.interments.index')" class="px-3 py-2 rounded-lg border bg-white text-sm hover:bg-gray-50 text-left">🕯️ Interment Bookings</Link>
            <Link :href="route('admin.map.gl')" class="px-3 py-2 rounded-lg border bg-white text-sm hover:bg-gray-50 text-left">🗺️ Open Map (GL)</Link>
            <Link :href="route('admin.plots.create')" class="px-3 py-2 rounded-lg border bg-white text-sm hover:bg-gray-50 text-left">➕ Add Plot</Link>
            <Link :href="route('admin.plots.index')" class="px-3 py-2 rounded-lg border bg-white text-sm hover:bg-gray-50 text-left">📦 Plots Inventory</Link>
          </div>
        </div>

        <!-- Recent Applications -->
        <div class="rounded-2xl border border-[rgba(17,24,39,0.08)] bg-white/90 backdrop-blur shadow-sm p-5">
          <h3 class="font-semibold text-[#6E63A6] mb-3">Recent Applications</h3>
          <ul class="divide-y">
            <li v-for="a in recentApplications" :key="a.id" class="py-2.5 text-sm">
              <div class="flex items-center justify-between">
                <div class="truncate">
                  <span class="font-medium text-gray-900">{{ a.applicant_name }}</span>
                  <span class="text-gray-500"> • {{ a.service_type }}</span>
                </div>
                <span
                  class="ml-3 px-2 py-0.5 rounded-full text-[11px] font-medium"
                  :class="{
                    'bg-amber-100 text-amber-900': a.status === 'pending',
                    'bg-violet-600 text-white': a.status === 'approved',
                    'bg-rose-500 text-white': a.status === 'denied'
                  }"
                >
                  {{ a.status }}
                </span>
              </div>
              <div class="text-[11px] text-gray-500 mt-0.5">
                #{{ a.id }} • {{ a.created_at?.slice(0,10) }}
                <span v-if="a.assigned_plot_id" class="ml-1">• Plot {{ a.assigned_plot_id }}</span>
              </div>
            </li>
            <li v-if="!recentApplications.length" class="text-sm text-gray-500 py-2">No recent applications.</li>
          </ul>
        </div>

        <!-- Recent Reservations -->
        <div class="rounded-2xl border border-[rgba(17,24,39,0.08)] bg-white/90 backdrop-blur shadow-sm p-5">
          <h3 class="font-semibold text-[#6E63A6] mb-3">Recent Reservations</h3>
          <ul class="divide-y">
            <li v-for="r in recentReservations" :key="r.id" class="py-2.5 text-sm">
              <div class="flex items-center justify-between">
                <div class="truncate">
                  <span class="font-medium text-gray-900">{{ r.reserved_by_name }}</span>
                  <span class="text-gray-500"> • Plot {{ r.plot?.lot_number ?? r.plot_id }}</span>
                </div>
                <span
                  class="ml-3 px-2 py-0.5 rounded-full text-[11px] font-medium"
                  :class="{
                    'bg-slate-200 text-slate-800': r.status === 'pending',
                    'bg-amber-100 text-amber-900': r.status === 'reserved',
                    'bg-emerald-600 text-white': r.status === 'confirmed',
                    'bg-rose-500 text-white': r.status === 'cancelled' || r.status === 'expired',
                  }"
                >
                  {{ r.status }}
                </span>
              </div>
              <div class="text-[11px] text-gray-500 mt-0.5">
                #{{ r.id }} • {{ r.start_date || '—' }} → {{ r.expires_at || '—' }}
              </div>
            </li>
            <li v-if="!recentReservations.length" class="text-sm text-gray-500 py-2">No recent reservations.</li>
          </ul>
        </div>
      </section>
    </div>

    <!-- ===========================
         ANNOUNCEMENTS MODAL
         =========================== -->
    <transition enter-active-class="duration-150 ease-out" enter-from-class="opacity-0" enter-to-class="opacity-100"
                leave-active-class="duration-150 ease-in" leave-from-class="opacity-100" leave-to-class="opacity-0">
      <div v-if="showAnn" class="fixed inset-0 z-50 bg-black/30 flex items-end sm:items-center justify-center p-4">
        <div class="w-full max-w-2xl rounded-2xl bg-white shadow-2xl border border-[rgba(17,24,39,0.08)] overflow-hidden">
          <div class="h-1.5 w-full" :style="{ background:`linear-gradient(90deg, ${C.green}, ${C.yellow})` }"></div>

          <div class="p-5">
            <div class="flex items-start justify-between">
              <div>
                <h3 class="text-xl font-semibold">New Announcement</h3>
                <p class="text-sm text-gray-600">Publish a news item, event, or notice.</p>
              </div>
              <button class="p-2 rounded-lg hover:bg-gray-100" @click="closeAnnModal" aria-label="Close">✕</button>
            </div>

            <form @submit.prevent="submitAnnouncement" class="mt-4 grid gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Title</label>
                <input v-model="annForm.title" type="text" class="w-full rounded-lg border px-3 py-2 text-sm
                       border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#4FA07F] focus:border-[#4FA07F]" />
                <p v-if="annForm.errors.title" class="text-sm text-red-600 mt-1">{{ annForm.errors.title }}</p>
              </div>

              <div class="grid sm:grid-cols-3 gap-3">
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                  <select v-model="annForm.category" class="w-full rounded-lg border px-3 py-2 text-sm
                          border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#4FA07F] focus:border-[#4FA07F]">
                    <option v-for="c in annCats" :key="c.value" :value="c.value">{{ c.label }}</option>
                  </select>
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Date</label>
                  <input v-model="annForm.date" type="date" class="w-full rounded-lg border px-3 py-2 text-sm
                         border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#4FA07F] focus:border-[#4FA07F]" />
                </div>
                <div class="flex items-end">
                  <label class="inline-flex items-center gap-2 text-sm">
                    <input type="checkbox" v-model="annForm.pinned" class="rounded border-gray-300 text-[#4FA07F] focus:ring-[#4FA07F]" />
                    Pin to top
                  </label>
                </div>
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Optional Link (URL)</label>
                <input v-model="annForm.href" type="url" placeholder="https://example.com/details"
                       class="w-full rounded-lg border px-3 py-2 text-sm
                       border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#4FA07F] focus:border-[#4FA07F]" />
                <p v-if="annForm.errors.href" class="text-sm text-red-600 mt-1">{{ annForm.errors.href }}</p>
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Body</label>
                <textarea v-model="annForm.body" rows="6" class="w-full rounded-lg border px-3 py-2 text-sm
                          border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#4FA07F] focus:border-[#4FA07F]"
                          placeholder="Write the announcement…"></textarea>
                <p v-if="annForm.errors.body" class="text-sm text-red-600 mt-1">{{ annForm.errors.body }}</p>
              </div>

              <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" @click="closeAnnModal" class="px-3 py-2 rounded-lg border hover:bg-gray-50">Cancel</button>
                <button type="submit" :disabled="annForm.processing"
                        class="px-4 py-2 rounded-lg text-white font-semibold
                               bg-[#4FA07F] hover:brightness-110 disabled:opacity-60">
                  {{ annForm.processing ? 'Publishing…' : 'Publish' }}
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </transition>

    <!-- Toast (success/error) -->
    <transition enter-active-class="duration-150 ease-out"
                enter-from-class="opacity-0 translate-y-2"
                enter-to-class="opacity-100 translate-y-0"
                leave-active-class="duration-150 ease-in"
                leave-from-class="opacity-100 translate-y-0"
                leave-to-class="opacity-0 translate-y-2">
      <div v-if="toast.show"
           class="fixed bottom-4 right-4 z-50 rounded-xl px-4 py-3 text-sm shadow-lg border"
           :class="toast.kind==='success'
                    ? 'bg-white border-emerald-200 text-emerald-800'
                    : 'bg-white border-rose-200 text-rose-700'"
           role="status" aria-live="polite">
        <span v-if="toast.kind==='success'">✅</span>
        <span v-else>⚠️</span>
        <span class="ml-2">{{ toast.text }}</span>
      </div>
    </transition>
  </div>
</template>

<style scoped>
* { transition: background-color .18s ease, color .18s ease, box-shadow .18s ease, border-color .18s ease; }
@media (prefers-reduced-motion: reduce) { * { transition: none !important; } }
</style>
