<script setup>
import { computed } from 'vue'
import { router } from '@inertiajs/vue3'

const props = defineProps({
  products: { type: Array, default: () => [] }
})

function goApply(url) {
  if (!url) return
  router.visit(url)
}

function formatPrice(p) {
  if (p == null) return null
  const n = Number(p)
  if (Number.isNaN(n)) return null
  return `₱${n.toLocaleString()}`
}

const items = computed(() =>
  props.products.map((p, i) => ({
    key: p.key || `prod-${i}`,
    title: p.title || 'Product',
    summary: p.summary || '',
    bullets: Array.isArray(p.bullets) ? p.bullets : [],
    cta: p.cta || null,
    image: p.image || null,                      // optional (url)
    icon: p.icon || '🕊',                        // optional (emoji fallback)
    price_from: p.price_from ?? null,            // optional (number)
    tag: p.tag || 'Available',
    accent: p.accent || accentColorFor(p.key || '')
  }))
)

function accentColorFor(key) {
  // tasteful accents per product key
  if (/mausoleum/i.test(key)) return 'from-amber-200/60 to-amber-100/20 border-amber-200 text-amber-800'
  if (/lawn/i.test(key))      return 'from-green-200/60 to-green-100/20 border-green-200 text-green-800'
  if (/vault/i.test(key))     return 'from-sky-200/60 to-sky-100/20 border-sky-200 text-sky-800'
  if (/garden/i.test(key))    return 'from-emerald-200/60 to-emerald-100/20 border-emerald-200 text-emerald-800'
  return 'from-gray-200/60 to-gray-100/20 border-gray-200 text-gray-800'
}
</script>

