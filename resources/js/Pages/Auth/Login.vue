<script setup>
import { ref, computed } from 'vue'
import { useForm, Link } from '@inertiajs/vue3'
import { Mail, Lock, LogIn, Eye, EyeOff } from 'lucide-vue-next'

const form = useForm({ email: '', password: '' })
const submit = () => form.post(route('login'))

const showPwd = ref(false)
const emailErr = computed(() => !!form.errors.email)
const passErr  = computed(() => !!form.errors.password)

// Point this to your icon-only logo (SVG or PNG)
const LOGO_URL = '/images/Bethany Logo.png'
</script>

<template>
  <div class="relative min-h-screen text-[#1C1C1C] overflow-hidden">
    <!-- Soft mint site wash -->
    <div class="fixed inset-0 -z-20" style="background:linear-gradient(180deg,#F7FCF9 0%,#FFFFFF 42%,#F7FCF9 100%)"></div>

    <!-- Brand backdrop with exact 50/20/20/10 composition -->
    <div class="pointer-events-none fixed inset-0 -z-10">
      <div class="absolute inset-0 opacity-20"
           style="background:conic-gradient(from 0deg,#F5D146 0 180deg,#4FA07F 180deg 252deg,#6E63A6 252deg 324deg,#7A5B43 324deg 360deg);filter:saturate(1.02) contrast(1.02);" />
      <div class="absolute inset-0" style="background:
        radial-gradient(60% 55% at 50% 40%,rgba(255,255,255,.92) 0%,rgba(255,255,255,.68) 46%,rgba(255,255,255,.18) 78%,rgba(255,255,255,0) 100%)" />
    </div>

    <!-- Top ribbon -->
    <div class="fixed top-0 left-0 right-0 -z-10 pointer-events-none">
      <div class="h-1.5 w-full flex">
        <div class="basis-[50%]" style="background:#F5D146"></div>
        <div class="basis-[20%]" style="background:#4FA07F"></div>
        <div class="basis-[20%]" style="background:#6E63A6"></div>
        <div class="basis-[10%]" style="background:#7A5B43"></div>
      </div>
    </div>

    <!-- Angled mint slices -->
    <div class="pointer-events-none absolute -z-10 inset-x-0 top-24">
      <div class="mx-auto max-w-7xl relative">
        <div class="absolute -left-24 right-0 h-28 rotate-[8deg] opacity-25"
             style="background:linear-gradient(90deg,rgba(239,254,250,0),rgba(239,254,250,.9),rgba(239,254,250,0))"></div>
        <div class="absolute left-0 -right-24 top-24 h-24 -rotate-[6deg] opacity-20"
             style="background:linear-gradient(90deg,rgba(239,254,250,0),rgba(239,254,250,.85),rgba(239,254,250,0))"></div>
      </div>
    </div>

    <!-- Grid layout -->
    <div class="mx-auto max-w-7xl px-6 lg:px-8 py-12 lg:py-20 grid lg:grid-cols-12 gap-10 items-center">
      <!-- LEFT: Brand panel -->
      <section class="lg:col-span-6">
        <div class="max-w-xl">
          <div class="inline-flex items-center gap-4 mb-6">
            <!-- BIGGER logo -->
            <img
              :src="LOGO_URL"
              alt="MemoraBeth logo"
              class="shrink-0 aspect-square h-16 w-16 sm:h-20 sm:w-20 md:h-24 md:w-24
                     rounded-2xl bg-white p-2 ring-2 ring-[#4FA07F]/40 shadow-sm object-contain"
            />
            <span class="text-3xl sm:text-4xl font-extrabold tracking-tight">
              <span class="text-[#6E63A6]">Memora</span>
              <span class="bg-gradient-to-r from-[#4FA07F] via-[#73C5A2] to-[#6E63A6] bg-clip-text text-transparent">Beth</span>
            </span>
          </div>

          <h1 class="text-4xl sm:text-5xl font-extrabold leading-tight">
            A Caring, Organized &amp; <span class="text-[#4FA07F]">Dignified</span> Experience
          </h1>
          <p class="mt-4 text-lg text-gray-700">
            “A place to remember. A place to rest.”
            Administrator portal for Bethany Memorial Park, Tubigon.
          </p>
        </div>
      </section>

      <!-- RIGHT: Login card -->
      <section class="lg:col-span-6 flex lg:justify-end">
        <div class="w-full max-w-md rounded-2xl border border-[rgba(79,160,127,0.28)] bg-white/90 backdrop-blur-md shadow-xl p-8 relative overflow-hidden">
          <div class="absolute left-6 right-6 -top-[1px] h-[3px] rounded-full"
               style="background:linear-gradient(90deg,rgba(79,160,127,0),rgba(79,160,127,.6),rgba(79,160,127,0))"></div>

          <!-- Card header with medium logo -->
          <div class="mb-6 flex items-center gap-3">
            <img :src="LOGO_URL" alt="" class="shrink-0 aspect-square h-8 w-8 sm:h-9 sm:w-9 object-contain" />
            <div>
              <h2 class="text-2xl font-bold tracking-tight">Admin Login</h2>
              <p class="text-sm text-gray-600 -mt-0.5">Staff-only secure access</p>
            </div>
          </div>

          <!-- Form -->
          <form @submit.prevent="submit" class="space-y-5">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
              <div class="relative">
                <Mail class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2" :class="[emailErr ? 'text-red-500' : 'text-gray-400']" />
                <input
                  v-model="form.email" type="email" autocomplete="username" placeholder="admin@example.com"
                  :aria-invalid="emailErr"
                  class="w-full pl-9 pr-3 py-2.5 rounded-lg text-sm transition
                         border focus:outline-none [--mint:#4FA07F]
                         border-gray-300 focus:ring-2 focus:ring-[color:var(--mint)] focus:border-[color:var(--mint)]
                         data-[error=true]:border-red-400"
                  :data-error="emailErr"
                />
              </div>
              <p v-if="form.errors.email" class="text-red-500 text-sm mt-1">{{ form.errors.email }}</p>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
              <div class="relative">
                <Lock class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2" :class="[passErr ? 'text-red-500' : 'text-gray-400']" />
                <input
                  v-model="form.password" :type="showPwd ? 'text' : 'password'" autocomplete="current-password" placeholder="••••••••"
                  :aria-invalid="passErr"
                  class="w-full pl-9 pr-10 py-2.5 rounded-lg text-sm transition
                         border focus:outline-none [--mint:#4FA07F]
                         border-gray-300 focus:ring-2 focus:ring-[color:var(--mint)] focus:border-[color:var(--mint)]
                         data-[error=true]:border-red-400"
                  :data-error="passErr"
                />
                <button type="button"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 rounded-md text-gray-400 hover:text-[#4FA07F] hover:bg-[#EFFEFA] transition"
                        @click="showPwd = !showPwd"
                        :aria-label="showPwd ? 'Hide password' : 'Show password'">
                  <EyeOff v-if="showPwd" class="w-4 h-4" />
                  <Eye v-else class="w-4 h-4" />
                </button>
              </div>
              <p v-if="form.errors.password" class="text-red-500 text-sm mt-1">{{ form.errors.password }}</p>
            </div>

            <button type="submit" :disabled="form.processing"
                    class="w-full inline-flex items-center justify-center gap-2 rounded-xl
                           bg-[#F5D146] text-[#1C1C1C] font-semibold py-2.5
                           hover:brightness-95 transition
                           disabled:opacity-60 disabled:cursor-not-allowed shadow-[0_8px_24px_rgba(79,160,127,.15)]">
              <LogIn class="w-5 h-5" />
              <span v-if="!form.processing">Log in</span>
              <span v-else>Signing in…</span>
            </button>
          </form>

          <div class="mt-8 text-center space-y-2">
            <Link href="/" class="inline-flex items-center gap-1 text-[#4FA07F] hover:bg-[#EFFEFA] px-2 py-1 rounded-md text-sm font-medium transition">
              ← Back to Landing Page
            </Link>
            <p class="text-xs text-gray-500">© {{ new Date().getFullYear() }} MemoraBeth · All rights reserved</p>
          </div>
        </div>
      </section>
    </div>
  </div>
</template>

<style scoped>
input { transition: all .18s ease; }
input:focus { box-shadow: 0 0 0 3px rgba(79,160,127,.18); }
@media (prefers-color-scheme: dark) { .opacity-20 { opacity:.16 !important; } }
</style>
