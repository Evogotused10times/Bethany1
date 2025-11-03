<script setup>
import { ref, reactive, watch } from 'vue'
import { Link, router, useForm, usePage } from '@inertiajs/vue3'

const props = defineProps({
  items:   { type: Array,  default: () => [] },
  filters: { type: Object, default: () => ({ q: '' }) },
  flash:   { type: Object, default: () => ({ success:null, error:null }) },
})

/* ---------- search ---------- */
const q = ref(props.filters.q || '')
function doSearch() {
  router.get(route('admin.announcements.index'), { q: q.value }, { preserveState: true, replace: true })
}

/* ---------- toast ---------- */
const page = usePage()
const toast = reactive({ show:false, text:'', kind:'success' })
const getFlash = () => {
  const p = page?.props?.value ?? page?.props ?? {}
  return p.flash ?? props.flash ?? { success:null, error:null }
}
watch(() => getFlash().success, (msg) => {
  if (!msg) return
  Object.assign(toast, { show:true, text: msg, kind:'success' })
  setTimeout(() => (toast.show = false), 2000)
}, { immediate: true })
watch(() => getFlash().error, (msg) => {
  if (!msg) return
  Object.assign(toast, { show:true, text: msg, kind:'error' })
  setTimeout(() => (toast.show = false), 2500)
}, { immediate: true })

/* ---------- create modal ---------- */
const showNew = ref(false)
const form = useForm({
  title: '',
  body: '',
  category: 'news',
  pinned: false,
  publish_now: true,
})
function submitNew() {
  form.post(route('admin.announcements.store'), {
    preserveScroll: true,
    onSuccess: () => {
      form.reset('title','body','pinned')
      showNew.value = false
      Object.assign(toast, { show:true, text:'Announcement created.', kind:'success' })
      setTimeout(() => (toast.show = false), 1800)
    },
  })
}

/* ---------- inline actions ---------- */
function togglePublish(id) {
  router.post(route('admin.announcements.toggle-publish', id), {}, { preserveScroll: true })
}
function togglePin(id) {
  router.post(route('admin.announcements.toggle-pin', id), {}, { preserveScroll: true })
}
function destroyItem(id) {
  if (!confirm('Delete this announcement?')) return
  router.delete(route('admin.announcements.destroy', id), { preserveScroll: true })
}
</script>

<template>
  <div class="min-h-screen bg-gradient-to-b from-white to-slate-50">
    <header class="border-b bg-white/80 backdrop-blur">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold tracking-tight text-slate-900">Manage Announcements</h1>
          <p class="text-sm text-slate-600">Create, publish, pin, and edit public announcements.</p>
        </div>

       <div class="flex items-center gap-2">
  <!-- Back to Dashboard -->
  <button
    @click="router.visit(route('admin.dashboard'))"
    class="px-3 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 text-sm font-medium hover:bg-slate-50"
    title="Back to Admin Dashboard"
  >
    ← Dashboard
  </button>

  <div class="relative">
    <input
      v-model="q" @keyup.enter="doSearch"
      type="search" placeholder="Search…"
      class="w-64 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-violet-600"
    />
  </div>
  <button @click="doSearch"
          class="px-3 py-2 rounded-lg bg-violet-600 text-white text-sm font-semibold hover:brightness-110">
    Search
  </button>
  <button @click="showNew = true"
          class="px-3 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:brightness-110">
    + New
  </button>
