<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { ArrowRight, MapPin, Calendar, Copy, Check, Printer } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useBookingsStore } from '@/stores/bookings'
import { useToastStore } from '@/stores/toast'
import StatusBadge from '@/components/StatusBadge.vue'
import RentalInvoiceModal from '@/components/RentalInvoiceModal.vue'
import { parseServerDateTime } from '@/utils/date'
import { formatRentalRef } from '@/utils/rental'

const auth = useAuthStore()
const bookings = useBookingsStore()
const toast = useToastStore()
const cancellingId = ref(null)
const copiedId = ref(null)
const invoiceOpen = ref(false)
const invoiceRental = ref(null)

function openInvoice(rental) {
  invoiceRental.value = rental
  invoiceOpen.value = true
}

async function copyRentalRef(rental) {
  const refCode = formatRentalRef(rental)
  try {
    await navigator.clipboard?.writeText(refCode)
    copiedId.value = rental.RentalID
    setTimeout(() => {
      if (copiedId.value === rental.RentalID) copiedId.value = null
    }, 1800)
  } catch {
    toast.show(`Rental reference: ${refCode}`, 'info')
  }
}

const suspendedUntil = computed(() => {
  const dt = parseServerDateTime(auth.user?.customer?.BookingSuspendedUntil)
  return !dt || dt <= new Date() ? null : dt
})

async function handleCancel(rental) {
  const refCode = formatRentalRef(rental)
  const confirmed = window.confirm(
    `Cancel rental ${refCode} for ${rental.vehicle?.Make} ${rental.vehicle?.Model}?\n\n` +
    `• Within 15 min: 100% rental fee refund (more than 3 quick cancellations triggers a 72-hour booking suspension).\n` +
    `• After 15 min: 100% of rental fee retained per policy (0% refund).`
  )
  if (!confirmed) return
  cancellingId.value = rental.RentalID
  try {
    const res = await bookings.cancelRental(rental.RentalID)
    await auth.refreshMe()
    toast.show(res?.message || `Rental ${refCode} cancelled.`, 'info', 6000)
  } catch (err) {
    toast.error(err, 'Could not cancel rental.')
  } finally {
    cancellingId.value = null
  }
}

onMounted(async () => {
  await Promise.all([
    bookings.fetchMyRentals(),
    auth.isAuthenticated ? auth.refreshMe().catch(() => {}) : Promise.resolve(),
  ])
})
</script>

