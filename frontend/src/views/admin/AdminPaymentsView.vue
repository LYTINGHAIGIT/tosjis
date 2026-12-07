<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { Plus, Trash2, Search } from 'lucide-vue-next'
import { useAdminStore } from '@/stores/admin'
import { useToastStore } from '@/stores/toast'
import ModalDialog from '@/components/ModalDialog.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { formatRentalRef } from '@/utils/rental'

const admin = useAdminStore()
const toast = useToastStore()

const search = ref('')
const modalOpen = ref(false)
const saving = ref(false)

const filteredPayments = computed(() => {
  const q = search.value.trim().toLowerCase()
  if (!q) return admin.payments
  return admin.payments.filter((p) => {
    const ref = formatRentalRef(p.rental, p.RentalID).toLowerCase()
    const hay = [
      ref,
      `#${p.PaymentID}`,
      p.rental?.customer?.FirstName,
      p.rental?.customer?.LastName,
      p.rental?.vehicle?.Make,
      p.rental?.vehicle?.Model,
      p.rental?.vehicle?.LicensePlate,
      p.PaymentMethod,
      p.TransactionType,
    ]
      .filter(Boolean)
      .join(' ')
      .toLowerCase()
    return hay.includes(q)
  })
})

const form = reactive({
  RentalID: '',
  Amount: '',
  PaymentMethod: 'Credit Card',
  TransactionType: 'RentalFee',
})

const totals = computed(() => {
  let collected = 0
  let refunds = 0
  let deposits = 0
  admin.payments.forEach((p) => {
    const amt = Number(p.Amount || 0)
    if (p.TransactionType === 'Refund') {
      refunds += amt
    } else {
      collected += amt
      if (p.TransactionType === 'Deposit') deposits += amt
    }
  })
  return { collected, refunds, deposits, net: collected - refunds }
})

function openModal() {
  Object.assign(form, {
    RentalID: admin.rentals[0]?.RentalID || '',
    Amount: '',
    PaymentMethod: 'Credit Card',
    TransactionType: 'RentalFee',
  })
  modalOpen.value = true
}

async function handleSave() {
  if (!form.RentalID) {
    toast.show('No rental selected. Create a rental first.', 'error')
    return
  }
  saving.value = true
  try {
    await admin.createPayment({
      RentalID: Number(form.RentalID),
      Amount: Number(form.Amount),
      PaymentMethod: form.PaymentMethod,
      TransactionType: form.TransactionType,
    })
    toast.show('Payment recorded.')
    modalOpen.value = false
  } catch (err) {
    toast.error(err, 'Could not record payment.')
  } finally {
    saving.value = false
  }
}

async function handleDelete(p) {
  if (!window.confirm(`Delete payment #${p.PaymentID} ($${p.Amount})?`)) return
  try {
    await admin.deletePayment(p.PaymentID)
    toast.show('Payment deleted.', 'info')
  } catch (err) {
    toast.error(err, 'Could not delete payment.')
  }
}

onMounted(async () => {
  await Promise.all([admin.fetchPayments(), admin.fetchRentals()])
})
</script>

