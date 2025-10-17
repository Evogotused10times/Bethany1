<script setup>
import { ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowLeft } from 'lucide-vue-next'

// Accordion state
const open = ref({
  tagline: true,
  history: false,
  vmv: false,
  staffFacilities: false,
  community: false,
  timeline: false,
  devs: false,
})
const toggle = (k) => (open.value[k] = !open.value[k])

// Keyboard helper for accessibility
const onKey = (e, k) => {
  if (e.key === 'Enter' || e.key === ' ') {
    e.preventDefault()
    toggle(k)
  }
}
</script>

<template>
  <div class="min-h-screen bg-gradient-to-b from-white to-[#FAFAF7] text-[#1C1C1C]">
    <!-- Brand composition ribbon: 50/20/20/10 -->
    <div class="w-full h-2 flex">
      <div class="basis-[50%] bg-[#F5D146]" aria-hidden="true"></div>
      <div class="basis-[20%] bg-[#4FA07F]" aria-hidden="true"></div>
      <div class="basis-[20%] bg-[#6E63A6]" aria-hidden="true"></div>
      <div class="basis-[10%] bg-[#7A5B43]" aria-hidden="true"></div>
    </div>

    <!-- NEW: Slim sticky nav -->
    <nav class="sticky top-0 z-20 bg-white/80 backdrop-blur border-b border-black/10">
      <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 h-12 flex items-center justify-between">
        <Link
          href="/"
          class="inline-flex items-center gap-2 text-[#4FA07F] hover:text-[#3A7C63] hover:bg-[#EFFEFA] px-3 py-1.5 rounded-md text-sm font-medium transition"
          aria-label="Back to Landing Page"
        >
          <ArrowLeft class="w-4 h-4" />
          Home
        </Link>

        <!-- tiny brand crumb for context -->
        <span class="hidden sm:inline-flex items-center gap-2 text-xs text-gray-600">
          <span class="inline-flex h-6 w-6 items-center justify-center rounded-md bg-[#6E63A6] text-white font-bold">MB</span>
          About
        </span>
      </div>
    </nav>

    <section class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 py-10">
      <!-- Header / Title card -->
      <div
        class="rounded-2xl border border-black/10 bg-white/80 backdrop-blur-sm shadow-[0_10px_30px_rgba(0,0,0,0.06)] p-6 md:p-8 transition-all duration-300 ease-[cubic-bezier(.2,.8,.2,1)]"
      >
        <div class="flex items-center justify-between gap-4 flex-wrap">
          <div>
            <h1 class="text-3xl md:text-4xl font-semibold tracking-tight">
              About Bethany Memorial Park & Cemeteries
            </h1>
            <p class="mt-2 text-sm md:text-base text-black/70">
              <strong>Established:</strong> 2017 &nbsp;•&nbsp;
              <strong>Type:</strong> Garden-style memorial park
            </p>
          </div>

          <!-- (Optional) Logos slot -->
          <div class="flex items-center gap-3">
            <!-- MDC IT logo placeholder -->
            <div class="h-10 w-10 rounded-lg bg-[#6E63A6]/10 border border-[#6E63A6]/20 grid place-items-center text-xs font-medium text-[#6E63A6]">
              MDC
            </div>
            <!-- Bethany logo placeholder (replace src if you have an SVG) -->
            <div class="h-10 w-10 rounded-lg bg-[#4FA07F]/10 border border-[#4FA07F]/20 grid place-items-center text-xs font-medium text-[#4FA07F]">
              BM
            </div>
          </div>
        </div>

        <!-- FOI / Reading discretion notice -->
        <div
          class="mt-6 rounded-xl border border-black/10 bg-[#F5D146]/10 p-4 text-sm text-black/80"
        >
          Each item below opens as a section you may read or ignore—respecting your right to access
          information. Please read responsibly; the company isn’t liable for misunderstandings caused by
          not reading.
        </div>
      </div>

      <!-- Accordions -->
      <div class="mt-8 space-y-4">
        <!-- Tagline -->
        <section class="rounded-2xl border border-black/10 bg-white shadow-sm">
          <button
            class="w-full flex items-center justify-between px-4 md:px-6 py-4 md:py-5 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6E63A6] rounded-2xl"
            :aria-expanded="open.tagline"
            aria-controls="panel-tagline"
            @click="toggle('tagline')"
            @keydown="onKey($event, 'tagline')"
          >
            <div class="flex items-center gap-3">
              <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-[#4FA07F]/15 text-[#4FA07F]">i</span>
              <h2 class="text-lg md:text-xl font-semibold">Tagline</h2>
            </div>
            <Chevron :open="open.tagline" />
          </button>
          <Transition
            enter-active-class="transition-all duration-300 ease-[cubic-bezier(.2,.8,.2,1)]"
            enter-from-class="opacity-0 -translate-y-1"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition-all duration-200 ease-[cubic-bezier(.2,.8,.2,1)]"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 -translate-y-1"
          >
            <div v-show="open.tagline" id="panel-tagline" class="px-6 pb-6 prose prose-slate max-w-none">
              <blockquote>
                “A place to remember. A place to rest. A Caring and Responsible Eternal Service (CARES)”
              </blockquote>
            </div>
          </Transition>
        </section>

        <!-- History -->
        <section class="rounded-2xl border border-black/10 bg-white shadow-sm">
          <button
            class="w-full flex items-center justify-between px-4 md:px-6 py-4 md:py-5 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6E63A6] rounded-2xl"
            :aria-expanded="open.history"
            aria-controls="panel-history"
            @click="toggle('history')"
            @keydown="onKey($event, 'history')"
          >
            <div class="flex items-center gap-3">
              <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-[#6E63A6]/15 text-[#6E63A6]">H</span>
              <h2 class="text-lg md:text-xl font-semibold">History</h2>
            </div>
            <Chevron :open="open.history" />
          </button>
          <Transition
            enter-active-class="transition-all duration-300 ease-[cubic-bezier(.2,.8,.2,1)]"
            enter-from-class="opacity-0 -translate-y-1"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition-all duration-200 ease-[cubic-bezier(.2,.8,.2,1)]"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 -translate-y-1"
          >
            <div v-show="open.history" id="panel-history" class="px-6 pb-6 prose prose-slate max-w-none">
              <p>
                Bethany Memorial Park & Cemeteries opened in 2017 in response to the growing local demand
                for a serene, professionally managed resting place that blends contemporary memorial options
                with traditional values. Designed by landscape and memorial planners, the park offers
                accessible, low-maintenance plots and flexible memorial choices while preserving native
                greenery and encouraging visitation and reflection.
              </p>
            </div>
          </Transition>
        </section>

        <!-- Vision, Mission & Core Values -->
        <section class="rounded-2xl border border-black/10 bg-white shadow-sm">
          <button
            class="w-full flex items-center justify-between px-4 md:px-6 py-4 md:py-5 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6E63A6] rounded-2xl"
            :aria-expanded="open.vmv"
            aria-controls="panel-vmv"
            @click="toggle('vmv')"
            @keydown="onKey($event, 'vmv')"
          >
            <div class="flex items-center gap-3">
              <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-[#F5D146]/20 text-[#B38D00]">V</span>
              <h2 class="text-lg md:text-xl font-semibold">Vision, Mission & Core Values</h2>
            </div>
            <Chevron :open="open.vmv" />
          </button>
          <Transition
            enter-active-class="transition-all duration-300 ease-[cubic-bezier(.2,.8,.2,1)]"
            enter-from-class="opacity-0 -translate-y-1"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition-all duration-200 ease-[cubic-bezier(.2,.8,.2,1)]"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 -translate-y-1"
          >
            <div v-show="open.vmv" id="panel-vmv" class="px-6 pb-6 prose prose-slate max-w-none">
              <p><strong>Vision:</strong> To be a serene sanctuary where love, memory, and legacy are honored for generations to come.</p>
              <p><strong>Mission:</strong> To provide dignified, affordable, and respectful memorial services and permanent resting places that honor individuals and support families and the community during times of loss.</p>
              <p><strong>Core values:</strong> Compassion, dignity, integrity, stewardship, and community.</p>
            </div>
          </Transition>
        </section>

        <!-- Staff & Facilities -->
        <section class="rounded-2xl border border-black/10 bg-white shadow-sm">
          <button
            class="w-full flex items-center justify-between px-4 md:px-6 py-4 md:py-5 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6E63A6] rounded-2xl"
            :aria-expanded="open.staffFacilities"
            aria-controls="panel-staffFacilities"
            @click="toggle('staffFacilities')"
            @keydown="onKey($event, 'staffFacilities')"
          >
            <div class="flex items-center gap-3">
              <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-[#7A5B43]/15 text-[#7A5B43]">S</span>
              <h2 class="text-lg md:text-xl font-semibold">Staff & Facilities</h2>
            </div>
            <Chevron :open="open.staffFacilities" />
          </button>
          <Transition
            enter-active-class="transition-all duration-300 ease-[cubic-bezier(.2,.8,.2,1)]"
            enter-from-class="opacity-0 -translate-y-1"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition-all duration-200 ease-[cubic-bezier(.2,.8,.2,1)]"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 -translate-y-1"
          >
            <div v-show="open.staffFacilities" id="panel-staffFacilities" class="px-6 pb-6 prose prose-slate max-w-none">
              <ul>
                <li>Park-like landscaping: resilient trees, walking paths, and curated lawns.</li>
                <li>Multiple burial options: traditional gravesites, family lots, cremation gardens, columbarium niches, and mausoleum spaces.</li>
                <li>Chapel & visitation rooms: non-denominational chapel; special-use charges may apply for medium-large gatherings.</li>
                <li>Administration & care: on-site offices, groundskeeping team, and a 24/7 maintenance schedule.</li>
              </ul>
            </div>
          </Transition>
        </section>

        <!-- Community & Stewardship -->
        <section class="rounded-2xl border border-black/10 bg-white shadow-sm">
          <button
            class="w-full flex items-center justify-between px-4 md:px-6 py-4 md:py-5 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6E63A6] rounded-2xl"
            :aria-expanded="open.community"
            aria-controls="panel-community"
            @click="toggle('community')"
            @keydown="onKey($event, 'community')"
          >
            <div class="flex items-center gap-3">
              <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-[#4FA07F]/15 text-[#4FA07F]">C</span>
              <h2 class="text-lg md:text-xl font-semibold">Community & Stewardship</h2>
            </div>
            <Chevron :open="open.community" />
          </button>
          <Transition
            enter-active-class="transition-all duration-300 ease-[cubic-bezier(.2,.8,.2,1)]"
            enter-from-class="opacity-0 -translate-y-1"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition-all duration-200 ease-[cubic-bezier(.2,.8,.2,1)]"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 -translate-y-1"
          >
            <div v-show="open.community" id="panel-community" class="px-6 pb-6 prose prose-slate max-w-none">
              <p>
                We host remembrance services, seasonal memorial ceremonies, and educational outreach on end-of-life
                planning. We also support mental-health awareness by providing safe, quiet spaces for reflection and
                by listening with patience and compassion.
              </p>
              <blockquote>
                “Fear not, for I am with you… I will uphold you with my righteous right hand.” — Isaiah 41:10 (ESV)
              </blockquote>
            </div>
          </Transition>
        </section>

        <!-- Company Timeline -->
        <section class="rounded-2xl border border-black/10 bg-white shadow-sm">
          <button
            class="w-full flex items-center justify-between px-4 md:px-6 py-4 md:py-5 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6E63A6] rounded-2xl"
            :aria-expanded="open.timeline"
            aria-controls="panel-timeline"
            @click="toggle('timeline')"
            @keydown="onKey($event, 'timeline')"
          >
            <div class="flex items-center gap-3">
              <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-[#F5D146]/20 text-[#B38D00]">T</span>
              <h2 class="text-lg md:text-xl font-semibold">Company Timeline</h2>
            </div>
            <Chevron :open="open.timeline" />
          </button>
          <Transition
            enter-active-class="transition-all duration-300 ease-[cubic-bezier(.2,.8,.2,1)]"
            enter-from-class="opacity-0 -translate-y-1"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition-all duration-200 ease-[cubic-bezier(.2,.8,.2,1)]"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 -translate-y-1"
          >
            <div v-show="open.timeline" id="panel-timeline" class="px-6 pb-6 prose prose-slate max-w-none">
              <ul>
                <li><strong>2016:</strong> Planning and land acquisition; community consultations, benchmarking, design and purpose.</li>
                <li><strong>2017:</strong> Official opening; first interment and inaugural dedication ceremony.</li>
                <li><strong>2018–2020:</strong> Expansion of blocks for sale gardens; building customer networks.</li>
                <li><strong>2021–present:</strong> Strengthening community programs and regular maintenance, sustaining leadership in the town.</li>
              </ul>
            </div>
          </Transition>
        </section>

        <!-- Developers & MemoraBeth -->
        <section class="rounded-2xl border border-black/10 bg-white shadow-sm">
          <button
            class="w-full flex items-center justify-between px-4 md:px-6 py-4 md:py-5 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6E63A6] rounded-2xl"
            :aria-expanded="open.devs"
            aria-controls="panel-devs"
            @click="toggle('devs')"
            @keydown="onKey($event, 'devs')"
          >
            <div class="flex items-center gap-3">
              <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-black/5 text-black/70">D</span>
              <h2 class="text-lg md:text-xl font-semibold">Developers & MemoraBeth</h2>
            </div>
            <Chevron :open="open.devs" />
          </button>
          <Transition
            enter-active-class="transition-all duration-300 ease-[cubic-bezier(.2,.8,.2,1)]"
            enter-from-class="opacity-0 -translate-y-1"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition-all duration-200 ease-[cubic-bezier(.2,.8,.2,1)]"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 -translate-y-1"
          >
            <div v-show="open.devs" id="panel-devs" class="px-6 pb-6 prose prose-slate max-w-none">
              <p>
                Include your school name, full names, roles, contact information, and photos. Share your story—the hows,
                whys, constraints, struggles, and resolutions that made MemoraBeth possible. Acknowledge your professors,
                parents, and loved ones, and give thanks to God for guidance throughout.
              </p>
            </div>
          </Transition>
        </section>
      </div>
    </section>
  </div>
</template>

<!-- Inline utility component (chevron) -->
<script>
export default {
  components: {
    Chevron: {
      props: { open: { type: Boolean, default: false } },
      template: `
        <svg :class="['h-5 w-5 transition-transform duration-200', open ? 'rotate-180' : 'rotate-0']"
             viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
          <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 10.94l3.71-3.71a.75.75 0 111.08 1.04l-4.25 4.25a.75.75 0 01-1.06 0L5.21 8.27a.75.75 0 01.02-1.06z" clip-rule="evenodd"/>
        </svg>
      `
    }
  }
}
</script>

<style>
@media (prefers-reduced-motion: reduce) {
  .transition-all, .transition-transform, .duration-200, .duration-300 {
    transition: none !important;
  }
}
</style>
