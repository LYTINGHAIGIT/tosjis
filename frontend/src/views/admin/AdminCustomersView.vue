<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { Plus, Search, Pencil, Trash2, ShieldCheck } from 'lucide-vue-next'
import { useAdminStore } from '@/stores/admin'
import { useToastStore } from '@/stores/toast'
import ModalDialog from '@/components/ModalDialog.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { parseServerDateTime } from '@/utils/date'

const admin = useAdminStore()
const toast = useToastStore()

const search = ref('')
const modalOpen = ref(false)
const saving = ref(false)
const editingId = ref(null)

function localOffsetDate(yearsOffset, daysOffset = 0) {
  const d = new Date()
  d.setFullYear(d.getFullYear() + yearsOffset)
  d.setDate(d.getDate() + daysOffset)
  const y = d.getFullYear()
  const m = String(d.getMonth() + 1).padStart(2, '0')
  const day = String(d.getDate()).padStart(2, '0')
  return `${y}-${m}-${day}`
}

const maxDob = localOffsetDate(-18)
const minLicenseExpiry = localOffsetDate(0, 1)

const form = reactive({
  FirstName: '',
  LastName: '',
  Email: '',
  Phone: '',
  DateOfBirth: '',
  DriverLicenseNumber: '',
  LicenseExpiryDate: '',
  Address: '',
  City: 'Phnom Penh',
  Country: 'Cambodia',
})

const filtered = computed(() => {
  const term = search.value.trim().toLowerCase()
  if (!term) return admin.customers
  return admin.customers.filter((c) =>
    `${c.FirstName} ${c.LastName} ${c.Email} ${c.Phone} ${c.DriverLicenseNumber}`.toLowerCase().includes(term)
  )
})

function openCreate() {
  editingId.value = null
  Object.assign(form, {
    FirstName: '',
    LastName: '',
    Email: '',
    Phone: '',
    DateOfBirth: '',
    DriverLicenseNumber: '',
    LicenseExpiryDate: '',
    Address: '',
    City: 'Phnom Penh',
    Country: 'Cambodia',
  })
  modalOpen.value = true
}

function openEdit(c) {
  editingId.value = c.CustomerID
  Object.assign(form, {
    FirstName: c.FirstName,
    LastName: c.LastName,
    Email: c.Email,
    Phone: c.Phone,
    DateOfBirth: c.DateOfBirth,
    DriverLicenseNumber: c.DriverLicenseNumber,
    LicenseExpiryDate: c.LicenseExpiryDate,
    Address: c.Address,
    City: c.City,
    Country: c.Country,
  })
  modalOpen.value = true
}

async function handleSave() {
  saving.value = true
  try {
    if (editingId.value) {
      await admin.updateCustomer(editingId.value, form)
      toast.show('Customer updated.')
    } else {
      await admin.createCustomer(form)
      toast.show('Customer created.')
    }
    modalOpen.value = false
  } catch (err) {
    toast.error(err, 'Could not save customer.')
  } finally {
    saving.value = false
  }
}

async function handleDelete(c) {
  if (!window.confirm(`Delete customer ${c.FirstName} ${c.LastName}?`)) return
  try {
    await admin.deleteCustomer(c.CustomerID)
    toast.show('Customer removed.', 'info')
  } catch (err) {
    toast.error(err, 'Cannot delete customer.')
  }
}

function isSuspended(c) {
  const dt = parseServerDateTime(c?.BookingSuspendedUntil)
  return Boolean(dt && dt > new Date())
}

function customerStatus(c) {
  if (c.IsBanned) return 'Banned'
  if (isSuspended(c)) return 'Suspended'
  return 'Active'
}

