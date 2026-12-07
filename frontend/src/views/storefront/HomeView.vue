<script setup>
import { computed, onMounted, reactive } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { ArrowRight, MapPin, Phone, Search } from 'lucide-vue-next'
import { useCatalogStore } from '@/stores/catalog'
import VehicleCard from '@/components/VehicleCard.vue'

const catalog = useCatalogStore()
const router = useRouter()

const quickSearch = reactive({
  location_id: '',
  category_id: '',
  transmission: '',
})

const featuredVehicles = computed(() => {
  const available = catalog.vehicles.filter((v) => v.Status === 'Available')
  const list = available.length > 0 ? available : catalog.vehicles
  return list.slice(0, 6)
})

const heroVehicle = computed(() => featuredVehicles.value[0] || null)

function submitQuickSearch() {
  const query = {}
  if (quickSearch.location_id) query.location_id = quickSearch.location_id
  if (quickSearch.category_id) query.category_id = quickSearch.category_id
  if (quickSearch.transmission) query.transmission = quickSearch.transmission
  router.push({ name: 'fleet', query })
}

function browseBranch(locationId) {
  router.push({ name: 'fleet', query: { location_id: locationId } })
}

onMounted(async () => {
  await Promise.all([
    catalog.fetchLocations(),
    catalog.fetchCategories(),
    catalog.fetchVehicles(),
  ])
})
</script>