</div>

      </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
      <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full text-sm">
          <thead class="bg-slate-50/60">
            <tr class="text-left text-slate-600">
              <th class="px-4 py-3 font-medium">Title</th>
              <th class="px-4 py-3 font-medium">Category</th>
              <th class="px-4 py-3 font-medium">Pinned</th>
              <th class="px-4 py-3 font-medium">Published</th>
              <th class="px-4 py-3 font-medium">Date</th>
              <th class="px-4 py-3 font-medium">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="a in props.items" :key="a.id" class="border-t last:border-b-0">
              <td class="px-4 py-3">
                <div class="font-medium text-slate-900">{{ a.title }}</div>
                <div class="text-xs text-slate-500 line-clamp-1">{{ a.href }}</div>
              </td>
              <td class="px-4 py-3 capitalize">{{ a.category }}</td>
              <td class="px-4 py-3">
                <span :class="a.pinned ? 'bg-amber-100 text-amber-900' : 'bg-slate-200 text-slate-800'"
                      class="px-2 py-0.5 rounded-full text-xs font-medium">
                  {{ a.pinned ? 'Yes' : 'No' }}
                </span>
              </td>
              <td class="px-4 py-3">
                <span :class="a.is_published ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-800'"
                      class="px-2 py-0.5 rounded-full text-xs font-medium">
                  {{ a.is_published ? 'Published' : 'Draft' }}
                </span>
              </td>
              <td class="px-4 py-3">{{ a.date ? new Date(a.date).toLocaleDateString() : '—' }}</td>
              <td class="px-4 py-3">
                <div class="flex flex-wrap gap-2">
                  <a :href="a.href" target="_blank"
                     class="px-2.5 py-1 rounded-lg border text-xs hover:bg-slate-50">View</a>

                  <button @click="togglePin(a.id)"
                          class="px-2.5 py-1 rounded-lg border text-xs hover:bg-slate-50">
                    {{ a.pinned ? 'Unpin' : 'Pin' }}
                  </button>

                  <button @click="togglePublish(a.id)"
                          class="px-2.5 py-1 rounded-lg text-white text-xs"
                          :class="a.is_published ? 'bg-slate-700 hover:brightness-105' : 'bg-emerald-600 hover:brightness-110'">
                    {{ a.is_published ? 'Unpublish' : 'Publish' }}
                  </button>

                  <Link :href="route('admin.announcements.update', a.id)" method="patch" as="button"
                        :data="{ title: a.title, body:'', category:a.category, pinned:a.pinned }"
                        class="px-2.5 py-1 rounded-lg border text-xs hover:bg-slate-50">
                    Quick Save
                  </Link>

                  <button @click="destroyItem(a.id)"
                          class="px-2.5 py-1 rounded-lg bg-rose-500 text-white text-xs hover:brightness-110">
                    Delete
                  </button>
                </div>
              </td>
            </tr>

            <tr v-if="!props.items.length">
              <td colspan="6" class="px-4 py-10 text-center text-slate-500">No announcements yet.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </main>

    <!-- Create modal -->
    <transition enter-active-class="duration-150 ease-out" enter-from-class="opacity-0" enter-to-class="opacity-100"
                leave-active-class="duration-150 ease-in" leave-from-class="opacity-100" leave-to-class="opacity-0">
      <div v-if="showNew" class="fixed inset-0 z-50 bg-black/30 flex items-end sm:items-center justify-center p-4">
        <div class="w-full max-w-2xl rounded-2xl bg-white border border-slate-200 shadow-2xl overflow-hidden">
          <div class="h-1.5 bg-gradient-to-r from-emerald-500 to-yellow-400"></div>
          <div class="p-5">
            <div class="flex items-start justify-between">
              <div>
                <h3 class="text-lg font-semibold">New Announcement</h3>
                <p class="text-sm text-slate-600">Write and publish an announcement.</p>
              </div>
              <button @click="showNew=false" class="p-2 rounded-lg hover:bg-slate-100">✕</button>
            </div>

            <form @submit.prevent="submitNew" class="mt-4 grid gap-4">
              <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Title</label>
                <input v-model="form.title" type="text"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-violet-600" />
                <p v-if="form.errors.title" class="text-sm text-rose-600 mt-1">{{ form.errors.title }}</p>
              </div>

              <div class="grid sm:grid-cols-3 gap-3">
                <div>
                  <label class="block text-sm font-medium text-slate-700 mb-1">Category</label>
                  <select v-model="form.category"
                          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-violet-600">
                    <option value="news">News</option>
                    <option value="event">Event</option>
                    <option value="notice">Notice</option>
                  </select>
                </div>
                <div class="flex items-end">
                  <label class="inline-flex items-center gap-2 text-sm">
                    <input type="checkbox" v-model="form.pinned" class="rounded border-slate-300 text-violet-600 focus:ring-violet-600">
                    Pin to top
                  </label>
                </div>
                <div class="flex items-end">
                  <label class="inline-flex items-center gap-2 text-sm">
                    <input type="checkbox" v-model="form.publish_now" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-600">
                    Publish now
                  </label>
                </div>
              </div>

              <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Body</label>
                <textarea v-model="form.body" rows="6"
                          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-violet-600"
                          placeholder="Write the announcement…"></textarea>
                <p v-if="form.errors.body" class="text-sm text-rose-600 mt-1">{{ form.errors.body }}</p>
              </div>

              <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" @click="showNew=false" class="px-3 py-2 rounded-lg border hover:bg-slate-50">Cancel</button>
                <button type="submit" :disabled="form.processing"
                        class="px-4 py-2 rounded-lg text-white font-semibold bg-emerald-600 hover:brightness-110 disabled:opacity-60">
                  {{ form.processing ? 'Saving…' : 'Save' }}
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </transition>

    <!-- Toast -->
    <transition enter-active-class="duration-150 ease-out"
                enter-from-class="opacity-0 translate-y-2"
                enter-to-class="opacity-100 translate-y-0"
                leave-active-class="duration-150 ease-in"
                leave-from-class="opacity-100 translate-y-0"
                leave-to-class="opacity-0 translate-y-2">
      <div v-if="toast.show"
           class="fixed bottom-4 right-4 z-50 rounded-xl px-4 py-3 text-sm shadow-lg border"
           :class="toast.kind==='success' ? 'bg-white border-emerald-200 text-emerald-800'
                                          : 'bg-white border-rose-200 text-rose-700'">
        <span v-if="toast.kind==='success'">✅</span>
        <span v-else>⚠️</span>
        <span class="ml-2">{{ toast.text }}</span>
      </div>
    </transition>
  </div>
</template>

<style scoped>
.line-clamp-1 { display: -webkit-box; -webkit-box-orient: vertical; overflow: hidden; -webkit-line-clamp: 1; }
</style>
