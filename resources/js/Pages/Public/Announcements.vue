<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Megaphone, Calendar, Pin, ExternalLink, X, ArrowLeft } from 'lucide-vue-next'

const props = defineProps({
  items: { type: Array, default: () => [] },
  canManage: { type: Boolean, default: false },
  loading: { type: Boolean, default: false }, // optional
})

const q = ref('')
const tab = ref('all') // 'all' | 'pinned' | 'news' | 'event' | 'notice'
const searchRef = ref(null)

// keyboard: press "/" to focus search
const onKey = (e) => { if (e.key === '/' && !e.metaKey && !e.ctrlKey) { e.preventDefault(); searchRef.value?.focus() } }
onMounted(() => window.addEventListener('keydown', onKey))
onBeforeUnmount(() => window.removeEventListener('keydown', onKey))

const normalized = computed(() =>
  props.items.map(a => ({
    ...a,
    dateObj: a?.date ? new Date(a.date) : null,
    category: (a?.category || 'news').toLowerCase(),
  }))
)

const filtered = computed(() => {
  const term = q.value.trim().toLowerCase()
  return normalized.value
    .filter(a => (tab.value === 'all' ? true :
                  tab.value === 'pinned' ? !!a.pinned :
                  a.category === tab.value))
    .filter(a => !term || a.title?.toLowerCase().includes(term) || a.body?.toLowerCase().includes(term))
    .sort((a, b) => Number(b.pinned) - Number(a.pinned) || (b.dateObj?.getTime() || 0) - (a.dateObj?.getTime() || 0))
})

const chip = (c) => ({
  news:   'bg-[#F5D146]/15 text-[#7A5B43] ring-1 ring-[#F5D146]/30',
  event:  'bg-[#EFFEFA] text-[#23785E] ring-1 ring-[#4FA07F]/30',
  notice: 'bg-[#6E63A6]/10 text-[#453B7C] ring-1 ring-[#6E63A6]/25',
}[c] || 'bg-gray-50 text-gray-700 ring-1 ring-gray-200')
</script>

