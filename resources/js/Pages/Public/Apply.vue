<script setup>
import { useForm, router } from '@inertiajs/vue3'
import Swal from 'sweetalert2'
import { onMounted } from 'vue'
import { Home, ArrowLeftRight } from 'lucide-vue-next'

// Prefill service type from URL ?service_type=
onMounted(() => {
  const params = new URLSearchParams(window.location.search)
  const st = params.get('service_type')
  if (st) form.service_type = st
})

const form = useForm({
  // Applicant (split)
  applicant_last_name: '',
  applicant_first_name: '',
  applicant_middle_name: '',
  applicant_email: '',
  applicant_phone: '',

  // Deceased (split)
  deceased_last_name: '',
  deceased_first_name: '',
  deceased_middle_name: '',
  deceased_dod: '',
  deceased_age: '',

  // Existing fields
  service_type: 'Lawn Lot',
  remarks: '',
  allow_auto_assign: true,
  selection_mode: 'staff-guided',
  family_reference: '',
  rites: '',
  rites_notes: '',
  wake_pref: '',
  interment_window: '',
})

function goHome() { router.visit('/') }

function joinName(last, first, middle) {
  const l = (last || '').trim()
  const f = (first || '').trim()
  const m = (middle || '').trim()
  return [l, [f, m].filter(Boolean).join(' ')].filter(Boolean).join(', ')
}

function submit() {
  const applicant_name = joinName(form.applicant_last_name, form.applicant_first_name, form.applicant_middle_name)
  const deceased_name  = joinName(form.deceased_last_name, form.deceased_first_name, form.deceased_middle_name)

  // Minimal front-end checks
  if (!form.applicant_last_name || !form.applicant_first_name) {
    return Swal.fire('Missing field', 'Please complete the applicant’s Last and First names.', 'warning')
  }
  if (!form.deceased_last_name || !form.deceased_first_name) {
    return Swal.fire('Missing field', 'Please complete the deceased’s Last and First names.', 'warning')
  }

  form
    .transform(() => ({
      applicant_name,
      applicant_email: form.applicant_email,
      applicant_phone: form.applicant_phone,

      deceased_name,
      deceased_dod: form.deceased_dod,
      deceased_age: form.deceased_age,

      service_type: form.service_type,
      remarks: form.remarks,
      allow_auto_assign: form.allow_auto_assign,
      selection_mode: form.selection_mode,
      family_reference: form.family_reference,
      rites: form.rites,
      rites_notes: form.rites_notes,
      wake_pref: form.wake_pref,
      interment_window: form.interment_window,
    }))
    .post(route('apply.store'), {
      preserveScroll: true,
      onSuccess: () => {
        Swal.fire({
          icon: 'success',
          title: 'Application Submitted',
          text: 'Your application has been received. We will contact you shortly.',
          confirmButtonColor: '#4FA07F',
          confirmButtonText: 'OK',
        }).then(() => router.visit('/'))
        form.reset()
      },
      onError: () => {
        // Focus first error field if present
        const first = Object.keys(form.errors)[0]
        if (first) {
          const el = document.querySelector(`[name="${first}"]`) || document.querySelector('[name]')
          if (el) el.focus()
        }
      },
    })
}

function reset() { form.reset() }
</script>

