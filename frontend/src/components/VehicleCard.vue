<script setup>
import { ref } from 'vue'
import { RouterLink } from 'vue-router'
import { MapPin, Fuel, Gauge, ArrowUpRight, Settings2 } from 'lucide-vue-next'
import StatusBadge from './StatusBadge.vue'

defineProps({
  vehicle: {
    type: Object,
    required: true,
  },
})

const imageFailed = ref(false)
</script>

<template>
  <article class="group flex flex-col overflow-hidden rounded-xl border border-stone-200/90 bg-white transition hover:border-stone-300">
    <!-- Media -->
    <RouterLink :to="`/vehicles/${vehicle.VehicleID}`" class="relative aspect-[16/10] w-full overflow-hidden bg-stone-100">
      <img
        v-if="vehicle.ImageUrl && !imageFailed"
        :src="vehicle.ImageUrl"
        :alt="`${vehicle.Make} ${vehicle.Model}`"
        @error="imageFailed = true"
        class="h-full w-full object-cover transition duration-500 group-hover:scale-[1.03]"
      />
      <div
        v-else
        class="flex h-full w-full flex-col items-center justify-center bg-stone-100 text-stone-400"
      >
        <svg class="h-14 w-24 stroke-stone-300" viewBox="0 0 120 60" fill="none" stroke-width="2">
          <path d="M16 38h88l-6-12-16-10H42L26 26l-10 12Z" stroke-linejoin="round" />
          <circle cx="34" cy="40" r="8" class="fill-stone-100" />
          <circle cx="86" cy="40" r="8" class="fill-stone-100" />
        </svg>
        <span class="mt-1 font-mono text-[11px] uppercase tracking-wider text-stone-400">{{ vehicle.Make }} {{ vehicle.Model }}</span>
      </div>

      <div class="absolute left-3 top-3">
        <StatusBadge :value="vehicle.Status" />
      </div>

      <div class="absolute right-3 top-3 rounded border border-stone-300/80 bg-white/95 px-2 py-0.5 font-mono text-[11px] font-medium tracking-wider text-stone-800">
        {{ vehicle.LicensePlate }}
      </div>
    </RouterLink>

    <!-- Details -->
    <div class="flex flex-1 flex-col p-5">
      <div class="flex items-center justify-between gap-2 text-[11px] font-semibold uppercase tracking-[0.12em] text-stone-500">
        <span>{{ vehicle.category?.CategoryName || 'Vehicle' }} · {{ vehicle.ManufactureYear }}</span>
        <span>{{ vehicle.Condition }}</span>
      </div>

      <RouterLink :to="`/vehicles/${vehicle.VehicleID}`" class="mt-1.5 block">
        <h3 class="text-lg font-bold tracking-tight text-stone-950 group-hover:text-[#C2511A] transition">
          {{ vehicle.Make }} {{ vehicle.Model }}
        </h3>
      </RouterLink>

      <div class="mt-1.5 flex items-center gap-1.5 text-xs text-stone-500">
        <MapPin class="h-3.5 w-3.5 shrink-0 text-stone-400" />
        <span class="truncate">{{ vehicle.current_location?.BranchName || 'Main Hub' }}</span>
      </div>

      <p v-if="vehicle.Description" class="mt-3 line-clamp-2 text-xs leading-relaxed text-stone-600">
        {{ vehicle.Description }}
      </p>

      <!-- Spec strip -->
      <div class="mt-4 grid grid-cols-3 gap-2 border-y border-stone-100 py-2.5 text-[11px] text-stone-600">
        <div class="flex items-center gap-1.5 truncate">
          <Fuel class="h-3.5 w-3.5 text-stone-400 shrink-0" />
          <span class="truncate">{{ vehicle.FuelType }}</span>
        </div>
        <div class="flex items-center gap-1.5 truncate">
          <Settings2 class="h-3.5 w-3.5 text-stone-400 shrink-0" />
          <span class="truncate">{{ vehicle.Transmission }}</span>
        </div>
        <div class="flex items-center justify-end gap-1 font-mono text-stone-600">
          <Gauge class="h-3.5 w-3.5 text-stone-400 shrink-0" />
          <span>{{ Number(vehicle.CurrentMileage).toLocaleString() }}</span>
        </div>
      </div>

      <!-- Price & CTA -->
      <div class="mt-auto pt-4 flex items-end justify-between gap-3">
        <div>
          <div class="flex items-baseline gap-1">
            <span class="font-mono text-xl font-semibold tracking-tight text-stone-950">
              ${{ Number(vehicle.DailyRate || 0).toFixed(0) }}
            </span>
            <span class="text-xs text-stone-500">/ day</span>
          </div>
          <p class="font-mono text-[11px] text-stone-400">
            Deposit ${{ Number(vehicle.DepositAmount || 0).toFixed(0) }}
          </p>
        </div>

        <RouterLink
          :to="`/vehicles/${vehicle.VehicleID}`"
          class="inline-flex items-center gap-1 rounded-md px-3.5 py-2 text-xs font-semibold transition"
          :class="
            vehicle.Status === 'Available'
              ? 'bg-[#121316] text-white hover:bg-[#C2511A]'
              : 'border border-stone-200 bg-stone-50 text-stone-700 hover:bg-stone-100'
          "
        >
          {{ vehicle.Status === 'Available' ? 'Rent' : 'View Details' }}
          <ArrowUpRight class="h-3.5 w-3.5" />
        </RouterLink>
      </div>
    </div>
  </article>
</template>
