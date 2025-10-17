<script setup>
import { Link } from '@inertiajs/vue3'
</script>

<template>
  <section class="grid gap-8 lg:grid-cols-2 items-center">
    <div class="space-y-4">
      <h1 class="text-3xl md:text-4xl font-extrabold tracking-tight">
        A place to remember. A place to rest.
      </h1>
      <p class="text-gray-600 max-w-prose">
        Memorabeth makes it calm and simple to find plots, manage interments, and learn about our services.
        Explore the topics below (tap to open or ignore—your choice under FOI).
      </p>

      <!-- FOI buttons -->
      <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
        <Link href="/about" class="group rounded-xl border bg-white/70 p-4 hover:shadow-sm transition">
          <div class="font-semibold">About Us</div>
          <div class="text-xs text-gray-500 group-hover:underline">Open</div>
        </Link>
        <Link href="/legal" class="group rounded-xl border bg-white/70 p-4 hover:shadow-sm transition">
          <div class="font-semibold">Philippine Law</div>
          <div class="text-xs text-gray-500 group-hover:underline">Open</div>
        </Link>
        <Link href="/announcements" class="group rounded-xl border bg-white/70 p-4 hover:shadow-sm transition">
          <div class="font-semibold">Announcements</div>
          <div class="text-xs text-gray-500 group-hover:underline">Open</div>
        </Link>
        <Link href="/careers" class="group rounded-xl border bg-white/70 p-4 hover:shadow-sm transition">
          <div class="font-semibold">Careers</div>
          <div class="text-xs text-gray-500 group-hover:underline">Open</div>
        </Link>
        <Link href="/map" class="group rounded-xl border bg-white/70 p-4 hover:shadow-sm transition col-span-2 sm:col-span-1">
          <div class="font-semibold">Cemetery Map</div>
          <div class="text-xs text-gray-500 group-hover:underline">Open</div>
        </Link>
      </div>
    </div>

    <!-- Hero card -->
    <div class="rounded-2xl border bg-white/70 p-6">
      <div class="text-sm text-gray-600">
        <p class="mb-2"><span class="font-semibold">Mild animations only.</span> Gentle, calm, dignified.</p>
        <ul class="list-disc pl-4 space-y-1">
          <li>Simple, elegant, and premium feel.</li>
          <li>Accessible colors and readable type.</li>
          <li>Designed for families and staff alike.</li>
        </ul>
      </div>
      <div class="mt-4 flex gap-2">
        <Link href="/login" class="px-4 py-2 rounded-md bg-gray-100 hover:bg-gray-200 text-sm">Log in</Link>
        <Link href="/register" class="px-4 py-2 rounded-md bg-brand.green text-white hover:brightness-95 text-sm">Create account</Link>
      </div>
    </div>
  </section>
</template>