<template>
  <div class="min-h-screen bg-white text-[#1C1C1C]">
    <!-- Brand backdrop -->
    <div class="fixed inset-0 -z-10">
      <div class="absolute inset-0 bg-gradient-to-b from-[#F7FCF9] via-white to-[#F7FCF9]"></div>
      <div class="absolute inset-0 opacity-[0.06] pointer-events-none"
           style="background:radial-gradient(70% 40% at 50% 10%, rgba(79,160,127,.18) 0%, transparent 60%)"></div>
    </div>

    <!-- Top bar with LOGO -->
    <header class="sticky top-0 z-10 bg-white/80 backdrop-blur border-b border-[rgba(79,160,127,0.18)]">
      <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 h-14 flex items-center justify-between">
        <div class="flex items-center gap-3">
          <img
            src="/images/Bethany%20Logo.png"
            alt="Bethany Memorial Park logo"
            class="h-8 w-auto select-none"
            decoding="async"
          />
          <span class="text-sm font-semibold tracking-tight text-[#6E63A6]">MemoraBeth • Application</span>
        </div>
        <div class="flex items-center gap-2">
          <button type="button" class="btn-secondary" @click="goHome" aria-label="Go to Home">
            <Home class="w-4 h-4" /> Home
          </button>
          <button type="button" class="btn-ghost hidden sm:inline-flex" @click="reset" aria-label="Reset form">
            <ArrowLeftRight class="w-4 h-4" /> Reset
          </button>
        </div>
      </div>
      <div class="h-1 w-full bg-gradient-to-r from-[#F5D146] via-[#4FA07F] to-[#6E63A6]"></div>
    </header>

    <!-- Form shell -->
    <main class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 py-8">
      <div class="rounded-2xl border border-[rgba(79,160,127,0.20)] bg-white/80 backdrop-blur shadow-lg">
        <!-- Title block -->
        <div class="p-6 sm:p-8 border-b border-[rgba(79,160,127,0.14)]">
          <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
            Burial Service Application
          </h1>
          <p class="mt-1 text-sm text-gray-600">
            Fields marked with <span class="text-red-500">*</span> are required.
          </p>
        </div>

        <!-- FORM -->
        <form @submit.prevent="submit" class="p-6 sm:p-8 space-y-10">
          <!-- Applicant Details -->
          <section>
            <div class="section-head">
              <span class="section-dot" style="background:#6E63A6"></span>
              <h2 class="section-title">Applicant Details</h2>
            </div>

            <!-- Name (split) -->
            <div class="form-grid md:grid-cols-3">
              <div>
                <label class="label" for="app_last">* Last name</label>
                <input name="applicant_last_name" id="app_last" v-model="form.applicant_last_name" placeholder="Dela Cruz" class="input" />
                <p v-if="form.errors.applicant_last_name" class="err">{{ form.errors.applicant_last_name }}</p>
              </div>
              <div>
                <label class="label" for="app_first">* First name</label>
                <input name="applicant_first_name" id="app_first" v-model="form.applicant_first_name" placeholder="Juan" class="input" />
                <p v-if="form.errors.applicant_first_name" class="err">{{ form.errors.applicant_first_name }}</p>
              </div>
              <div>
                <label class="label" for="app_mid">Middle name</label>
                <input name="applicant_middle_name" id="app_mid" v-model="form.applicant_middle_name" placeholder="Santos" class="input" />
              </div>
            </div>

            <div class="form-grid mt-3">
              <div>
                <label class="label" for="app_email">* Email</label>
                <input name="applicant_email" id="app_email" v-model="form.applicant_email" type="email" placeholder="name@gmail.com" class="input" />
                <p v-if="form.errors.applicant_email" class="err">{{ form.errors.applicant_email }}</p>
              </div>
              <div>
                <label class="label" for="app_phone">Phone</label>
                <input name="applicant_phone" id="app_phone" v-model="form.applicant_phone" placeholder="09xx or landline" class="input" />
              </div>
              <small class="hint md:col-span-2">Please provide an active number for updates and confirmation.</small>
            </div>
          </section>

          <!-- Deceased Details -->
          <section>
            <div class="section-head">
              <span class="section-dot" style="background:#4FA07F"></span>
              <h2 class="section-title">Deceased Details</h2>
            </div>

            <!-- Name (split) -->
            <div class="form-grid md:grid-cols-3">
              <div>
                <label class="label" for="dec_last">* Last name</label>
                <input name="deceased_last_name" id="dec_last" v-model="form.deceased_last_name" placeholder="Dela Cruz" class="input" />
                <p v-if="form.errors.deceased_last_name" class="err">{{ form.errors.deceased_last_name }}</p>
              </div>
              <div>
                <label class="label" for="dec_first">* First name</label>
                <input name="deceased_first_name" id="dec_first" v-model="form.deceased_first_name" placeholder="Maria" class="input" />
                <p v-if="form.errors.deceased_first_name" class="err">{{ form.errors.deceased_first_name }}</p>
              </div>
              <div>
                <label class="label" for="dec_mid">Middle name</label>
                <input name="deceased_middle_name" id="dec_mid" v-model="form.deceased_middle_name" placeholder="Reyes" class="input" />
              </div>
            </div>

            <div class="form-grid md:grid-cols-3 mt-3">
              <div>
                <label class="label" for="dec_dod">Date of death</label>
                <input name="deceased_dod" id="dec_dod" type="date" v-model="form.deceased_dod" class="input" />
              </div>
              <div>
                <label class="label" for="dec_age">Age (optional)</label>
                <input name="deceased_age" id="dec_age" v-model="form.deceased_age" placeholder="e.g. 72" class="input" />
              </div>
            </div>
          </section>

          <!-- Burial Preferences -->
          <section>
            <div class="section-head">
              <span class="section-dot" style="background:#F5D146"></span>
              <h2 class="section-title">Burial Preferences</h2>
            </div>

            <div class="form-grid space-y-4">
              <div>
                <label class="label" for="svc_type">Service type</label>
                <select name="service_type" id="svc_type" v-model="form.service_type" class="input">
                  <option>Lawn Lot</option>
                  <option>Garden Lot</option>
                  <option>Mausoleum</option>
                  <option>Community Vaults</option>
                </select>
              </div>

              <!-- Lawn Lot -->
              <div v-if="form.service_type === 'Lawn Lot'" class="info-box bg-[#F7FCF9] border-[#4FA07F]/20">
                <label class="flex items-start gap-2">
                  <input name="allow_auto_assign" type="checkbox" v-model="form.allow_auto_assign" />
                  <span>
                    I authorize Bethany Memorial staff to assign a suitable lawn lot on our behalf (standard practice).
                  </span>
                </label>
                <p class="hint mt-2">
                  Para sa Lawn Lot, staff ang pumipili ng akmang lote para maayos, mabilis, at magalang ang proseso.
                </p>
              </div>

              <!-- Mausoleum / Garden / CV -->
              <div v-else class="info-box bg-gray-50 border-gray-200 space-y-3">
                <p class="text-sm font-medium">How would you like to choose a location?</p>
                <label class="option-row">
                  <input name="selection_mode" type="radio" value="staff-guided" v-model="form.selection_mode" />
                  <span>Have staff guide me on-site (recommended)</span>
                </label>
                <label class="option-row">
                  <input name="selection_mode" type="radio" value="map" v-model="form.selection_mode" />
                  <span>Let me choose from the map/list</span>
                </label>
                <label class="option-row">
                  <input name="selection_mode" type="radio" value="near-family" v-model="form.selection_mode" />
                  <span>Near a family member / same section</span>
                </label>

                <input
                  v-if="form.selection_mode === 'near-family'"
                  name="family_reference"
                  v-model="form.family_reference"
                  class="input"
                  placeholder="e.g. Same section as Nanay Pilar, Lot L-12"
                />
                <small class="hint">
                  No need to select an exact spot here — our staff will coordinate with you respectfully.
                </small>
              </div>

              <div>
                <label class="label" for="remarks">Remarks (optional)</label>
                <textarea
                  name="remarks"
                  id="remarks"
                  v-model="form.remarks"
                  placeholder="Example: Preferred near entrance or shaded area."
                  class="input"
                  rows="3"
                />
              </div>
            </div>
          </section>

          <!-- Religious Rites -->
          <section>
            <div class="section-head">
              <span class="section-dot" style="background:#6E63A6"></span>
              <h2 class="section-title">Rites & Schedule (Optional)</h2>
            </div>

            <div class="form-grid md:grid-cols-3">
              <div>
                <label class="label" for="rites">Religious rites</label>
                <select name="rites" id="rites" v-model="form.rites" class="input">
                  <option value="">—</option>
                  <option>Catholic</option>
                  <option>Protestant</option>
                  <option>Iglesia</option>
                  <option>Islam</option>
                  <option>Other</option>
                </select>
              </div>
              <div>
                <label class="label" for="wake_pref">Wake preference</label>
                <input name="wake_pref" id="wake_pref" v-model="form.wake_pref" class="input" placeholder="Chapel / Home" />
              </div>
              <div>
                <label class="label" for="window">Interment window</label>
                <input name="interment_window" id="window" v-model="form.interment_window" class="input" placeholder="e.g. Fri–Sun afternoon" />
              </div>
            </div>

            <div class="mt-3">
              <label class="label" for="rites_notes">Notes</label>
              <textarea
                name="rites_notes"
                id="rites_notes"
                v-model="form.rites_notes"
                class="input"
                placeholder="Priest/Pastor contact, blessing notes, or coordination reminders (optional)"
                rows="3"
              />
            </div>
          </section>

          <!-- Submit Actions -->
          <div class="flex flex-wrap gap-4 justify-end items-center pt-4 border-t border-gray-100 mt-6">
            <button type="button" class="btn-ghost" @click="reset">Reset</button>
            <button type="submit" class="btn-primary" :disabled="form.processing">Submit Application</button>
          </div>

          <p class="text-xs text-gray-500 mt-2 text-center">
            By submitting, you agree to receive updates via email or phone. Your information is kept confidential.
          </p>
        </form>
      </div>
    </main>
  </div>