<template>
  <div>
    <!-- Editorial Asymmetric Hero -->
    <section class="bg-[#121316] text-stone-100 border-b border-zinc-800">
      <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8 lg:py-20">
        <div class="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:items-center">
          <div class="lg:col-span-7">
            <p class="font-mono text-xs uppercase tracking-[0.18em] text-[#E07A48]">
              {{ catalog.branchCount ? `Cambodia ${catalog.branchCount}-Branch Network` : 'Cambodia Branch Network' }}
            </p>
            <h1 class="mt-4 text-3xl font-bold tracking-tight text-white sm:text-5xl leading-[1.08]">
              Direct self-drive &amp; executive vehicles, ready at the terminal.
            </h1>
            <p class="mt-4 max-w-xl text-base leading-relaxed text-stone-400">
              Rent by exact vehicle, license plate, and branch pickup across {{ catalog.cityListText }}. Published daily rates with refundable deposits.
            </p>

            <!-- Integrated Search Bar -->
            <form
              @submit.prevent="submitQuickSearch"
              class="mt-8 grid grid-cols-1 gap-2.5 rounded-xl border border-zinc-800 bg-zinc-900/90 p-3 sm:grid-cols-4"
            >
              <div>
                <label class="block px-1 text-[10px] font-semibold uppercase tracking-wider text-zinc-400">
                  Pickup Hub
                </label>
                <select
                  v-model="quickSearch.location_id"
                  class="mt-1 w-full rounded-md border border-zinc-700 bg-zinc-950 px-2.5 py-2 text-xs text-stone-100 focus:border-[#C2511A] focus:outline-none"
                >
                  <option value="">{{ catalog.branchCount ? `All ${catalog.branchCount} branches` : 'All branches' }}</option>
                  <option v-for="loc in catalog.locations" :key="loc.LocationID" :value="loc.LocationID">
                    {{ loc.City }} — {{ loc.BranchName }}
                  </option>
                </select>
              </div>

              <div>
                <label class="block px-1 text-[10px] font-semibold uppercase tracking-wider text-zinc-400">
                  Vehicle Class
                </label>
                <select
                  v-model="quickSearch.category_id"
                  class="mt-1 w-full rounded-md border border-zinc-700 bg-zinc-950 px-2.5 py-2 text-xs text-stone-100 focus:border-[#C2511A] focus:outline-none"
                >
                  <option value="">Any class</option>
                  <option v-for="cat in catalog.categories" :key="cat.CategoryID" :value="cat.CategoryID">
                    {{ cat.CategoryName }}
                  </option>
                </select>
              </div>

              <div>
                <label class="block px-1 text-[10px] font-semibold uppercase tracking-wider text-zinc-400">
                  Transmission
                </label>
                <select
                  v-model="quickSearch.transmission"
                  class="mt-1 w-full rounded-md border border-zinc-700 bg-zinc-950 px-2.5 py-2 text-xs text-stone-100 focus:border-[#C2511A] focus:outline-none"
                >
                  <option value="">Any</option>
                  <option value="Automatic">Automatic</option>
                  <option value="Manual">Manual</option>
                </select>
              </div>

              <div class="flex items-end">
                <button
                  type="submit"
                  class="flex w-full items-center justify-center gap-2 rounded-md bg-[#C2511A] px-4 py-2 text-xs font-semibold text-white hover:bg-[#A64212] transition h-[34px]"
                >
                  <Search class="h-3.5 w-3.5" />
                  Find Vehicles
                </button>
              </div>
            </form>
          </div>

          <!-- Highlighted Fleet Card in Hero -->
          <div class="lg:col-span-5">
            <div
              v-if="heroVehicle"
              class="overflow-hidden rounded-xl border border-zinc-800 bg-zinc-900"
            >
              <div class="aspect-[16/10] w-full overflow-hidden bg-zinc-800">
                <img
                  v-if="heroVehicle.ImageUrl"
                  :src="heroVehicle.ImageUrl"
                  :alt="`${heroVehicle.Make} ${heroVehicle.Model}`"
                  class="h-full w-full object-cover"
                />
              </div>
              <div class="p-5 flex items-center justify-between gap-4">
                <div>
                  <p class="font-mono text-[11px] uppercase tracking-wider text-[#E07A48]">
                    Featured Ready · {{ heroVehicle.LicensePlate }}
                  </p>
                  <p class="mt-1 text-lg font-bold text-white">
                    {{ heroVehicle.Make }} {{ heroVehicle.Model }} ({{ heroVehicle.ManufactureYear }})
                  </p>
                  <p class="text-xs text-zinc-400 mt-0.5">
                    {{ heroVehicle.current_location?.BranchName }}
                  </p>
                </div>
                <div class="text-right shrink-0">
                  <p class="font-mono text-xl font-semibold text-white">
                    ${{ Number(heroVehicle.DailyRate || 0).toFixed(0) }}
                  </p>
                  <p class="text-[11px] text-zinc-400">per day</p>
                  <RouterLink
                    :to="`/vehicles/${heroVehicle.VehicleID}`"
                    class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-[#E07A48] hover:text-white transition"
                  >
                    Book now <ArrowRight class="h-3 w-3" />
                  </RouterLink>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Available Fleet Preview -->
    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
      <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between border-b border-stone-200 pb-5">
        <div>
          <p class="font-mono text-xs uppercase tracking-[0.16em] text-[#C2511A]">Live Fleet</p>
          <h2 class="mt-1 text-2xl font-bold tracking-tight text-stone-950">Vehicles Ready for Dispatch</h2>
        </div>
        <RouterLink
          to="/fleet"
          class="inline-flex items-center gap-1.5 text-sm font-semibold text-stone-900 hover:text-[#C2511A] transition"
        >
          View all {{ catalog.vehicles.length }} vehicles
          <ArrowRight class="h-4 w-4" />
        </RouterLink>
      </div>

      <div v-if="catalog.loading" class="mt-8 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
        <div v-for="n in 3" :key="n" class="h-80 rounded-xl border border-stone-200 bg-white animate-pulse" />
      </div>

      <div v-else class="mt-8 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
        <VehicleCard
          v-for="vehicle in featuredVehicles"
          :key="vehicle.VehicleID"
          :vehicle="vehicle"
        />
      </div>
    </section>

    <!-- Transparent Rate Table -->
    <section id="rates" class="border-y border-stone-200 bg-white">
      <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="max-w-2xl">
          <p class="font-mono text-xs uppercase tracking-[0.16em] text-[#C2511A]">Rate Card</p>
          <h2 class="mt-1 text-2xl font-bold tracking-tight text-stone-950">Published Vehicle Rates &amp; Deposits</h2>
          <p class="mt-2 text-sm text-stone-600">
            Every vehicle has its own transparent daily rental rate and refundable security deposit returned upon inspection.
          </p>
        </div>

        <div class="mt-8 overflow-hidden rounded-xl border border-stone-200">
          <table class="min-w-full divide-y divide-stone-200 text-left text-sm">
            <thead class="bg-stone-50 text-xs font-semibold uppercase tracking-wider text-stone-500">
              <tr>
                <th class="px-5 py-3.5">Vehicle</th>
                <th class="px-5 py-3.5">Category</th>
                <th class="px-5 py-3.5">Branch</th>
                <th class="px-5 py-3.5">Daily Rate</th>
                <th class="px-5 py-3.5">Security Deposit</th>
                <th class="px-5 py-3.5 text-right">Browse</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-stone-200 bg-white">
              <tr
                v-for="v in catalog.vehicles"
                :key="v.VehicleID"
                class="hover:bg-stone-50/70 transition"
              >
                <td class="px-5 py-4 font-semibold text-stone-950">
                  {{ v.Make }} {{ v.Model }} <span class="font-mono text-xs font-normal text-stone-500">({{ v.ManufactureYear }})</span>
                </td>
                <td class="px-5 py-4 text-xs text-stone-600">{{ v.category?.CategoryName }}</td>
                <td class="px-5 py-4 text-xs text-stone-600">{{ v.current_location?.BranchName }}</td>
                <td class="px-5 py-4 font-mono font-medium text-stone-900">
                  ${{ Number(v.DailyRate || 0).toFixed(2) }} <span class="text-xs text-stone-400">/ day</span>
                </td>
                <td class="px-5 py-4 font-mono text-stone-600">
                  ${{ Number(v.DepositAmount || 0).toFixed(2) }}
                </td>
                <td class="px-5 py-4 text-right">
                  <RouterLink
                    :to="`/vehicles/${v.VehicleID}`"
                    class="inline-flex items-center gap-1 text-xs font-semibold text-[#C2511A] hover:underline"
                  >
                    Rent <ArrowRight class="h-3.5 w-3.5" />
                  </RouterLink>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </section>

    <!-- 5 Regional Branches -->
    <section id="branches" class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
      <div class="max-w-2xl">
        <p class="font-mono text-xs uppercase tracking-[0.16em] text-[#C2511A]">Branch Network</p>
        <h2 class="mt-1 text-2xl font-bold tracking-tight text-stone-950">Regional Pickup &amp; Return Hubs</h2>
        <p class="mt-2 text-sm text-stone-600">
          Pick up and return your vehicle at the same branch hub to keep fleet availability balanced across every garage.
        </p>
      </div>

      <div class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div
          v-for="loc in catalog.locations"
          :key="loc.LocationID"
          class="flex flex-col justify-between rounded-xl border border-stone-200 bg-white p-5 transition hover:border-stone-300"
        >
          <div>
            <div class="flex items-center justify-between gap-2">
              <span class="font-mono text-[11px] font-semibold uppercase tracking-wider text-[#C2511A]">
                {{ loc.City }}
              </span>
              <span class="rounded bg-stone-100 px-2 py-0.5 font-mono text-[11px] text-stone-600">
                {{ loc.vehicles_count ?? 0 }} vehicles
              </span>
            </div>
            <h3 class="mt-2 text-base font-bold text-stone-950">{{ loc.BranchName }}</h3>
            <p class="mt-2 flex items-start gap-1.5 text-xs text-stone-600 leading-relaxed">
              <MapPin class="h-3.5 w-3.5 mt-0.5 shrink-0 text-stone-400" />
              <span>{{ loc.Address }}</span>
            </p>
            <p class="mt-1.5 flex items-center gap-1.5 font-mono text-xs text-stone-500">
              <Phone class="h-3.5 w-3.5 shrink-0 text-stone-400" />
              <span>{{ loc.Phone }}</span>
            </p>
          </div>

          <button
            type="button"
            @click="browseBranch(loc.LocationID)"
            class="mt-5 inline-flex items-center gap-1 text-xs font-semibold text-stone-900 hover:text-[#C2511A] transition"
          >
            See cars at this hub <ArrowRight class="h-3.5 w-3.5" />
          </button>
        </div>
      </div>
    </section>
  </div>
</template>
