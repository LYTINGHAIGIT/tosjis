<script setup>
import { computed, onMounted, reactive, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Search, RotateCcw } from 'lucide-vue-next'
import { useCatalogStore } from '@/stores/catalog'
import VehicleCard from '@/components/VehicleCard.vue'

const route = useRoute()
const router = useRouter()
const catalog = useCatalogStore()

const filters = reactive({
  search: route.query.search || '',
  category_id: route.query.category_id || '',
  location_id: route.query.location_id || '',
  fuel_type: route.query.fuel_type || '',
  transmission: route.query.transmission || '',
  available_only: route.query.available_only === '1',
})

const hasActiveFilters = computed(() =>
  Boolean(
    filters.search ||
    filters.category_id ||
    filters.location_id ||
    filters.fuel_type ||
    filters.transmission ||
    filters.available_only
  )
)

async function applyFilters() {
  const query = {}
  if (filters.search) query.search = filters.search
  if (filters.category_id) query.category_id = filters.category_id
  if (filters.location_id) query.location_id = filters.location_id
  if (filters.fuel_type) query.fuel_type = filters.fuel_type
  if (filters.transmission) query.transmission = filters.transmission
  if (filters.available_only) query.available_only = '1'

  router.replace({ query })
  await catalog.fetchVehicles(filters)
}

async function resetFilters() {
  filters.search = ''
  filters.category_id = ''
  filters.location_id = ''
  filters.fuel_type = ''
  filters.transmission = ''
  filters.available_only = false
  await applyFilters()
}

watch(
  () => [filters.category_id, filters.location_id, filters.fuel_type, filters.transmission, filters.available_only],
  () => applyFilters()
)

onMounted(async () => {
  await Promise.all([
    catalog.fetchLocations(),
    catalog.fetchCategories(),
    catalog.fetchVehicles(filters),
  ])
})
</script>

<template>
  <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between border-b border-stone-200 pb-6">
      <div>
        <p class="font-mono text-xs uppercase tracking-[0.16em] text-[#C2511A]">Fleet Directory</p>
        <h1 class="mt-1 text-3xl font-bold tracking-tight text-stone-950">Browse All Vehicles</h1>
      </div>
      <p class="font-mono text-xs text-stone-500">
        Showing {{ catalog.vehicles.length }} vehicle{{ catalog.vehicles.length === 1 ? '' : 's' }}
      </p>
    </div>

    <!-- Filter Toolbar -->
    <div class="mt-6 rounded-xl border border-stone-200 bg-white p-4">
      <form @submit.prevent="applyFilters" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
        <div class="lg:col-span-2 relative">
          <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" />
          <input
            v-model="filters.search"
            type="text"
            placeholder="Search make, model, or plate..."
            class="w-full rounded-md border border-stone-300 bg-white py-2 pl-9 pr-3 text-sm text-stone-900 placeholder:text-stone-400 focus:border-[#C2511A] focus:outline-none"
          />
        </div>

        <select
          v-model="filters.location_id"
          class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800 focus:border-[#C2511A] focus:outline-none"
        >
          <option value="">All Branches</option>
          <option v-for="loc in catalog.locations" :key="loc.LocationID" :value="String(loc.LocationID)">
            {{ loc.City }} — {{ loc.BranchName }}
          </option>
        </select>

        <select
          v-model="filters.category_id"
          class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800 focus:border-[#C2511A] focus:outline-none"
        >
          <option value="">All Classes</option>
          <option v-for="cat in catalog.categories" :key="cat.CategoryID" :value="String(cat.CategoryID)">
            {{ cat.CategoryName }}
          </option>
        </select>

        <select
          v-model="filters.fuel_type"
          class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800 focus:border-[#C2511A] focus:outline-none"
        >
          <option value="">Any Fuel</option>
          <option value="Petrol">Petrol</option>
          <option value="Hybrid">Hybrid</option>
          <option value="Diesel">Diesel</option>
          <option value="Electric">Electric</option>
        </select>

        <select
          v-model="filters.transmission"
          class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800 focus:border-[#C2511A] focus:outline-none"
        >
          <option value="">Any Gearbox</option>
          <option value="Automatic">Automatic</option>
          <option value="Manual">Manual</option>
        </select>
      </form>

      <div class="mt-3 flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 pt-3">
        <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-stone-700">
          <input
            v-model="filters.available_only"
            type="checkbox"
            class="h-4 w-4 rounded border-stone-300 accent-[#C2511A]"
          />
          Available for immediate pickup only
        </label>

        <div class="flex items-center gap-3">
          <button
            v-if="hasActiveFilters"
            type="button"
            @click="resetFilters"
            class="inline-flex items-center gap-1 text-xs font-medium text-stone-500 hover:text-stone-900"
          >
            <RotateCcw class="h-3.5 w-3.5" />
            Reset filters
          </button>
          <button
            type="button"
            @click="applyFilters"
            class="rounded-md bg-[#121316] px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-stone-800 transition"
          >
            Apply Search
          </button>
        </div>
      </div>
    </div>

    <!-- Results Grid -->
    <div v-if="catalog.loading" class="mt-8 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
      <div v-for="n in 6" :key="n" class="h-80 rounded-xl border border-stone-200 bg-white animate-pulse" />
    </div>

    <div
      v-else-if="catalog.vehicles.length === 0"
      class="mt-10 rounded-xl border border-stone-200 bg-white p-12 text-center"
    >
      <p class="text-base font-semibold text-stone-900">No vehicles match your current filters</p>
      <p class="mt-1 text-sm text-stone-500">Try clearing the branch or fuel filter to view more cars.</p>
      <button
        type="button"
        @click="resetFilters"
        class="mt-5 rounded-md bg-[#C2511A] px-4 py-2 text-xs font-semibold text-white hover:bg-[#A64212] transition"
      >
        Show All Vehicles
      </button>
    </div>

    <div v-else class="mt-8 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
      <VehicleCard
        v-for="vehicle in catalog.vehicles"
        :key="vehicle.VehicleID"
        :vehicle="vehicle"
      />
    </div>
  </div>
</template>
