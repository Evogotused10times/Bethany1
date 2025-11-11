<script setup>
import { ref, onMounted, onBeforeUnmount, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import axios from 'axios'
import maplibregl from 'maplibre-gl'
import 'maplibre-gl/dist/maplibre-gl.css'

const BRAND = {
  mintBgFrom: '#F7FCF9',
  mintBgTo:   '#FFFFFF',
  emerald:    '#4FA07F',
  yellow:     '#F5D146',
  violet:     '#6E63A6',
  ink:        '#1C1C1C',
}

const LOGO = '/images/Bethany.png'

/* ------------------------------------------------------------------ */
/* Map constants                                                      */
/* ------------------------------------------------------------------ */

// ESRI World Imagery
const SATELLITE_STYLE = {
  version: 8,
  glyphs: 'https://demotiles.maplibre.org/font/{fontstack}/{range}.pbf',
  sources: {
    esri: {
      type: 'raster',
      tiles: [
        'https://services.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
      ],
      tileSize: 256,
      attribution: 'Imagery © Esri, Maxar, Earthstar Geographics',
    },
  },
  layers: [{ id: 'esri-satellite', type: 'raster', source: 'esri' }],
}

// Focus over Bethany
const CENTER = { lng: 123.9498, lat: 9.9469, zoom: 18.2 }

// IDs
const plotsSourceId = 'plots-src'
const fillLayerId   = 'plots-fill'
const lineLayerId   = 'plots-line'
const labelLayerId  = 'plots-label'
const highlightLayerId = 'plots-highlight'

/* ------------------------------------------------------------------ */
/* Reactive state                                                     */
/* ------------------------------------------------------------------ */

const map          = ref(null)
const loading      = ref(false)
const error        = ref('')
const search       = ref('')
const filterStatus = ref('')
const filterBlock  = ref('')
const selectedLot  = ref(null)

const totals = ref({
  total: 0,
  vacant: 0,
  reserved: 0,
  occupied: 0,
})

/* ------------------------------------------------------------------ */
/* Helpers                                                            */
/* ------------------------------------------------------------------ */

function statusColor (s) {
  if (s === 'vacant')   return '#22c55e'
  if (s === 'reserved') return '#eab308'
  if (s === 'occupied') return '#ef4444'
  return '#9ca3af'
}

// 🔹 SAME HELPER AS ADMIN MAP – picks the best available name
function getOccupantDisplay (props = {}) {
  return (
    props.occupant_name ||      // ideal (public plot property)
    props.deceased_name ||      // if exposed from interment/application
    props.reserved_by_name ||   // if exposed from reservation
    props.applicant_name ||     // fallback from original application
    ''
  )
}

function colorExpression () {
  return [
    'match',
    ['get', 'status'],
    'vacant',   statusColor('vacant'),
    'reserved', statusColor('reserved'),
    'occupied', statusColor('occupied'),
    '#9ca3af',
  ]
}

function buildFilter () {
  const f = ['all']
  if (filterStatus.value) {
    f.push(['==', ['get', 'status'], filterStatus.value])
  }
  if (filterBlock.value) {
    f.push(['==', ['get', 'section'], filterBlock.value])
  }
  return f
}

function computeTotals (fc) {
  const c = { total: 0, vacant: 0, reserved: 0, occupied: 0 }
  for (const f of fc.features || []) {
    c.total++
    const s = f.properties?.status
    if (s && c[s] !== undefined) c[s]++
  }
  totals.value = c
}

function fitToData (fc) {
  if (!fc.features?.length) return
  const b = new maplibregl.LngLatBounds()
  fc.features.forEach(f => {
    const g = f.geometry
    if (!g) return
    if (g.type === 'Point') {
      b.extend(g.coordinates)
    } else if (g.type === 'Polygon') {
      g.coordinates[0].forEach(c => b.extend(c))
    } else if (g.type === 'MultiPolygon') {
      g.coordinates.forEach(poly => poly[0].forEach(c => b.extend(c)))
    }
  })
  if (!b.isEmpty()) {
    map.value.fitBounds(b, { padding: 40 })
  }
}

function setHighlight (lotNumber) {
  selectedLot.value = lotNumber || null
  if (!map.value?.getLayer(highlightLayerId)) return

  if (!lotNumber) {
    // Filter to an impossible value to hide the layer
    map.value.setFilter(highlightLayerId, ['==', ['get', 'lot_number'], '__none__'])
  } else {
    map.value.setFilter(highlightLayerId, ['==', ['get', 'lot_number'], lotNumber])
  }
}

/* ------------------------------------------------------------------ */
/* Map init + data loading                                            */
/* ------------------------------------------------------------------ */

function initMap () {
  map.value = new maplibregl.Map({
    container: 'public-map',
    style: SATELLITE_STYLE,
    center: [CENTER.lng, CENTER.lat],
    zoom: CENTER.zoom,
    attributionControl: true,
  })

  map.value.addControl(new maplibregl.NavigationControl(), 'top-right')
  map.value.addControl(new LogoControl(), 'bottom-right')

  map.value.on('load', () => {
    loadPlots()
    registerClickHandler()
  })
}

async function loadPlots () {
  loading.value = true
  error.value = ''
  try {
    const { data } = await axios.get('/api/public/plots?t=' + Date.now())

    if (!map.value.getSource(plotsSourceId)) {
      map.value.addSource(plotsSourceId, {
        type: 'geojson',
        data,
        promoteId: 'id',
      })

      map.value.addLayer({
        id: fillLayerId,
        type: 'fill',
        source: plotsSourceId,
        paint: {
          'fill-color': colorExpression(),
          'fill-opacity': 0.38,
        },
      })

      map.value.addLayer({
        id: lineLayerId,
        type: 'line',
        source: plotsSourceId,
        paint: {
          'line-color': '#ffffff',
          'line-opacity': 0.65,
          'line-width': 0.8,
        },
      })

      map.value.addLayer({
        id: labelLayerId,
        type: 'symbol',
        source: plotsSourceId,
        layout: {
          'text-field': ['coalesce', ['get', 'lot_number'], ''],
          'text-size': 11,
          'text-offset': [0, 0.2],
          'text-optional': true,
        },
        paint: {
          'text-color': '#ffffff',
          'text-halo-width': 0.9,
          'text-halo-color': '#0b1220',
        },
      })

      // Highlight outline for searched lot
      if (!map.value.getLayer(highlightLayerId)) {
        map.value.addLayer({
          id: highlightLayerId,
          type: 'line',
          source: plotsSourceId,
          paint: {
            'line-color': '#0ea5e9',   // bright cyan-ish outline
            'line-width': 3,
            'line-opacity': 0.9,
          },
          // Start hidden: filter to an impossible lot_number
          filter: ['==', ['get', 'lot_number'], '__none__'],
        })
      }

    } else {
      map.value.getSource(plotsSourceId).setData(data)
    }

    applyFilters()
    computeTotals(data)
    data?.features?.length
      ? fitToData(data)
      : map.value.flyTo({ center: [CENTER.lng, CENTER.lat], zoom: CENTER.zoom })
  } catch (e) {
    console.error(e)
    error.value = 'Failed to load plots.'
  } finally {
    loading.value = false
  }
}

/* ------------------------------------------------------------------ */
/* Filters + search                                                   */
/* ------------------------------------------------------------------ */

function applyFilters () {
  const f = buildFilter()
  ;[fillLayerId, lineLayerId, labelLayerId].forEach(id => {
    if (map.value.getLayer(id)) map.value.setFilter(id, f)
  })
}

function searchPlot () {
  const q = search.value.trim().toLowerCase()
  if (!q || !map.value?.getSource(plotsSourceId)) {
    setHighlight(null)
    return
  }

  const src = map.value.getSource(plotsSourceId)
  const data = src?._data
  if (!data?.features?.length) {
    setHighlight(null)
    return
  }

  const match = data.features.find(f => {
    const p = f.properties || {}
    const lot = p.lot_number ? p.lot_number.toLowerCase() : ''
    const name = getOccupantDisplay(p).toLowerCase()
    return (lot && lot.includes(q)) || (name && name.includes(q))
  })

  if (!match) {
    setHighlight(null)
    return
  }

  const p = match.properties || {}
  setHighlight(p.lot_number || null)

  const b = new maplibregl.LngLatBounds()
  const g = match.geometry
  if (g.type === 'Point') {
    b.extend(g.coordinates)
  } else if (g.type === 'Polygon') {
    g.coordinates[0].forEach(c => b.extend(c))
  } else if (g.type === 'MultiPolygon') {
    g.coordinates.forEach(poly => poly[0].forEach(c => b.extend(c)))
  }
  if (!b.isEmpty()) {
    map.value.fitBounds(b, { padding: 44, maxZoom: 20 })
  }
}


function recenter () {
  if (!map.value) return
  setHighlight(null)
  map.value.flyTo({ center: [CENTER.lng, CENTER.lat], zoom: CENTER.zoom })
}

function refresh () {
  loadPlots()
}

// clear filters helper (fixes inline arrow issue)
function clearFilters () {
  filterStatus.value = ''
  filterBlock.value = ''
  setHighlight(null)
}

/* ------------------------------------------------------------------ */
/* Back button                                                        */
/* ------------------------------------------------------------------ */

function goBack () {
  if (window.history.length > 1) {
    window.history.back()
  } else {
    try {
      router.visit(route('landing'))
    } catch (e) {
      window.location.href = '/'
    }
  }
}

/* ------------------------------------------------------------------ */
/* Click popup (read-only)                                            */
/* ------------------------------------------------------------------ */

function registerClickHandler () {
  map.value.on('click', (e) => {
    const features = map.value.queryRenderedFeatures(e.point, {
      layers: [fillLayerId, lineLayerId],
    })
    if (!features.length) return

    const f = features[0]
    const p = f.properties || {}
    const s = p.status

    const occupant = getOccupantDisplay(p)

    const html = `
      <div style="font-size:12px;min-width:220px">
        <div style="margin-bottom:4px;">
          <strong>Lot:</strong> ${p.lot_number ?? '—'}
          <span style="
            background:${statusColor(s)}22;
            border:1px solid ${statusColor(s)};
            border-radius:9999px;
            padding:1px 6px;
            margin-left:4px;
            font-size:10px;
          ">
            ${s || '—'}
          </span>
        </div>
        ${p.section ? `<div><strong>Section:</strong> ${p.section}</div>` : ''}

        ${
          (s === 'occupied' || s === 'reserved')
            ? `<div><strong>${s === 'reserved' ? 'Reserved for' : 'Occupant'}:</strong> ${occupant || '(no name set)'}</div>`
            : ''
        }
      </div>
    `

    new maplibregl.Popup()
      .setLngLat(e.lngLat)
      .setHTML(html)
      .addTo(map.value)
  })
}


/* ------------------------------------------------------------------ */
/* Simple logo control (public: go home)                              */
/* ------------------------------------------------------------------ */

class LogoControl {
  onAdd (mapInstance) {
    this._map = mapInstance
    const el = document.createElement('div')
    el.className = 'maplibregl-ctrl public-map-logo-ctrl'
    el.innerHTML = `<img src="${LOGO}" alt="Bethany Memorial Park" style="height:28px;width:auto;display:block;"/>`
    el.title = 'Back to home'
    el.addEventListener('click', () => {
      try {
        router.visit('/')
      } catch (_) {
        window.location.href = '/'
      }
    })
    this._container = el
    return el
  }
  onRemove () {
    this._container?.remove?.()
    this._map = undefined
  }
}

/* ------------------------------------------------------------------ */
/* Lifecycle & watchers                                               */
/* ------------------------------------------------------------------ */

onMounted(() => {
  initMap()
})

onBeforeUnmount(() => {
  if (map.value) {
    map.value.remove()
    map.value = null
  }
})

watch([filterStatus, filterBlock], applyFilters)
</script>

<template>
  <div class="h-screen bg-gradient-to-b from-[#F7FCF9] to-white flex flex-col overflow-hidden">
    <!-- Top brand bar -->
    <div
      class="h-1.5 w-full"
      :style="{ background:`linear-gradient(90deg, ${BRAND.emerald}, ${BRAND.yellow}, ${BRAND.violet})` }"
    ></div>

    <!-- Header -->
    <header
      class="h-16 flex items-center justify-between px-4 sm:px-6 lg:px-8 border-b bg-white/85 backdrop-blur
             shadow-[0_1px_0_0_rgba(79,160,127,.10)]"
    >
      <div class="flex items-center gap-3">
        <button
          type="button"
          class="hidden sm:inline-flex items-center gap-1 px-3 py-2 mr-1 rounded-lg border border-slate-200 text-slate-700 hover:bg-[#EFFEFA] text-sm"
          @click="goBack"
        >
          ← Back
        </button>
        <img
          :src="LOGO"
          alt="Bethany Memorial Park"
          class="h-9 w-9 rounded-lg object-contain bg-white ring-2 ring-[#4FA07F]/40 shadow-sm"
        />
        <div>
          <div class="text-sm text-gray-500">Bethany Memorial Park</div>
          <h1 class="text-lg sm:text-xl font-extrabold text-slate-900 tracking-tight">
            Cemetery Map
          </h1>
        </div>
      </div>

      <div class="flex items-center gap-2 text-sm">
        <button
          type="button"
          class="sm:hidden inline-flex items-center gap-1 px-3 py-2 rounded-lg border border-slate-200 text-slate-700 hover:bg-[#EFFEFA]"
          @click="goBack"
        >
          ← Back
        </button>
        <Link
          :href="route('apply.create')"
          class="hidden sm:inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-[#F5D146] text-[#1C1C1C] font-semibold hover:brightness-95"
        >
          Apply for Services
        </Link>
        <Link
          :href="route('login')"
          class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-[#6E63A6] text-[#6E63A6] font-medium hover:bg-[#EFFEFA]"
        >
          Admin
        </Link>
      </div>
    </header>

    <!-- Body -->
    <div class="flex-1 flex flex-col md:flex-row overflow-hidden">
      <!-- Sidebar (filters + legend) -->
      <aside
        class="w-full md:w-80 max-w-full bg-white/95 backdrop-blur border-b md:border-b-0 md:border-r
               border-[rgba(79,160,127,0.28)] shadow-sm z-10"
      >
        <div class="h-full overflow-y-auto p-4 space-y-5">
          <!-- Filters -->
          <section class="card">
            <div class="card__title">Find a lot</div>
            <div class="space-y-2">
              <label class="text-xs text-slate-500">Search by lot # or name</label>
              <div class="flex gap-2">
                <div class="flex-1">
  <input
    v-model="search"
    @keyup.enter="searchPlot"
    placeholder="e.g. 1-023 or Dela Cruz"
    class="input"
  />
</div>
<button class="btn flex items-center gap-1" @click="searchPlot">
  🔎 <span>Go</span>
</button>
              </div>
            </div>
          </section>

          <section class="card">
            <div class="card__title">Filters</div>
            <div class="grid grid-cols-1 gap-2">
              <div>
                <label class="text-xs text-slate-500">Block / Section</label>
                <select v-model="filterBlock" class="input mt-1">
                  <option value="">All</option>
                  <option value="BLOCK 1">BLOCK 1</option>
                  <option value="BLOCK 2">BLOCK 2</option>
                  <option value="BLOCK 3">BLOCK 3</option>
                  <option value="BLOCK 4">BLOCK 4</option>
                </select>
              </div>
              <div>
                <label class="text-xs text-slate-500">Status</label>
                <select v-model="filterStatus" class="input mt-1">
                  <option value="">All</option>
                  <option value="vacant">Vacant</option>
                  <option value="reserved">Reserved</option>
                  <option value="occupied">Occupied</option>
                </select>
              </div>
              <button class="btn mt-1" @click="clearFilters">
                Clear filters
              </button>
            </div>
          </section>

          <!-- Legend + totals -->
          <section class="card">
            <div class="card__title">Legend</div>
            <ul class="space-y-2 text-sm text-slate-700">
              <li class="flex items-center"><span class="legend legend--vacant"></span> Vacant</li>
              <li class="flex items-center"><span class="legend legend--reserved"></span> Reserved</li>
              <li class="flex items-center"><span class="legend legend--occupied"></span> Occupied</li>
            </ul>

            <div class="mt-4 grid grid-cols-2 gap-2 text-sm">
              <div class="kpi">
                <div class="kpi__label">Total</div>
                <div class="kpi__value">{{ totals.total }}</div>
              </div>
              <div class="kpi">
                <div class="kpi__label">Vacant</div>
                <div class="kpi__value text-green-700">{{ totals.vacant }}</div>
              </div>
              <div class="kpi">
                <div class="kpi__label">Reserved</div>
                <div class="kpi__value text-yellow-700">{{ totals.reserved }}</div>
              </div>
              <div class="kpi">
                <div class="kpi__label">Occupied</div>
                <div class="kpi__value text-red-700">{{ totals.occupied }}</div>
              </div>
            </div>
          </section>

          <section class="text-xs text-slate-500">
            Tap a lot on the map for more information.
          </section>

          <div class="flex gap-2">
            <button class="btn flex-1" @click="recenter">Recenter</button>
            <button class="btn flex-1" @click="refresh">Refresh</button>
          </div>
        </div>
      </aside>

      <!-- Map -->
      <main class="flex-1 relative flex flex-col">
  <div class="flex-1 p-3 md:p-4">
    <div
      v-if="loading"
      class="absolute inset-4 z-10 bg-white/70 backdrop-blur-sm flex items-center justify-center
             rounded-xl border border-emerald-100"
    >
      <div class="spinner"></div>
      <span class="ml-3 text-slate-700 text-sm">Loading map…</span>
    </div>

    <div
      v-if="error"
      class="absolute top-6 left-6 z-10 bg-red-50 text-red-700 border border-red-200 px-3 py-2 rounded text-sm"
    >
      {{ error }}
    </div>

    <div
      id="public-map"
      class="w-full h-full rounded-xl border border-emerald-100 bg-slate-100
             shadow-[0_1px_0_0_rgba(79,160,127,.06),0_12px_28px_rgba(2,6,23,.06)]
             overflow-hidden"
    ></div>
  </div>
</main>

    </div>
  </div>
</template>

<style scoped>
* {
  transition:
    background-color .16s ease,
    color .16s ease,
    border-color .16s ease,
    box-shadow .16s ease;
}
@media (prefers-reduced-motion: reduce) {
  * { transition: none !important; }
}

/* Buttons & inputs (no @apply for safety) */
.btn {
  padding: 0.45rem 0.9rem;
  font-size: 0.875rem;
  border-radius: 0.75rem;
  border: 1px solid rgba(15,23,42,0.12);
  background: #fff;
  color: #0f172a;
  cursor: pointer;
}
.btn:hover { background: #EFFEFA; }

.input {
  width: 100%;
  padding: 0.45rem 0.75rem;
  font-size: 0.875rem;
  border-radius: 0.75rem;
  border: 1px solid rgba(15,23,42,0.12);
  background: #fff;
}
.input:focus {
  outline: none;
  border-color: #4FA07F;
  box-shadow: 0 0 0 3px rgba(79,160,127,.18);
}

/* Cards */
.card {
  border-radius: 0.9rem;
  border: 1px solid rgba(79,160,127,0.20);
  background: rgba(255,255,255,0.96);
  backdrop-filter: blur(8px);
  padding: 0.9rem;
  box-shadow: 0 1px 0 0 rgba(79,160,127,0.06);
}
.card__title {
  font-size: 0.85rem;
  font-weight: 600;
  color: #4FA07F;
  margin-bottom: 0.35rem;
}

/* Legend squares */
.legend {
  display: inline-block;
  width: 1rem;
  height: 1rem;
  margin-right: 0.5rem;
  border-radius: 0.2rem;
}
.legend--vacant   { background:#22c55e; }
.legend--reserved { background:#eab308; }
.legend--occupied { background:#ef4444; }

/* KPI chips */
.kpi {
  border-radius: 0.85rem;
  border: 1px solid rgba(15,23,42,0.08);
  background: #fff;
  padding: 0.4rem 0.65rem;
  text-align: center;
}
.kpi__label {
  font-size: 0.7rem;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: #64748b;
}
.kpi__value {
  font-size: 0.95rem;
  font-weight: 600;
  color: #0f172a;
}

/* Spinner */
.spinner {
  width: 1.75rem;
  height: 1.75rem;
  border-radius: 999px;
  border: 3px solid rgba(79,160,127,.25);
  border-top-color: #4FA07F;
  animation: spin .8s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg) } }

/* Map logo control */
.public-map-logo-ctrl {
  padding: 6px;
  background: rgba(255,255,255,.9);
  backdrop-filter: blur(4px);
  border: 1px solid rgba(79,160,127,.25);
  border-radius: 10px;
  box-shadow: 0 2px 10px rgba(2,6,23,.12);
  cursor: pointer;
}
.public-map-logo-ctrl img { opacity: .95; }
.public-map-logo-ctrl:hover img { opacity: 1; }
</style>
