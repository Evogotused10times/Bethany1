<script setup>
import { ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import {
  ArrowRight, LogIn, MapPin, ShieldCheck, CalendarCheck, FileText,
  Flower2, Landmark, Trees, Bone, Info
} from 'lucide-vue-next'

const navOpen = ref(false)
const toggleNav = () => (navOpen.value = !navOpen.value)
const closeNav = () => (navOpen.value = false)

const bgImages = ref([
  '/images/entrance.JPG',
  '/images/chapel.JPG',
  '/images/office.JPG',
  '/images/mound.JPG',
  '/images/facade.JPG',
  '/images/tree.JPG',
])

const LOGO = '/images/Bethany Logo.png'
// Brand hexes
// Mint: #EFFEFA | Light Mint: #F7FCF9 | Green: #4FA07F | Purple: #6E63A6 | Yellow: #F5D146 | Brown: #7A5B43 | Ink: #1C1C1C
</script>

<template>
  <div class="relative min-h-screen bg-white text-[#1C1C1C] overflow-x-hidden">
    <!-- Site-wide soft mint wash -->
    <div class="fixed inset-0 -z-20" style="background:linear-gradient(180deg,#F7FCF9 0%,#FFFFFF 42%,#F7FCF9 100%)"></div>

    <!-- INLINE BRAND BACKDROP -->
    <div class="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
      <div class="absolute inset-0 opacity-20"
           style="background:conic-gradient(from 0deg,#F5D146 0 180deg,#4FA07F 180deg 252deg,#6E63A6 252deg 324deg,#7A5B43 324deg 360deg);filter:saturate(1.02) contrast(1.02)" />
      <div class="absolute inset-0"
           style="background:radial-gradient(60% 55% at 50% 40%,rgba(255,255,255,.9) 0%,rgba(255,255,255,.65) 46%,rgba(255,255,255,.15) 78%,rgba(255,255,255,0) 100%)" />
      <div class="absolute inset-0 opacity-[0.04] mix-blend-multiply" aria-hidden="true">
        <svg xmlns="http://www.w3.org/2000/svg" width="100%" height="100%">
          <filter id="mb-grain" x="-20%" y="-20%" width="140%" height="140%"><feTurbulence type="fractalNoise" baseFrequency="0.8" numOctaves="2" stitchTiles="stitch"/><feColorMatrix type="saturate" values="0"/><feComponentTransfer><feFuncA type="table" tableValues="0 0 0 .07 .12 .07 0 0"/></feComponentTransfer></filter>
          <rect width="100%" height="100%" filter="url(#mb-grain)"/>
        </svg>
      </div>
    </div>

    <!-- Top accent bars (lightened) -->
    <div class="pointer-events-none fixed top-0 left-0 right-0 -z-10">
      <div class="w-full h-1.5 flex">
        <div class="basis-[50%]" style="background:#F5D146"></div>
        <div class="basis-[20%]" style="background:#4FA07F"></div>
        <div class="basis-[20%]" style="background:#6E63A6"></div>
        <div class="basis-[10%]" style="background:#7A5B43"></div>
      </div>
    </div>

    <!-- NAV -->
    <header class="sticky top-0 z-30 backdrop-blur bg-white/85 border-b border-[rgba(79,160,127,0.25)] shadow-[0_1px_0_0_rgba(79,160,127,.06)]">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
        <div class="flex items-center gap-3">
          <button
            class="md:hidden inline-flex items-center justify-center rounded-md p-2 hover:bg-[#EFFEFA] focus:outline-none focus:ring"
            @click="toggleNav" aria-label="Toggle navigation">
            <svg v-if="!navOpen" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
            <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor"><path d="M6 18L18 6M6 6l12 12"/></svg>
          </button>
          <img
            :src="LOGO"
            alt="MemoraBeth"
            class="h-9 w-9 rounded-lg ring-2 ring-[#4FA07F]/40 shadow-sm object-contain bg-white"
            width="36" height="36" loading="eager" decoding="async"
          />
          <span class="text-xl font-extrabold tracking-tight">
   <span class="text-[#6E63A6]">Memora</span><span class="mint-gradient">Beth</span>
 </span>
        </div>

        <nav class="hidden md:flex items-center gap-6 text-sm">
          <a href="#features" class="hover:text-[#4FA07F]">Features</a>
          <a href="#brochure" class="hover:text-[#4FA07F]">Brochure</a>
          <a href="#how" class="hover:text-[#4FA07F]">How it works</a>
          <a href="#contact" class="hover:text-[#4FA07F]">Contact</a>
        </nav>

        <div class="hidden sm:flex items-center gap-2">
          <Link :href="route('login')"
                class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-[#6E63A6] text-[#6E63A6] font-medium hover:bg-[#EFFEFA] transition">
            <LogIn class="w-4 h-4" /> Admin
          </Link>
          <Link :href="route('apply.create')"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#F5D146] text-[#1C1C1C] font-semibold hover:brightness-95 transition">
            Apply Now <ArrowRight class="w-4 h-4" />
          </Link>
        </div>
      </div>

      <!-- Mobile drawer -->
      <transition enter-active-class="duration-200 ease-out" enter-from-class="opacity-0 -translate-y-2"
                  enter-to-class="opacity-100 translate-y-0" leave-active-class="duration-150 ease-in"
                  leave-from-class="opacity-100" leave-to-class="opacity-0 -translate-y-2">
        <div v-if="navOpen" class="md:hidden border-t bg-white/95 backdrop-blur">
          <div class="mx-auto max-w-7xl px-4 sm:px-6 py-3 grid gap-2 text-sm">
            <a href="#features" class="py-1 hover:text-[#4FA07F]" @click="closeNav">Features</a>
            <a href="#brochure" class="py-1 hover:text-[#4FA07F]" @click="closeNav">Brochure</a>
            <a href="#how" class="py-1 hover:text-[#4FA07F]" @click="closeNav">How it works</a>
            <a href="#contact" class="py-1 hover:text-[#4FA07F]" @click="closeNav">Contact</a>
            <div class="flex gap-2 pt-2">
              <Link :href="route('login')" class="flex-1 px-3 py-2 rounded-lg bg-[#F7FCF9] text-center hover:bg-[#EFFEFA]" @click="closeNav">Admin</Link>
              <Link :href="route('apply.create')" class="flex-1 px-3 py-2 rounded-lg bg-[#F5D146] text-[#1C1C1C] text-center hover:brightness-95" @click="closeNav">Apply Now</Link>
            </div>
          </div>
        </div>
      </transition>
    </header>

    <!-- HERO -->
    <section class="relative">
      <!-- Scrolling background: ONE ROW -->
      <div class="absolute inset-0 overflow-hidden" aria-hidden="true">
        <div class="bg-row bg-row-hero">
          <div class="bg-track">
            <figure v-for="(src, i) in bgImages" :key="'r1a'+i" class="bg-item">
              <img :src="src" alt="" loading="eager" />
            </figure>
            <figure v-for="(src, i) in bgImages" :key="'r1b'+i" class="bg-item">
              <img :src="src" alt="" loading="eager" />
            </figure>
          </div>
        </div>

        <!-- Readability overlay (brighter + mint) -->
        <div class="absolute inset-0 pointer-events-none"
          style="background:
            radial-gradient(60% 50% at 30% 42%, rgba(255,255,255,.78) 0%, rgba(255,255,255,.52) 48%, rgba(255,255,255,.12) 78%, rgba(255,255,255,.08) 100%),
            linear-gradient(90deg, rgba(79,160,127,.12), rgba(79,160,127,.10));">
        </div>

        <!-- Angled light-mint slices -->
        <div class="accent-slice slice-1" aria-hidden="true"></div>
        <div class="accent-slice slice-2" aria-hidden="true"></div>
      </div>

      <!-- Foreground content -->
      <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-16 lg:py-20 grid lg:grid-cols-2 gap-10 items-center">
        <div>
          <h1 class="text-4xl sm:text-5xl font-extrabold tracking-tight">
            <span class="text-[#6E63A6]">Caring, organized,</span>
            <span class="block mint-gradient">and dignified</span>
          </h1>
          <p class="mt-4 text-lg text-gray-800 leading-relaxed">
            A modern platform for managing <span class="font-semibold text-[#4FA07F]">burial services</span> at
            <span class="font-medium">Bethany Memorial Park, Tubigon</span>.
            Reserve lots, submit applications, and receive timely updates — all in one place.
          </p>

          <div class="mt-8 flex flex-col sm:flex-row gap-3">
            <Link :href="route('apply.create')"
                  class="inline-flex items-center justify-center gap-2 px-6 py-3 bg-[#F5D146] text-[#1C1C1C] text-base font-semibold rounded-xl shadow hover:brightness-95 transition cta-glow">
              Apply for Burial Services
              <ArrowRight class="w-5 h-5" />
            </Link>
            <a href="/map"
               class="inline-flex items-center justify-center gap-2 px-6 py-3 border border-[#4FA07F] text-[#4FA07F] rounded-xl hover:bg-[#EFFEFA] transition">
              <MapPin class="w-5 h-5" /> View Park Map
            </a>
          </div>

          <p class="mt-4 text-sm text-gray-700 flex items-center gap-2">
            <Info class="w-4 h-4 text-[#4FA07F]" />
            Need help? Call <a href="tel:+639000000000" class="text-[#4FA07F] font-medium hover:underline">+63 900 000 0000</a>
          </p>
        </div>

        <!-- Visual / Stats -->
        <div class="grid gap-4 sm:grid-cols-2">
          <div class="rounded-2xl bg-white/92 backdrop-blur shadow-sm border border-[rgba(79,160,127,0.28)] p-5 card-accent mint-soft">
            <div class="flex items-center gap-3">
              <ShieldCheck class="w-6 h-6 text-[#4FA07F]" />
              <h3 class="font-semibold">Secure & Reliable</h3>
            </div>
            <p class="mt-2 text-sm text-gray-700">
              Your information is handled with care. Staff-only admin ensures accuracy and privacy.
            </p>
          </div>
          <div class="rounded-2xl bg-white/92 backdrop-blur shadow-sm border border-[rgba(79,160,127,0.28)] p-5 card-accent mint-soft">
            <div class="flex items-center gap-3">
              <CalendarCheck class="w-6 h-6 text-[#7A5B43]" />
              <h3 class="font-semibold">Guided Scheduling</h3>
            </div>
            <p class="mt-2 text-sm text-gray-700">
              Coordinate interments and rites with our team for smooth arrangements.
            </p>
          </div>
          <div class="col-span-2 rounded-2xl bg-gradient-to-r from-[#F5D146] via-[#EFFEFA] to-[#6E63A6] text-[#1C1C1C] p-6 card-accent tilt--1">
            <p class="text-sm/none opacity-90">This week</p>
            <p class="mt-1 text-3xl font-extrabold">___ applications</p>
            <p class="opacity-90">and ___ reservations in progress</p>
          </div>
        </div>
      </div>
    </section>

    <!-- FOI ACTIONS -->
    <section class="py-8 -mt-6">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="rounded-2xl border border-[rgba(79,160,127,0.20)] bg-[#F7FCF9]/90 backdrop-blur p-5 shadow-[0_1px_0_0_rgba(79,160,127,.06)]">
          <p class="text-xs text-gray-600">
            Each item is an active button users can open or ignore (FOI). Please read responsibly.
          </p>
          <div class="mt-4 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
            <Link href="/about" class="group rounded-xl border border-[rgba(79,160,127,0.28)] bg-white p-4 hover:bg-[#EFFEFA] transition">
              <div class="font-semibold">About Us</div>
              <div class="text-xs text-[#4FA07F] group-hover:underline">Open</div>
            </Link>
            <Link href="/legal" class="group rounded-xl border border-[rgba(79,160,127,0.28)] bg-white p-4 hover:bg-[#EFFEFA] transition">
              <div class="font-semibold">Philippine Law</div>
              <div class="text-xs text-[#4FA07F] group-hover:underline">Open</div>
            </Link>
            <Link href="/announcements" class="group rounded-xl border border-[rgba(79,160,127,0.28)] bg-white p-4 hover:bg-[#EFFEFA] transition">
              <div class="font-semibold">Announcements</div>
              <div class="text-xs text-[#4FA07F] group-hover:underline">Open</div>
            </Link>
            <Link href="/careers" class="group rounded-xl border border-[rgba(79,160,127,0.28)] bg-white p-4 hover:bg-[#EFFEFA] transition">
              <div class="font-semibold">Careers</div>
              <div class="text-xs text-[#4FA07F] group-hover:underline">Open</div>
            </Link>
            <a href="/map" class="group rounded-xl border border-[rgba(79,160,127,0.28)] bg-white p-4 hover:bg-[#EFFEFA] transition">
              <div class="font-semibold">Park Map</div>
              <div class="text-xs text-[#4FA07F] group-hover:underline">Open</div>
            </a>
          </div>
        </div>
      </div>
    </section>

    <!-- FEATURES -->
    <section id="features" class="py-14 border-y border-[rgba(79,160,127,0.22)] bg-[#F7FCF9]">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <h2 class="text-2xl font-bold text-[#4FA07F]">What you can do</h2>
        <div class="mt-8 grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
          <div class="p-5 rounded-xl border border-[rgba(79,160,127,0.28)] bg-white hover:bg-[#EFFEFA] transition">
            <FileText class="w-6 h-6 text-[#4FA07F]" />
            <h3 class="mt-3 font-semibold">Customer Applications</h3>
            <p class="text-sm text-gray-700 mt-1">Submit details and receive confirmation via email.</p>
          </div>
          <div class="p-5 rounded-xl border border-[rgba(79,160,127,0.28)] bg-white hover:bg-[#EFFEFA] transition">
            <CalendarCheck class="w-6 h-6 text-[#7A5B43]" />
            <h3 class="mt-3 font-semibold">Interment Bookings</h3>
            <p class="text-sm text-gray-700 mt-1">Coordinate schedules and rites with our staff.</p>
          </div>
          <div class="p-5 rounded-xl border border-[rgba(79,160,127,0.28)] bg-white hover:bg-[#EFFEFA] transition">
            <MapPin class="w-6 h-6 text-[#4FA07F]" />
            <h3 class="mt-3 font-semibold">Lot Map (per lot)</h3>
            <p class="text-sm text-gray-700 mt-1">View lot status: vacant, reserved, or occupied.</p>
          </div>
          <div class="p-5 rounded-xl border border-[rgba(79,160,127,0.28)] bg-white hover:bg-[#EFFEFA] transition">
            <ShieldCheck class="w-6 h-6 text-[#4FA07F]" />
            <h3 class="mt-3 font-semibold">Admin Workflow</h3>
            <p class="text-sm text-gray-700 mt-1">Staff-only approvals keep records accurate.</p>
          </div>
        </div>
      </div>
    </section>

    <!-- BROCHURE -->
    <section id="brochure" class="py-14 bg-gradient-to-b from-[#F7FCF9] to-[#EFFEFA]">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex items-end justify-between">
          <h2 class="text-2xl font-bold text-[#4FA07F]">Brochure</h2>
          <a href="/brochure" class="text-sm text-[#4FA07F] hover:underline">View full brochure →</a>
        </div>

        <div class="mt-8 grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
          <article class="group rounded-2xl border border-[rgba(79,160,127,0.24)] bg-white p-5 hover:bg-[#EFFEFA] transition">
            <div class="h-28 rounded-xl bg-gradient-to-br from-[#EFFEFA] to-white flex items-center justify-center">
              <Landmark class="w-10 h-10 text-[#4FA07F]" />
            </div>
            <h3 class="mt-4 font-semibold">Mausoleum</h3>
            <p class="text-sm text-gray-700 mt-1">Family mausoleums with premium locations.</p>
            <a href="/brochure?type=mausoleum" class="mt-3 inline-flex items-center gap-2 text-[#4FA07F] text-sm hover:underline">
              Learn more <ArrowRight class="w-4 h-4" />
            </a>
          </article>

          <article class="group rounded-2xl border border-[rgba(79,160,127,0.24)] bg-white p-5 hover:bg-[#EFFEFA] transition">
            <div class="h-28 rounded-xl bg-gradient-to-br from-[#F7FCF9] to-white flex items-center justify-center">
              <Trees class="w-10 h-10 text-[#7A5B43]" />
            </div>
            <h3 class="mt-4 font-semibold">Garden Lot</h3>
            <p class="text-sm text-gray-700 mt-1">Serene, landscaped areas near walks and trees.</p>
            <a href="/brochure?type=garden" class="mt-3 inline-flex items-center gap-2 text-[#4FA07F] text-sm hover:underline">
              Learn more <ArrowRight class="w-4 h-4" />
            </a>
          </article>

          <article class="group rounded-2xl border border-[rgba(79,160,127,0.24)] bg-white p-5 hover:bg-[#EFFEFA] transition">
            <div class="h-28 rounded-xl bg-gradient-to-br from-[#EFFEFA] to-white flex items-center justify-center">
              <Flower2 class="w-10 h-10 text-[#4FA07F]" />
            </div>
            <h3 class="mt-4 font-semibold">Lawn Lot</h3>
            <p class="text-sm text-gray-700 mt-1">Simple, dignified, staff-assigned placement.</p>
            <a href="/brochure?type=lawn" class="mt-3 inline-flex items-center gap-2 text-[#4FA07F] text-sm hover:underline">
              Learn more <ArrowRight class="w-4 h-4" />
            </a>
          </article>

          <article class="group rounded-2xl border border-[rgba(79,160,127,0.24)] bg-white p-5 hover:bg-[#EFFEFA] transition">
            <div class="h-28 rounded-xl bg-gradient-to-br from-[#F7FCF9] to-white flex items-center justify-center">
              <Bone class="w-10 h-10 text-[#4FA07F]" />
            </div>
            <h3 class="mt-4 font-semibold">Ossuary</h3>
            <p class="text-sm text-gray-700 mt-1">Compact memorial options for families.</p>
            <a href="/brochure?type=ossuary" class="mt-3 inline-flex items-center gap-2 text-[#4FA07F] text-sm hover:underline">
              Learn more <ArrowRight class="w-4 h-4" />
            </a>
          </article>
        </div>
      </div>
    </section>

    <!-- HOW IT WORKS -->
    <section id="how" class="py-14 bg-[#F7FCF9]">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <h2 class="text-2xl font-bold text-[#4FA07F]">How it works</h2>
        <ol class="mt-8 grid gap-6 sm:grid-cols-3">
          <li class="p-5 rounded-xl border border-[rgba(79,160,127,0.24)] bg-white">
            <span class="text-xs font-semibold text-[#4FA07F]">STEP 1</span>
            <h3 class="mt-1 font-semibold">Submit application</h3>
            <p class="text-sm text-gray-700 mt-1">Fill out the online form with contact and service details.</p>
          </li>
          <li class="p-5 rounded-xl border border-[rgba(79,160,127,0.24)] bg-white">
            <span class="text-xs font-semibold text-[#4FA07F]">STEP 2</span>
            <h3 class="mt-1 font-semibold">Staff review & guidance</h3>
            <p class="text-sm text-gray-700 mt-1">We’ll confirm details and guide you on rites and scheduling.</p>
          </li>
          <li class="p-5 rounded-xl border border-[rgba(79,160,127,0.24)] bg-white">
            <span class="text-xs font-semibold text-[#4FA07F]">STEP 3</span>
            <h3 class="mt-1 font-semibold">Approval & updates</h3>
            <p class="text-sm text-gray-700 mt-1">Receive status updates and confirmations via email/SMS.</p>
          </li>
        </ol>
      </div>
    </section>

    <!-- CTA -->
    <section class="py-14">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="rounded-2xl bg-gradient-to-r from-[#F5D146] via-[#EFFEFA] to-[#6E63A6] p-8 text-[#1C1C1C] flex flex-col md:flex-row items-center justify-between gap-4">
          <div>
            <h3 class="text-2xl font-extrabold">Start your application today</h3>
            <p class="opacity-90">Fast, guided, and respectful — we’re here to help.</p>
          </div>
          <Link :href="route('apply.create')"
                class="inline-flex items-center gap-2 bg-white text-[#4FA07F] font-semibold px-5 py-3 rounded-xl border border-[#4FA07F] hover:bg-[#EFFEFA] transition">
            Apply Now <ArrowRight class="w-5 h-5" />
          </Link>
        </div>
      </div>
    </section>

    <!-- FOOTER -->
    <footer id="contact" class="border-t border-[rgba(79,160,127,0.20)] bg-white">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10 grid sm:grid-cols-2 lg:grid-cols-4 gap-8 text-sm">
        <div>
          <div class="flex items-center gap-2 mb-2">
            <img :src="LOGO" alt="MemoraBeth" class="h-8 w-8 rounded-lg object-contain bg-white ring-1 ring-[#4FA07F]/30" width="32" height="32" />
            <span class="font-bold text-[#6E63A6]">MemoraBeth</span>
          </div>
          <p class="text-gray-700">Bethany Memorial Park, Tubigon, Bohol</p>
          <p class="mt-2">
            <a href="tel:+639000000000" class="text-[#4FA07F] hover:underline">+63 900 000 0000</a><br/>
            <a href="mailto:info@memorabeth.ph" class="text-[#4FA07F] hover:underline">info@memorabeth.ph</a>
          </p>
        </div>

        <div>
          <h4 class="font-semibold text-[#4FA07F]">Hours</h4>
          <ul class="mt-2 text-gray-700">
            <li>Mon–Sat: 8:00 AM – 5:00 PM</li>
            <li>Sun & Holidays: By appointment</li>
          </ul>
        </div>

        <div>
          <h4 class="font-semibold text-[#4FA07F]">Quick links</h4>
          <ul class="mt-2 space-y-1">
            <li><Link :href="route('apply.create')" class="hover:underline text-[#4FA07F]">Apply for Services</Link></li>
            <li><a href="/brochure" class="hover:underline text-[#4FA07F]">Brochure</a></li>
            <li><a href="/map" class="hover:underline text-[#4FA07F]">Park Map</a></li>
          </ul>
        </div>

        <div>
          <h4 class="font-semibold text-[#4FA07F]">Admin</h4>
          <p class="mt-2 text-gray-700">Staff access only</p>
          <Link :href="route('login')" class="inline-flex items-center gap-2 mt-2 px-3 py-2 rounded-lg border border-[#4FA07F] text-[#4FA07F] hover:bg-[#EFFEFA] transition">
            <LogIn class="w-4 h-4" /> Login
          </Link>
        </div>
      </div>

      <div class="border-t border-[rgba(79,160,127,0.20)] py-4 text-center text-xs text-gray-600">
        © {{ new Date().getFullYear() }} MemoraBeth · All rights reserved · <a href="/privacy" class="hover:underline">Privacy</a> · <a href="/terms" class="hover:underline">Terms</a>
      </div>
    </footer>
  </div>
</template>

<style scoped>
@media (prefers-color-scheme: dark) { .opacity-20 { opacity: .16 !important; } }

/* ONE row, bigger, clearer */
.bg-row {
  position: absolute; left: 0; right: 0;
  display: flex; align-items: center;
  pointer-events: none;
  opacity: .82;
  filter: saturate(1.08) contrast(1.05) brightness(1.04);
}
.bg-row-hero { top: 6%; height: 88%; }

/* Track scrolls continuously; duplicate content for a seamless loop */
.bg-track {
  --speed: 38s;
  display: flex; gap: 2rem;
  min-width: 200%;
  animation: scroll-x var(--speed) linear infinite;
  will-change: transform;
}

/* Each item is a responsive block; images cover fully */
.bg-item {
  position: relative;
  flex: 0 0 auto;
  width: 46vw; height: 100%;
  border-radius: 1rem; overflow: hidden;
  box-shadow: 0 14px 28px rgba(0,0,0,.10);
  isolation: isolate;
  -webkit-mask-image: linear-gradient( to right, transparent 0%, black 6%, black 94%, transparent 100% );
          mask-image: linear-gradient( to right, transparent 0%, black 6%, black 94%, transparent 100% );
}
/* Soft mint vignette over each carousel image (lighter) */
.bg-item::after {
  content: ""; position: absolute; inset: 0;
  background:
    radial-gradient(120% 80% at 10% 50%, rgba(79,160,127,.10), transparent 55%),
    radial-gradient(120% 80% at 90% 50%, rgba(79,160,127,.08), transparent 60%),
    linear-gradient(180deg, rgba(239,254,250,.12), rgba(239,254,250,0));
  pointer-events: none;
}
.bg-item img {
  width: 100%; height: 100%;
  object-fit: cover; object-position: center;
  display: block; transform: translateZ(0) scale(1.03);
  image-rendering: auto;
}

/* Keyframes */
@keyframes scroll-x { from { transform: translateX(0) } to { transform: translateX(-50%) } }

/* Reduced motion */
@media (prefers-reduced-motion: reduce) {
  .bg-track { animation: none; transform: translateX(-25%) }
  .bg-row   { opacity: .50 }
}

/* Responsive tuning */
@media (max-width: 1280px) { .bg-item { width: 52vw } }
@media (max-width: 1024px) { .bg-item { width: 60vw } .bg-row-hero { height: 78% } }
@media (max-width: 640px)  { .bg-item { width: 88vw; border-radius: .875rem } .bg-row-hero { height: 72%; top: 6% } }

/* Angled mint slices across hero (lighter & brighter) */
.accent-slice {
  position: absolute; inset: -10% -10% auto -10%; height: 38%;
  pointer-events: none; mix-blend-mode: screen;
  opacity: .28;
  background: linear-gradient(to right, rgba(239,254,250,0), rgba(239,254,250,.85), rgba(239,254,250,0));
  filter: blur(2px) saturate(1.05);
}
.slice-1 { top: 10%; transform: rotate(10deg); }
.slice-2 { top: 54%; transform: rotate(-7deg); opacity: .22; }

/* Card accent & soft mint fill */
.card-accent { position: relative; }
.card-accent::before {
  content: ""; position: absolute; top: -1px; left: 10px; right: 10px; height: 3px;
  background: linear-gradient(90deg, rgba(79,160,127,0), rgba(79,160,127,.55), rgba(79,160,127,0));
  transform: rotate(.6deg); border-radius: 999px;
}
.mint-soft { background-image: linear-gradient(180deg,#FFFFFF 0%,#F7FCF9 100%); }

/* Gentle tilt utilities */
.tilt--1 { transform: rotate(-.35deg); }
.tilt-1  { transform: rotate(.35deg); }

/* CTA glow */
.cta-glow { box-shadow: 0 0 0 0 rgba(79,160,127,0); transition: box-shadow .2s ease, filter .2s ease; }
.cta-glow:hover { box-shadow: 0 12px 28px rgba(79,160,127,.18); filter: saturate(1.05); }

/* Brand text mint gradient */
.mint-gradient {
  background: linear-gradient(90deg,#4FA07F 0%, #73C5A2 60%, #6E63A6 100%);
  -webkit-background-clip: text; background-clip: text; color: transparent;
}
</style>