<template>
  <section class="relative">
    <!-- soft mint wash -->
    <div class="absolute inset-0 -z-10 bg-gradient-to-b from-[#F7FCF9] via-white to-[#F7FCF9]"></div>

    <!-- slim back-to-landing bar -->
    <nav class="sticky top-0 z-20 bg-white/85 backdrop-blur border-b border-black/10">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 h-11 flex items-center justify-between">
        <Link
          href="/"
          class="inline-flex items-center gap-2 text-[#4FA07F] hover:text-[#3A7C63] hover:bg-[#EFFEFA] px-3 py-1.5 rounded-md text-sm font-medium transition"
          aria-label="Back to Landing Page"
        >
          <ArrowLeft class="w-4 h-4" />
          Home
        </Link>
        <span class="hidden sm:inline text-xs text-gray-600">Announcements</span>
      </div>
    </nav>

    <!-- sticky header area (title, search, tabs) -->
    <div class="sticky top-11 z-10 backdrop-blur bg-white/70 border-b border-[#4FA07F]/10">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
          <div>
            <h1 class="text-3xl font-extrabold tracking-tight">Announcements</h1>
            <p class="mt-1 text-gray-600">Post news, event notices, and updates here.</p>
          </div>

          <div class="flex items-center gap-2">
            <div class="relative">
              <input
                ref="searchRef"
                v-model="q"
                type="search"
                placeholder="Search announcements…  (press /)"
                class="w-72 max-w-[80vw] rounded-lg border border-[rgba(79,160,127,0.28)] bg-white/90 px-3 py-2 text-sm
                       focus:outline-none focus:ring-2 focus:ring-[#4FA07F] focus:border-[#4FA07F] placeholder:text-gray-400"
              />
              <button v-if="q" @click="q=''" class="absolute right-2 top-1/2 -translate-y-1/2 p-1 text-gray-400 hover:text-gray-600" aria-label="Clear search">
                <X class="w-4 h-4" />
              </button>
            </div>

            <!-- <Link v-if="canManage"
               href="/admin/announcements/create"
               class="inline-flex items-center gap-2 rounded-lg bg-[#4FA07F] text-white text-sm font-medium px-3 py-2 hover:brightness-110">
              <Megaphone class="w-4 h-4" /> New
            </Link> -->
          </div>
        </div>

        <!-- tabs -->
        <div class="mt-3 flex flex-wrap gap-2 text-sm">
          <button
            v-for="t in ['all','pinned','news','event','notice']"
            :key="t"
            @click="tab = t"
            class="rounded-full px-3 py-1.5 ring-1 transition"
            :class="[
              tab === t
                ? 'bg-[#EFFEFA] text-[#23785E] ring-[#4FA07F]/40'
                : 'bg-white text-gray-700 ring-gray-200 hover:bg-gray-50'
            ]"
          >
            {{ t.charAt(0).toUpperCase() + t.slice(1) }}
          </button>
        </div>
      </div>
    </div>

    <!-- content -->
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-6">
      <!-- loading skeletons (optional) -->
      <div v-if="loading" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div v-for="i in 6" :key="i" class="h-40 rounded-2xl bg-gray-100 animate-pulse"></div>
      </div>

      <!-- cards -->
      <div v-else class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        <article
          v-for="a in filtered"
          :key="a.id || a.title"
          class="group rounded-2xl border border-[rgba(79,160,127,0.18)] bg-white/90 backdrop-blur p-5 shadow-sm hover:shadow-md transition h-full"
        >
          <div class="flex items-start justify-between gap-3">
            <div class="inline-flex items-center gap-2">
              <span v-if="a.pinned" class="inline-flex items-center gap-1 text-[#4FA07F] text-xs font-semibold">
                <Pin class="w-3.5 h-3.5" /> Pinned
              </span>
              <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium"
                    :class="chip(a.category)">
                {{ a.category || 'news' }}
              </span>
            </div>
            <time v-if="a.date" class="text-xs text-gray-500 inline-flex items-center gap-1">
              <Calendar class="w-3.5 h-3.5" />
              {{ new Date(a.date).toLocaleDateString() }}
            </time>
          </div>

          <h2 class="mt-3 text-lg font-semibold line-clamp-2">{{ a.title }}</h2>
          <p class="mt-1.5 text-sm text-gray-600 line-clamp-3">{{ a.body }}</p>

          <div class="mt-4">
            <a :href="a.href || '#'" class="inline-flex items-center gap-1.5 text-[#6E63A6] text-sm font-medium hover:underline">
              Read more <ExternalLink class="w-4 h-4" />
            </a>
          </div>
        </article>
      </div>

      <!-- empty states -->
      <div v-if="!loading && filtered.length === 0" class="mt-8">
        <div class="mx-auto max-w-3xl">
          <div class="rounded-2xl border border-dashed border-[rgba(79,160,127,0.28)] bg-white/70 p-10 text-center">
            <Megaphone class="w-7 h-7 mx-auto text-[#4FA07F]" />
            <h3 class="mt-2 text-lg font-semibold">
              {{ q ? 'No results' : 'No announcements yet' }}
            </h3>
            <p class="text-sm text-gray-600 mt-1">
              {{ q ? 'Try a different search or clear filters.' : 'Check back soon for updates.' }}
            </p>
            <div class="mt-4 flex items-center justify-center gap-3">
              <button v-if="q" @click="q=''; tab='all'"
                      class="px-3 py-2 text-sm rounded-lg border border-gray-300 hover:bg-gray-50">
                Clear search & filters
              </button>
              <Link v-if="canManage" href="/admin/announcements/create"
                 class="px-3 py-2 text-sm rounded-lg border border-[#4FA07F] text-[#4FA07F] hover:bg-[#EFFEFA] inline-flex items-center gap-2">
                <Megaphone class="w-4 h-4" /> Create the first one
              </Link>
            </div>
          </div>
        </div>
      </div>

    </div>
  </section>
</template>

<style scoped>
.line-clamp-2, .line-clamp-3 { display:-webkit-box; -webkit-box-orient:vertical; overflow:hidden; }
.line-clamp-2 { -webkit-line-clamp:2; }
.line-clamp-3 { -webkit-line-clamp:3; }
</style>