<template>
  <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between border-b border-stone-200 pb-5">
      <div>
        <p class="font-mono text-xs uppercase tracking-[0.16em] text-[#C2511A]">Customer Ledger</p>
        <h1 class="mt-1 text-3xl font-bold tracking-tight text-stone-950">My Rentals &amp; Trips</h1>
      </div>
      <RouterLink
        to="/fleet"
        class="inline-flex items-center gap-1.5 rounded-md bg-[#121316] px-4 py-2 text-xs font-semibold text-white hover:bg-[#C2511A] transition"
      >
        Book Another Vehicle <ArrowRight class="h-3.5 w-3.5" />
      </RouterLink>
    </div>

    <div
      v-if="suspendedUntil"
      class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-5 py-3.5 text-xs text-rose-900"
    >
      <strong>Online booking paused:</strong> Due to exceeding 3 quick cancellations within 15 minutes, new online rentals are suspended until
      <span class="font-mono font-semibold">{{ suspendedUntil.toLocaleString() }}</span> (ផ្អាកការកក់ ៧២ ម៉ោង).
    </div>

    <div v-if="bookings.loading" class="mt-8 space-y-4">
      <div v-for="n in 3" :key="n" class="h-36 rounded-xl border border-stone-200 bg-white animate-pulse" />
    </div>

    <div
      v-else-if="bookings.myRentals.length === 0"
      class="mt-10 rounded-xl border border-stone-200 bg-white p-12 text-center"
    >
      <p class="text-base font-semibold text-stone-900">No rentals yet</p>
      <p class="mt-1 text-sm text-stone-500">Browse available cars across our branches to book your first trip.</p>
      <RouterLink
        to="/fleet"
        class="mt-5 inline-block rounded-md bg-[#C2511A] px-5 py-2.5 text-xs font-semibold text-white hover:bg-[#A64212] transition"
      >
        Explore Fleet
      </RouterLink>
    </div>

    <div v-else class="mt-8 space-y-5">
      <article
        v-for="rental in bookings.myRentals"
        :key="rental.RentalID"
        class="rounded-xl border border-stone-200 bg-white overflow-hidden"
      >
        <div class="flex flex-col gap-5 p-5 sm:flex-row sm:items-center sm:justify-between">
          <div class="flex items-start gap-4">
            <div class="h-20 w-28 shrink-0 overflow-hidden rounded-lg bg-stone-100 border border-stone-200">
              <img
                v-if="rental.vehicle?.ImageUrl"
                :src="rental.vehicle.ImageUrl"
                :alt="`${rental.vehicle?.Make} ${rental.vehicle?.Model}`"
                class="h-full w-full object-cover"
              />
            </div>

            <div>
              <div class="flex flex-wrap items-center gap-2">
                <button
                  type="button"
                  @click="copyRentalRef(rental)"
                  class="inline-flex items-center gap-1.5 rounded border border-[#C2511A]/30 bg-[#C2511A]/10 px-2 py-0.5 font-mono text-xs font-semibold text-[#C2511A] hover:bg-[#C2511A]/15 transition"
                  title="Copy rental number"
                >
                  <span>{{ formatRentalRef(rental) }}</span>
                  <Check v-if="copiedId === rental.RentalID" class="h-3 w-3" />
                  <Copy v-else class="h-3 w-3" />
                </button>
                <span class="font-mono text-[11px] text-stone-400">#{{ rental.RentalID }}</span>
                <StatusBadge :value="rental.RentalStatus" />
                <span class="rounded bg-stone-100 px-2 py-0.5 font-mono text-[11px] text-stone-700">
                  {{ rental.vehicle?.LicensePlate }}
                </span>
              </div>

              <h2 class="mt-1.5 text-lg font-bold text-stone-950">
                {{ rental.vehicle?.Make }} {{ rental.vehicle?.Model }}
                <span class="text-xs font-normal text-stone-500">
                  ({{ rental.vehicle?.category?.CategoryName }})
                </span>
              </h2>

              <div class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-xs text-stone-600">
                <span class="inline-flex items-center gap-1">
                  <Calendar class="h-3.5 w-3.5 text-stone-400" />
                  <span class="font-mono">{{ rental.PickupDate }}</span> → <span class="font-mono">{{ rental.ExpectedReturnDate }}</span>
                </span>
                <span class="inline-flex items-center gap-1">
                  <MapPin class="h-3.5 w-3.5 text-stone-400" />
                  {{ rental.pickup_location?.BranchName }} → {{ rental.dropoff_location?.BranchName }}
                </span>
              </div>
            </div>
          </div>

          <div class="flex flex-row sm:flex-col items-center sm:items-end justify-between gap-2 border-t sm:border-t-0 pt-3 sm:pt-0 border-stone-100">
            <div class="sm:text-right">
              <p class="text-[11px] uppercase tracking-wider text-stone-500">Rental Total</p>
              <p class="font-mono text-xl font-bold text-stone-950">
                ${{ Number(rental.TotalAmount || 0).toFixed(2) }}
              </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
              <button
                type="button"
                @click="openInvoice(rental)"
                class="inline-flex items-center gap-1.5 rounded-md border border-stone-300 bg-white px-3 py-1.5 text-xs font-semibold text-stone-800 hover:bg-stone-100 transition"
              >
                <Printer class="h-3.5 w-3.5" />
                Invoice
              </button>
              <button
                v-if="rental.RentalStatus === 'Reserved'"
                type="button"
                :disabled="cancellingId === rental.RentalID"
                @click="handleCancel(rental)"
                class="rounded-md border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 disabled:opacity-50 transition"
              >
                {{ cancellingId === rental.RentalID ? 'Cancelling...' : 'Cancel Booking' }}
              </button>
            </div>
          </div>
        </div>

        <!-- Payments Breakdown -->
        <div
          v-if="rental.payments && rental.payments.length > 0"
          class="border-t border-stone-100 bg-stone-50/70 px-5 py-3 flex flex-wrap items-center gap-3 text-xs"
        >
          <span class="font-semibold uppercase tracking-wider text-[10px] text-stone-500">Payments:</span>
          <span
            v-for="p in rental.payments"
            :key="p.PaymentID"
            class="inline-flex items-center gap-1.5 rounded border border-stone-200 bg-white px-2.5 py-1 font-mono text-[11px] text-stone-800"
          >
            <span>{{ p.TransactionType }}</span>
            <span class="text-stone-400">·</span>
            <span class="font-semibold">${{ Number(p.Amount).toFixed(2) }}</span>
            <span class="text-stone-400">({{ p.PaymentMethod }})</span>
          </span>
        </div>
      </article>
    </div>

    <RentalInvoiceModal :open="invoiceOpen" :rental="invoiceRental" @close="invoiceOpen = false" />
  </div>
</template>
