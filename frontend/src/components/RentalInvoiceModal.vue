<script setup>
import { computed } from 'vue'
import { Printer } from 'lucide-vue-next'
import ModalDialog from '@/components/ModalDialog.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { buildInvoiceData, printRentalInvoice } from '@/utils/invoice'

const props = defineProps({
  open: { type: Boolean, required: true },
  rental: { type: Object, default: null },
})

const emit = defineEmits(['close'])

const inv = computed(() => buildInvoiceData(props.rental))

function handlePrint() {
  if (props.rental) {
    printRentalInvoice(props.rental)
  }
}
</script>

<template>
  <ModalDialog
    :open="open"
    :title="inv ? `Invoice — ${inv.rentalNumber}` : 'Rental Invoice'"
    :subtitle="inv ? `${inv.documentTitle} · ${inv.khmerTitle}` : ''"
    max-width="max-w-3xl"
    @close="emit('close')"
  >
    <div v-if="inv" class="space-y-5 text-sm text-stone-800">
      <!-- Top Sheet Header -->
      <div class="flex flex-col gap-3 rounded-lg border border-stone-200 bg-[#F6F5F1] p-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
          <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-[#C2511A]">
            TosJis Fleet Operations · តោះជិះ
          </p>
          <p class="mt-1 text-base font-bold text-stone-950">{{ inv.branch.name }}</p>
          <p class="text-xs text-stone-600">{{ inv.branch.address || 'Cambodia Branch' }} · <span class="font-mono">{{ inv.branch.phone }}</span></p>
        </div>
        <div class="sm:text-right">
          <div class="flex items-center gap-2 sm:justify-end">
            <span class="font-mono text-base font-bold text-stone-950">{{ inv.rentalNumber }}</span>
            <StatusBadge :value="inv.status" />
          </div>
          <p class="mt-1 font-mono text-[11px] text-stone-500">
            Issued {{ inv.issuedAt }} · #{{ inv.rentalId }}
          </p>
        </div>
      </div>

      <!-- Customer & Vehicle Panels -->
      <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <div class="rounded-lg border border-stone-200 bg-white p-4 space-y-2 text-xs">
          <p class="border-b border-stone-100 pb-1.5 font-mono text-[10px] font-bold uppercase tracking-wider text-stone-500">
            Customer &amp; Verification
          </p>
          <div class="flex justify-between gap-2">
            <span class="text-stone-500">Name</span>
            <span class="font-semibold text-stone-950 text-right">{{ inv.customer.fullName }}</span>
          </div>
          <div class="flex justify-between gap-2">
            <span class="text-stone-500">Phone</span>
            <span class="font-mono font-semibold text-stone-900">{{ inv.customer.phone }}</span>
          </div>
          <div class="flex justify-between gap-2">
            <span class="text-stone-500">Driver License</span>
            <span class="font-mono text-stone-800 text-right">{{ inv.customer.licenseNumber }} (Exp {{ inv.customer.licenseExpiry }})</span>
          </div>
          <div class="flex justify-between gap-2">
            <span class="text-stone-500">ID Verified</span>
            <span class="font-medium text-stone-800">{{ inv.customer.idDocumentType }}</span>
          </div>
          <div class="flex justify-between gap-2">
            <span class="text-stone-500">Email</span>
            <span class="text-stone-700 truncate">{{ inv.customer.email }}</span>
          </div>
        </div>

        <div class="rounded-lg border border-stone-200 bg-white p-4 space-y-2 text-xs">
          <p class="border-b border-stone-100 pb-1.5 font-mono text-[10px] font-bold uppercase tracking-wider text-stone-500">
            Vehicle &amp; Schedule
          </p>
          <div class="flex justify-between gap-2">
            <span class="text-stone-500">Vehicle</span>
            <span class="font-semibold text-stone-950 text-right">
              {{ inv.vehicle.title }} <span v-if="inv.vehicle.year">({{ inv.vehicle.year }})</span>
            </span>
          </div>
          <div class="flex justify-between gap-2">
            <span class="text-stone-500">Plate &amp; Class</span>
            <span class="font-mono text-stone-900">{{ inv.vehicle.plate }} · {{ inv.vehicle.category }}</span>
          </div>
          <div class="flex justify-between gap-2">
            <span class="text-stone-500">Dates ({{ inv.days }}d)</span>
            <span class="font-mono text-stone-900">{{ inv.branch.pickupDate }} → {{ inv.branch.expectedReturnDate }}</span>
          </div>
          <div v-if="inv.branch.actualReturnDate" class="flex justify-between gap-2">
            <span class="text-stone-500">Actual Return</span>
            <span class="font-mono text-emerald-700 font-semibold">{{ inv.branch.actualReturnDate }}</span>
          </div>
          <div class="flex justify-between gap-2">
            <span class="text-stone-500">Odometer / Fuel</span>
            <span class="font-mono text-stone-700 text-right">{{ inv.vehicle.mileage }} · {{ inv.vehicle.fuel }}</span>
          </div>
        </div>
      </div>

      <!-- Charges & Payments Ledger -->
      <div class="overflow-hidden rounded-lg border border-stone-200">
        <table class="min-w-full divide-y divide-stone-200 text-xs">
          <thead class="bg-stone-50 text-[10px] font-bold uppercase tracking-wider text-stone-500">
            <tr>
              <th class="px-3.5 py-2.5 text-left">Payment / Item</th>
              <th class="px-3.5 py-2.5 text-left">Date</th>
              <th class="px-3.5 py-2.5 text-left">Method</th>
              <th class="px-3.5 py-2.5 text-right">Amount</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-stone-100 bg-white">
            <tr class="bg-stone-50/40">
              <td class="px-3.5 py-2 font-medium text-stone-900">
                Base Rental Fee ({{ inv.days }} day{{ inv.days === 1 ? '' : 's' }} × ${{ inv.dailyRate.toFixed(2) }})
              </td>
              <td class="px-3.5 py-2 font-mono text-stone-500">{{ inv.branch.pickupDate }} → {{ inv.branch.expectedReturnDate }}</td>
              <td class="px-3.5 py-2 text-stone-500">Billed</td>
              <td class="px-3.5 py-2 text-right font-mono font-semibold text-stone-950">${{ inv.baseAmount.toFixed(2) }}</td>
            </tr>
            <tr v-for="p in inv.payments" :key="p.id">
              <td class="px-3.5 py-2 font-medium text-stone-800">{{ p.type }} <span class="font-mono text-stone-400">#{{ p.id }}</span></td>
              <td class="px-3.5 py-2 font-mono text-stone-500">{{ p.date }}</td>
              <td class="px-3.5 py-2 text-stone-700">{{ p.method }}</td>
              <td
                class="px-3.5 py-2 text-right font-mono font-semibold"
                :class="p.isRefund ? 'text-rose-700' : 'text-emerald-700'"
              >
                {{ p.isRefund ? '-' : '+' }}${{ p.amount.toFixed(2) }}
              </td>
            </tr>
            <tr v-if="inv.payments.length === 0">
              <td colspan="4" class="px-3.5 py-3 text-center text-stone-400 italic">No counter or online payments recorded yet.</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Summary Strip -->
      <div class="flex flex-col gap-3 rounded-lg border border-stone-200 bg-stone-50 p-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="space-y-1 text-xs text-stone-600">
          <p v-if="inv.branch.pickupStaff">Check-out staff: <strong class="text-stone-900">{{ inv.branch.pickupStaff }}</strong></p>
          <p v-if="inv.branch.returnStaff">Return staff: <strong class="text-stone-900">{{ inv.branch.returnStaff }}</strong></p>
          <p class="text-[11px] text-stone-500">24-hour next-morning return · Same-branch return policy · Refundable deposit</p>
        </div>
        <div class="grid grid-cols-2 gap-x-6 gap-y-1 text-xs sm:min-w-[240px]">
          <span class="text-stone-500">Total Rental Charges</span>
          <span class="text-right font-mono font-semibold text-stone-950">${{ inv.totalCharges.toFixed(2) }}</span>
          <span class="text-stone-500">Security Deposit Held</span>
          <span class="text-right font-mono font-semibold text-amber-700">${{ inv.depositHeld.toFixed(2) }}</span>
          <span class="text-stone-500">Net Paid</span>
          <span class="text-right font-mono font-semibold text-emerald-700">${{ inv.netCollected.toFixed(2) }}</span>
          <span class="border-t border-stone-200 pt-1 font-semibold text-stone-800">Balance Due</span>
          <span class="border-t border-stone-200 pt-1 text-right font-mono font-bold text-[#C2511A]">${{ inv.balanceDue.toFixed(2) }}</span>
        </div>
      </div>
    </div>

    <template #footer>
      <button
        type="button"
        @click="emit('close')"
        class="rounded-md border border-stone-300 px-4 py-2 text-xs font-semibold text-stone-700 hover:bg-stone-100"
      >
        Close
      </button>
      <button
        type="button"
        @click="handlePrint"
        class="inline-flex items-center gap-1.5 rounded-md bg-[#121316] px-4 py-2 text-xs font-semibold text-white hover:bg-[#C2511A] transition"
      >
        <Printer class="h-3.5 w-3.5" />
        Print / Save PDF
      </button>
    </template>
  </ModalDialog>
</template>