<template>
  <div class="space-y-5">
    <!-- Summary Strip -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
      <div class="rounded-xl border border-stone-200 bg-white p-4">
        <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Net Collected</p>
        <p class="mt-1 font-mono text-2xl font-bold text-stone-950">${{ totals.net.toFixed(2) }}</p>
      </div>
      <div class="rounded-xl border border-stone-200 bg-white p-4">
        <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Deposits Recorded</p>
        <p class="mt-1 font-mono text-2xl font-bold text-amber-700">${{ totals.deposits.toFixed(2) }}</p>
      </div>
      <div class="rounded-xl border border-stone-200 bg-white p-4">
        <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Refunds Issued</p>
        <p class="mt-1 font-mono text-2xl font-bold text-rose-700">${{ totals.refunds.toFixed(2) }}</p>
      </div>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <div class="relative">
        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" />
        <input
          v-model="search"
          type="text"
          placeholder="Search TJ-2026-0001, customer, plate..."
          class="w-72 rounded-md border border-stone-300 bg-white py-2 pl-9 pr-3 text-sm focus:border-[#C2511A] focus:outline-none"
        />
      </div>

      <button
        type="button"
        @click="openModal"
        class="inline-flex items-center gap-1.5 rounded-md bg-[#C2511A] px-4 py-2 text-xs font-semibold text-white hover:bg-[#A64212] transition"
      >
        <Plus class="h-4 w-4" />
        Record Payment
      </button>
    </div>

    <!-- Ledger Table -->
    <div class="overflow-hidden rounded-xl border border-stone-200 bg-white">
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-stone-200 text-left text-sm">
          <thead class="bg-stone-50 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
            <tr>
              <th class="px-5 py-3">Payment ID</th>
              <th class="px-5 py-3">Date</th>
              <th class="px-5 py-3">Rental / Customer</th>
              <th class="px-5 py-3">Method</th>
              <th class="px-5 py-3">Type</th>
              <th class="px-5 py-3 text-right">Amount</th>
              <th class="px-5 py-3 text-right">Action</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-stone-200 bg-white">
            <tr v-for="p in filteredPayments" :key="p.PaymentID" class="hover:bg-stone-50/70">
              <td class="px-5 py-3.5 font-mono text-xs text-stone-500">#{{ p.PaymentID }}</td>
              <td class="px-5 py-3.5 font-mono text-xs text-stone-600">{{ String(p.PaymentDate).slice(0, 16).replace('T', ' ') }}</td>
              <td class="px-5 py-3.5 text-xs">
                <div class="font-medium text-stone-900">
                  <span class="font-mono font-semibold text-stone-950">{{ formatRentalRef(p.rental, p.RentalID) }}</span>
                  · {{ p.rental?.customer?.FirstName }} {{ p.rental?.customer?.LastName }}
                </div>
                <div class="font-mono text-stone-400">
                  {{ p.rental?.vehicle?.Make }} {{ p.rental?.vehicle?.Model }} ({{ p.rental?.vehicle?.LicensePlate }})
                </div>
              </td>
              <td class="px-5 py-3.5 text-xs text-stone-700">{{ p.PaymentMethod }}</td>
              <td class="px-5 py-3.5"><StatusBadge :value="p.TransactionType" /></td>
              <td
                class="px-5 py-3.5 text-right font-mono font-semibold"
                :class="p.TransactionType === 'Refund' ? 'text-rose-700' : 'text-stone-950'"
              >
                {{ p.TransactionType === 'Refund' ? '-' : '' }}${{ Number(p.Amount).toFixed(2) }}
              </td>
              <td class="px-5 py-3.5 text-right">
                <button
                  type="button"
                  @click="handleDelete(p)"
                  class="rounded p-1.5 text-stone-400 hover:bg-rose-50 hover:text-rose-700 transition"
                >
                  <Trash2 class="h-4 w-4" />
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <ModalDialog :open="modalOpen" title="Record Payment Transaction" max-width="max-w-md" @close="modalOpen = false">
      <form id="payment-form" @submit.prevent="handleSave" class="space-y-4">
        <div
          v-if="admin.rentals.length === 0"
          class="rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs font-medium text-amber-900"
        >
          No rentals available yet. Create a rental before recording a payment.
        </div>
        <div>
          <label class="block text-xs font-semibold text-stone-700">Rental</label>
          <select v-model="form.RentalID" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm">
            <option v-for="r in admin.rentals" :key="r.RentalID" :value="r.RentalID">
              {{ formatRentalRef(r) }} — {{ r.customer?.FirstName }} {{ r.customer?.LastName }} ({{ r.vehicle?.Make }} {{ r.vehicle?.Model }})
            </option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-semibold text-stone-700">Transaction Type</label>
          <select v-model="form.TransactionType" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm">
            <option value="Deposit">Deposit</option>
            <option value="RentalFee">RentalFee</option>
            <option value="LateFee">LateFee</option>
            <option value="DamageFee">DamageFee</option>
            <option value="Refund">Refund</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-semibold text-stone-700">Payment Method</label>
          <select v-model="form.PaymentMethod" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm">
            <option value="Credit Card">Credit Card</option>
            <option value="Bank Transfer">Bank Transfer</option>
            <option value="ABA KHQR">ABA KHQR</option>
            <option value="Cash">Cash</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-semibold text-stone-700">Amount ($)</label>
          <input v-model.number="form.Amount" type="number" step="0.01" min="0.01" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 font-mono text-sm" />
        </div>
      </form>
      <template #footer>
        <button type="button" @click="modalOpen = false" class="rounded-md border border-stone-300 px-4 py-2 text-xs font-semibold text-stone-700">Cancel</button>
        <button type="submit" form="payment-form" :disabled="saving || !form.RentalID" class="rounded-md bg-[#C2511A] px-4 py-2 text-xs font-semibold text-white disabled:opacity-60">
          {{ saving ? 'Saving...' : 'Record Payment' }}
        </button>
      </template>
    </ModalDialog>
  </div>
</template>