</template>

<style scoped>
* { transition: background-color .18s ease, color .18s ease, border-color .18s ease, box-shadow .18s ease, transform .06s ease; }
@media (prefers-reduced-motion: reduce) { * { transition: none !important; } }

.section-head { display:flex; align-items:center; gap:.6rem; margin-bottom:.5rem; }
.section-dot { width:.66rem; height:.66rem; border-radius:999px; box-shadow: 0 0 0 3px rgba(79,160,127,.10); }
.section-title { font-weight:700; color:#1C1C1C; }

.form-grid { display:grid; gap: 1rem; }
.input {
  width: 100%;
  padding: .625rem 1rem;
  border: 1px solid rgba(2,6,23,.10);
  border-radius: .75rem;
  background: white;
  color: #1f2937;
  font-size: .875rem;
  box-shadow: 0 1px 0 rgba(2,6,23,.02) inset;
}
.input:focus { outline:none; border-color:#4FA07F; box-shadow:0 0 0 4px rgba(79,160,127,.14); }
.hint { font-size:.75rem; color:#64748b; }
.err { margin-top:.25rem; font-size:.75rem; color:#dc2626; }

.info-box {
  padding: 1rem;
  border-radius: .75rem;
  border: 1px solid rgba(2,6,23,.08);
}

.option-row { display:flex; align-items:center; gap:.5rem; font-size:.875rem; color:#374151; }

.btn-primary{
  display:inline-flex; align-items:center; gap:.5rem;
  background-image:linear-gradient(180deg,#4FA07F,#3F8E6D);
  color:#fff; padding:.625rem 1.25rem; border-radius:.75rem; font-weight:700;
  box-shadow:0 10px 20px rgba(79,160,127,.18);
}
.btn-primary:hover{ filter:brightness(1.03); }
.btn-primary:active{ transform: translateY(1px); }
.btn-primary:disabled{ opacity:.6; pointer-events:none; }

.btn-secondary{
  display:inline-flex; align-items:center; gap:.5rem;
  background-color:#6E63A6; color:#fff; padding:.5rem .875rem; border-radius:.6rem; font-weight:600;
}
.btn-secondary:hover{ filter:brightness(1.05); }

.btn-ghost{
  display:inline-flex; align-items:center; gap:.5rem;
  background-color:transparent; border:1px solid rgba(2,6,23,.12); color:#1f2937;
  padding:.6rem 1rem; border-radius:.6rem; font-weight:600;
}
.btn-ghost:hover{ background:#f8fafc; }
</style>
