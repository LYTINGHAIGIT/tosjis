<script setup>
import { onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import { useCatalogStore } from '@/stores/catalog'

const catalog = useCatalogStore()

onMounted(() => {
  if (catalog.locations.length === 0) {
    catalog.fetchLocations().catch(() => {})
  }
})
</script>

<template>
  <footer class="border-t border-stone-200 bg-[#121316] text-stone-400">
    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
      <div class="grid grid-cols-1 gap-10 md:grid-cols-4">
        <div class="md:col-span-2">
          <RouterLink to="/" class="inline-block">
            <img src="/tosjis-logo-dark.svg?v=2" alt="TosJis — តោះជិះ" class="h-10 w-auto block object-contain" />
          </RouterLink>
          <p class="mt-4 max-w-md text-sm leading-relaxed text-stone-400">
            Self-drive and executive vehicle rentals operating across {{ catalog.cityListText }}. Transparent daily rates and refundable security deposits.
          </p>
        </div>

        <div>
          <h4 class="text-xs font-semibold uppercase tracking-[0.14em] text-stone-200">Navigation</h4>
          <ul class="mt-3 space-y-2 text-sm">
            <li><RouterLink to="/fleet" class="hover:text-white transition">Browse Fleet</RouterLink></li>
            <li><RouterLink to="/#rates" class="hover:text-white transition">Daily Rates</RouterLink></li>
            <li><RouterLink to="/#branches" class="hover:text-white transition">Branch Locations</RouterLink></li>
            <li><RouterLink to="/my-bookings" class="hover:text-white transition">My Rentals</RouterLink></li>
          </ul>
        </div>

        <div>
          <h4 class="text-xs font-semibold uppercase tracking-[0.14em] text-stone-200">Operating Hours</h4>
          <ul class="mt-3 space-y-2 text-sm">
            <li>Airport Counters: 06:00 – 23:00</li>
            <li>City Hubs: 07:30 – 19:30</li>
            <li class="font-mono text-xs text-stone-300 pt-1">+855 23 890 101</li>
            <li class="font-mono text-xs text-stone-300">dispatch@tosjis.com</li>
          </ul>
        </div>
      </div>

      <div class="mt-10 flex flex-col items-start justify-between gap-3 border-t border-zinc-800 pt-6 text-xs text-stone-500 sm:flex-row sm:items-center">
        <p>© 2026 TosJis Fleet Operations. Powered by LY TINGHAI.</p>
        <p class="font-mono">{{ catalog.cityStripText }}</p>
      </div>
    </div>
  </footer>
</template>