<template>
  <div class="min-h-screen bg-gradient-to-b from-green-50 via-white to-white">
    <!-- Hero -->
    <section class="relative overflow-hidden">
      <!-- background decoration -->
      <div class="pointer-events-none absolute inset-0">
        <div class="absolute -top-24 -right-24 w-[36rem] h-[36rem] rounded-full bg-green-200/30 blur-3xl"></div>
        <div class="absolute -bottom-24 -left-24 w-[30rem] h-[30rem] rounded-full bg-emerald-200/30 blur-3xl"></div>
      </div>

      <div class="relative max-w-7xl mx-auto px-6 py-14 md:py-20">
        <div class="flex flex-col items-center text-center">
          <span class="inline-flex items-center gap-2 text-[12px] uppercase tracking-wider text-green-700 bg-green-50 border border-green-200 px-3 py-1 rounded-full">
            <span>MemoraBeth</span> • <span>Guided Choices</span>
          </span>
          <h1 class="mt-4 text-4xl md:text-5xl font-extrabold leading-tight text-green-800">
            Burial Options &amp; Brochure
          </h1>
          <p class="mt-3 md:mt-4 max-w-2xl text-gray-600 md:text-lg">
            Explore our offerings at a glance. Apply online or ask our staff to guide you with respect and care.
          </p>

          <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
            <a href="/" class="px-4 py-2.5 bg-white border border-gray-200 rounded-lg text-gray-800 hover:bg-gray-50 text-sm">
              ← Back to Home
            </a>
            <a href="#products" class="px-4 py-2.5 bg-green-700 text-white rounded-lg hover:bg-green-800 text-sm">
              Browse Products
            </a>
          </div>
        </div>
      </div>
    </section>

    <!-- Products -->
    <section id="products" class="max-w-7xl mx-auto px-6 pb-20">
      <div
        class="grid gap-6 sm:gap-7 md:gap-8 sm:grid-cols-2 lg:grid-cols-3"
      >
        <article
          v-for="p in items"
          :key="p.key"
          class="group relative rounded-2xl border bg-white/90 backdrop-blur-sm shadow-sm hover:shadow-md transition-all duration-200 overflow-hidden"
        >
          <!-- accent ribbon -->
          <div
            class="absolute -right-20 -top-16 w-60 h-40 rotate-45 bg-gradient-to-br"
            :class="p.accent.replace('border-','bg-').replace(' text-',' text-')"
            aria-hidden="true"
          ></div>

          <!-- image / icon -->
          <div class="relative h-40 bg-gradient-to-br from-white to-green-50">
            <img
              v-if="p.image"
              :src="p.image"
              alt=""
              class="absolute inset-0 w-full h-full object-cover"
            />
            <div
              v-else
              class="absolute inset-0 flex items-center justify-center text-4xl"
            >
              <span class="select-none">{{ p.icon }}</span>
            </div>

            <div class="absolute left-4 top-4 inline-flex items-center gap-2 text-[11px] font-medium px-2.5 py-1 rounded-full border bg-white/80 backdrop-blur-sm"
                 :class="p.accent">
              <span class="w-1.5 h-1.5 rounded-full bg-current/70"></span>
              <span>{{ p.tag }}</span>
            </div>
          </div>

          <!-- body -->
          <div class="p-5">
            <div class="flex items-start justify-between gap-3">
              <h2 class="text-lg font-bold text-gray-900">{{ p.title }}</h2>
              <div
                v-if="formatPrice(p.price_from)"
                class="shrink-0 text-right"
              >
                <div class="text-[10px] uppercase tracking-wider text-gray-500">From</div>
                <div class="text-sm font-semibold text-green-700">
                  {{ formatPrice(p.price_from) }}
                </div>
              </div>
            </div>

            <p class="mt-2 text-sm text-gray-600">
              {{ p.summary }}
            </p>

            <!-- features -->
            <ul class="mt-3 space-y-1.5">
              <li v-for="b in p.bullets" :key="b" class="flex items-start gap-2 text-[13px] text-gray-700">
                <svg class="mt-[2px] w-4 h-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                  <path d="M20 7L10 17L4 11" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>{{ b }}</span>
              </li>
            </ul>

            <!-- actions -->
            <div class="mt-4 flex flex-wrap items-center gap-2">
              <button
                :disabled="!p.cta"
                @click="goApply(p.cta)"
                class="px-3.5 py-2 rounded-lg text-sm font-medium text-white bg-green-700 hover:bg-green-800 disabled:opacity-50 disabled:cursor-not-allowed"
              >
                Apply for {{ p.title }}
              </button>
              <a
                v-if="p.cta"
                :href="p.cta"
                class="text-sm text-green-700 hover:text-green-800 underline underline-offset-2"
              >
                I want staff to help me
              </a>
            </div>
          </div>

          <!-- subtle hover ring -->
          <div class="pointer-events-none absolute inset-0 rounded-2xl ring-1 ring-transparent group-hover:ring-green-300/50 transition"></div>
        </article>
      </div>
    </section>

    <!-- Sticky help / CTA -->
    <div
      class="sticky bottom-4 mx-6 md:mx-auto md:max-w-3xl bg-white/90 backdrop-blur-md border border-green-200 rounded-2xl shadow-lg px-4 py-3 flex flex-col md:flex-row md:items-center md:justify-between gap-2"
    >
      <div class="flex items-center gap-3">
        <div class="w-8 h-8 rounded-full bg-green-100 text-green-700 flex items-center justify-center">ℹ️</div>
        <p class="text-sm text-gray-700">
          Not sure which option fits your family? Our staff can walk you through choices on site.
        </p>
      </div>
      <div class="flex items-center gap-2">
        <a
          :href="items[0]?.cta || '#'"
          class="px-3 py-2 rounded-lg bg-green-700 text-white text-sm hover:bg-green-800"
        >
          Talk to Us
        </a>
        <a href="/Public/Apply" class="px-3 py-2 rounded-lg bg-white border text-sm hover:bg-gray-50">
          Start Application
        </a>
      </div>
    </div>

    <!-- Footer spacer -->
    <div class="h-8"></div>
  </div>
</template>