function formatSuspendedUntil(raw) {
  const dt = parseServerDateTime(raw)
  if (!dt) return String(raw || '')
  return dt.toLocaleString(undefined, { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' })
}

async function handleUnban(c) {
  if (!window.confirm(`Lift the 72-hour booking suspension/ban for ${c.FirstName} ${c.LastName} and restore online booking access?`)) return
  try {
    await admin.unbanCustomer(c.CustomerID)
    toast.show(`Lifted booking suspension for ${c.FirstName} ${c.LastName}.`)
  } catch (err) {
    toast.error(err, 'Could not lift suspension.')
  }
}

onMounted(() => admin.fetchCustomers())
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <div class="relative">
        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" />
        <input
          v-model="search"
          type="text"
          placeholder="Search name, email, license..."
          class="w-72 rounded-md border border-stone-300 bg-white py-2 pl-9 pr-3 text-sm focus:border-[#C2511A] focus:outline-none"
        />
      </div>

      <button
        type="button"
        @click="openCreate"
        class="inline-flex items-center gap-1.5 rounded-md bg-[#C2511A] px-4 py-2 text-xs font-semibold text-white hover:bg-[#A64212] transition"
      >
        <Plus class="h-4 w-4" />
        Add Customer
      </button>
    </div>

    <div class="overflow-hidden rounded-xl border border-stone-200 bg-white">
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-stone-200 text-left text-sm">
          <thead class="bg-stone-50 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
            <tr>
              <th class="px-5 py-3">Driver</th>
              <th class="px-5 py-3">Contact</th>
              <th class="px-5 py-3">License</th>
              <th class="px-5 py-3">Location</th>
              <th class="px-5 py-3">Rentals / Cancels</th>
              <th class="px-5 py-3">Status</th>
              <th class="px-5 py-3 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-stone-200 bg-white">
            <tr v-for="c in filtered" :key="c.CustomerID" class="hover:bg-stone-50/70">
              <td class="px-5 py-3.5">
                <div class="font-semibold text-stone-950">{{ c.FirstName }} {{ c.LastName }}</div>
                <div class="font-mono text-[11px] text-stone-400">DOB {{ c.DateOfBirth }}</div>
              </td>
              <td class="px-5 py-3.5 text-xs">
                <div class="text-stone-800">{{ c.Email }}</div>
                <div class="font-mono text-stone-500">{{ c.Phone }}</div>
              </td>
              <td class="px-5 py-3.5 font-mono text-xs">
                <div class="font-medium text-stone-900">{{ c.DriverLicenseNumber }}</div>
                <div class="text-stone-400">Exp {{ c.LicenseExpiryDate }}</div>
              </td>
              <td class="px-5 py-3.5 text-xs text-stone-600">{{ c.City }}, {{ c.Country }}</td>
              <td class="px-5 py-3.5 font-mono text-xs">
                <div class="font-semibold text-stone-800">{{ c.rentals_count ?? 0 }} total</div>
                <div
                  v-if="(c.cancelled_rentals_count ?? 0) > 0 || (c.QuickCancelCount ?? 0) > 0"
                  class="text-[11px]"
                  :class="(c.cancelled_rentals_count ?? 0) >= 3 ? 'font-semibold text-rose-700' : 'text-stone-500'"
                >
                  {{ c.cancelled_rentals_count ?? 0 }} cancelled<span v-if="(c.QuickCancelCount ?? 0) > 0"> · {{ c.QuickCancelCount }}/3 quick</span>
                </div>
              </td>
              <td class="px-5 py-3.5">
                <StatusBadge :value="customerStatus(c)" />
                <p v-if="isSuspended(c)" class="mt-1 font-mono text-[11px] text-amber-800">
                  Until {{ formatSuspendedUntil(c.BookingSuspendedUntil) }}
                </p>
                <p v-else-if="c.IsBanned && c.BanReason" class="mt-1 max-w-[180px] truncate text-[11px] text-rose-700" :title="c.BanReason">
                  {{ c.BanReason }}
                </p>
              </td>
              <td class="px-5 py-3.5 text-right whitespace-nowrap">
                <button
                  v-if="isSuspended(c) || c.IsBanned"
                  type="button"
                  title="Lift booking suspension / Unban customer"
                  @click="handleUnban(c)"
                  class="inline-flex items-center gap-1 rounded border border-emerald-200 bg-emerald-50 px-2 py-1 text-[11px] font-semibold text-emerald-800 hover:bg-emerald-100 mr-1"
                >
                  <ShieldCheck class="h-3.5 w-3.5" />
                  Unban
                </button>
                <button type="button" @click="openEdit(c)" class="rounded p-1.5 text-stone-500 hover:bg-stone-100 hover:text-stone-900">
                  <Pencil class="h-4 w-4" />
                </button>
                <button type="button" @click="handleDelete(c)" class="ml-1 rounded p-1.5 text-stone-400 hover:bg-rose-50 hover:text-rose-700">
                  <Trash2 class="h-4 w-4" />
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <ModalDialog :open="modalOpen" :title="editingId ? 'Edit Customer' : 'Add Customer'" @close="modalOpen = false">
      <form id="customer-form" @submit.prevent="handleSave" class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
        <div>
          <label class="block text-xs font-semibold text-stone-700">First Name</label>
          <input v-model="form.FirstName" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm" />
        </div>
        <div>
          <label class="block text-xs font-semibold text-stone-700">Last Name</label>
          <input v-model="form.LastName" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm" />
        </div>
        <div>
          <label class="block text-xs font-semibold text-stone-700">Email</label>
          <input v-model="form.Email" type="email" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm" />
        </div>
        <div>
          <label class="block text-xs font-semibold text-stone-700">Phone</label>
          <input v-model="form.Phone" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 font-mono text-sm" />
        </div>
        <div>
          <label class="block text-xs font-semibold text-stone-700">Date of Birth</label>
          <input v-model="form.DateOfBirth" type="date" :max="maxDob" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 font-mono text-xs" />
        </div>
        <div>
          <label class="block text-xs font-semibold text-stone-700">Driver License #</label>
          <input v-model="form.DriverLicenseNumber" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 font-mono text-sm" />
        </div>
        <div>
          <label class="block text-xs font-semibold text-stone-700">License Expiry Date</label>
          <input v-model="form.LicenseExpiryDate" type="date" :min="editingId ? undefined : minLicenseExpiry" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 font-mono text-xs" />
        </div>
        <div>
          <label class="block text-xs font-semibold text-stone-700">City</label>
          <input v-model="form.City" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm" />
        </div>
        <div class="sm:col-span-2">
          <label class="block text-xs font-semibold text-stone-700">Address</label>
          <input v-model="form.Address" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm" />
        </div>
        <div class="sm:col-span-2">
          <label class="block text-xs font-semibold text-stone-700">Country</label>
          <input v-model="form.Country" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm" />
        </div>
      </form>
      <template #footer>
        <button type="button" @click="modalOpen = false" class="rounded-md border border-stone-300 px-4 py-2 text-xs font-semibold text-stone-700">Cancel</button>
        <button type="submit" form="customer-form" :disabled="saving" class="rounded-md bg-[#C2511A] px-4 py-2 text-xs font-semibold text-white">
          {{ saving ? 'Saving...' : 'Save Customer' }}
        </button>
      </template>
    </ModalDialog>
  </div>
</template>
