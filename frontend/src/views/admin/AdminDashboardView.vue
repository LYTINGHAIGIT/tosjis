<script setup>
import { computed, onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import { ArrowRight } from 'lucide-vue-next'
import { useAdminStore } from '@/stores/admin'
import StatusBadge from '@/components/StatusBadge.vue'
import { formatRentalRef } from '@/utils/rental'

const admin = useAdminStore()

const kpis = computed(() => admin.dashboard?.kpis || {})
const fleetByBranch = computed(() => admin.dashboard?.fleet_by_branch || [])
const revenueByCategory = computed(() => admin.dashboard?.revenue_by_category || [])
const recentRentals = computed(() => admin.dashboard?.recent_rentals || [])

const maxBranchCount = computed(() =>
  Math.max(1, ...fleetByBranch.value.map((b) => Number(b.vehicles_count || 0)))
)

onMounted(() => {
  admin.fetchDashboard()
})
</script>

<template>
  <div class="space-y-6">
    <!-- KPI Strip -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
      <div class="rounded-xl border border-stone-200 bg-white p-5">
        <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Net Revenue</p>
        <p class="mt-2 font-mono text-2xl font-bold tracking-tight text-stone-950">
          ${{ Number(kpis.total_revenue || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
        </p>
        <p class="mt-1.5 text-xs text-stone-500">
          Earned rental &amp; fees (excl. deposits)
        </p>
      </div>

      <div class="rounded-xl border border-stone-200 bg-white p-5">
        <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Security Deposits Held</p>
        <p class="mt-2 font-mono text-2xl font-bold tracking-tight text-amber-700">
          ${{ Number(kpis.deposits_held || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
        </p>
        <p class="mt-1.5 font-mono text-[11px] text-stone-500">
          {{ kpis.deposits_held_count ?? 0 }} active deposit{{ (kpis.deposits_held_count ?? 0) === 1 ? '' : 's' }} · Refundable on return
        </p>
      </div>

      <div class="rounded-xl border border-stone-200 bg-white p-5">
        <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Available Fleet</p>
        <p class="mt-2 font-mono text-2xl font-bold tracking-tight text-emerald-700">
          {{ kpis.available_vehicles ?? 0 }}
          <span class="text-sm font-normal text-stone-400">/ {{ kpis.total_vehicles ?? 0 }}</span>
        </p>
        <p class="mt-1.5 font-mono text-[11px] text-stone-500">
          {{ kpis.rented_vehicles ?? 0 }} rented · {{ kpis.maintenance_vehicles ?? 0 }} maintenance
        </p>
      </div>

      <div class="rounded-xl border border-stone-200 bg-white p-5">
        <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Open Pipeline</p>
        <p class="mt-2 font-mono text-2xl font-bold tracking-tight text-[#C2511A]">
          {{ (kpis.reserved_rentals ?? 0) + (kpis.active_rentals ?? 0) }}
        </p>
        <p class="mt-1.5 font-mono text-[11px] text-stone-500">
          {{ kpis.reserved_rentals ?? 0 }} reserved · {{ kpis.active_rentals ?? 0 }} active · {{ kpis.completed_rentals ?? 0 }} done
        </p>
      </div>

      <div class="rounded-xl border border-stone-200 bg-white p-5">
        <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Registered Drivers</p>
        <p class="mt-2 font-mono text-2xl font-bold tracking-tight text-stone-950">
          {{ kpis.total_customers ?? 0 }}
        </p>
        <RouterLink to="/admin/customers" class="mt-1.5 inline-flex items-center gap-1 text-xs font-semibold text-[#C2511A] hover:underline">
          Manage directory <ArrowRight class="h-3 w-3" />
        </RouterLink>
      </div>
    </div>

    <!-- Analytics Split -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
      <!-- Fleet Distribution by Branch -->
      <div class="rounded-xl border border-stone-200 bg-white p-6 lg:col-span-6">
        <div class="flex items-center justify-between">
          <h2 class="text-sm font-bold tracking-tight text-stone-950">Fleet Distribution by Branch</h2>
          <RouterLink to="/admin/locations" class="text-xs font-semibold text-[#C2511A] hover:underline">
            Branches
          </RouterLink>
        </div>

        <div class="mt-5 space-y-4">
          <div v-for="branch in fleetByBranch" :key="branch.LocationID">
            <div class="flex items-center justify-between text-xs">
              <span class="font-medium text-stone-800">
                {{ branch.BranchName }}
                <span class="text-stone-400">({{ branch.City }})</span>
              </span>
              <span class="font-mono font-semibold text-stone-900">{{ branch.vehicles_count }}</span>
            </div>
            <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-stone-100">
              <div
                class="h-full rounded-full bg-[#121316]"
                :style="{ width: `${Math.max(4, (Number(branch.vehicles_count || 0) / maxBranchCount) * 100)}%` }"
              />
            </div>
          </div>
        </div>
      </div>

      <!-- Revenue by Category -->
      <div class="rounded-xl border border-stone-200 bg-white p-6 lg:col-span-6">
        <div class="flex items-center justify-between">
          <h2 class="text-sm font-bold tracking-tight text-stone-950">Rental Volume by Category</h2>
          <RouterLink to="/admin/categories" class="text-xs font-semibold text-[#C2511A] hover:underline">
            Categories
          </RouterLink>
        </div>

        <div class="mt-4 overflow-x-auto">
          <table class="min-w-full divide-y divide-stone-100 text-sm">
            <thead class="text-[11px] font-semibold uppercase tracking-wider text-stone-400">
              <tr>
                <th class="py-2 text-left">Class</th>
                <th class="py-2 text-right">Rentals</th>
                <th class="py-2 text-right">Billed Total</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
              <tr v-for="cat in revenueByCategory" :key="cat.CategoryID">
                <td class="py-2.5 font-medium text-stone-900">{{ cat.CategoryName }}</td>
                <td class="py-2.5 text-right font-mono text-stone-600">{{ cat.rental_count }}</td>
                <td class="py-2.5 text-right font-mono font-semibold text-stone-950">
                  ${{ Number(cat.total_amount || 0).toFixed(2) }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Recent Rentals -->
    <div class="rounded-xl border border-stone-200 bg-white overflow-hidden">
      <div class="flex items-center justify-between border-b border-stone-200 px-6 py-4">
        <h2 class="text-sm font-bold tracking-tight text-stone-950">Recent Rental Activity</h2>
        <RouterLink to="/admin/rentals" class="inline-flex items-center gap-1 text-xs font-semibold text-[#C2511A] hover:underline">
          Open Dispatch <ArrowRight class="h-3.5 w-3.5" />
        </RouterLink>
      </div>

      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-stone-200 text-left text-sm">
          <thead class="bg-stone-50 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
            <tr>
              <th class="px-5 py-3">Rental No.</th>
              <th class="px-5 py-3">Customer</th>
              <th class="px-5 py-3">Vehicle</th>
              <th class="px-5 py-3">Pickup Hub</th>
              <th class="px-5 py-3">Dates</th>
              <th class="px-5 py-3">Total</th>
              <th class="px-5 py-3">Status</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-stone-200 bg-white">
            <tr v-for="rental in recentRentals" :key="rental.RentalID" class="hover:bg-stone-50/70">
              <td class="px-5 py-3.5 font-mono text-xs font-semibold text-stone-900">{{ formatRentalRef(rental) }}</td>
              <td class="px-5 py-3.5 font-medium text-stone-900">
                {{ rental.customer?.FirstName }} {{ rental.customer?.LastName }}
              </td>
              <td class="px-5 py-3.5">
                <div class="font-medium text-stone-900">{{ rental.vehicle?.Make }} {{ rental.vehicle?.Model }}</div>
                <div class="font-mono text-[11px] text-stone-500">{{ rental.vehicle?.LicensePlate }}</div>
              </td>
              <td class="px-5 py-3.5 text-xs text-stone-600">{{ rental.pickup_location?.BranchName }}</td>
              <td class="px-5 py-3.5 font-mono text-xs text-stone-600">
                {{ rental.PickupDate }} → {{ rental.ExpectedReturnDate }}
              </td>
              <td class="px-5 py-3.5 font-mono font-semibold text-stone-950">
                ${{ Number(rental.TotalAmount || 0).toFixed(2) }}
              </td>
              <td class="px-5 py-3.5">
                <StatusBadge :value="rental.RentalStatus" />
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>
