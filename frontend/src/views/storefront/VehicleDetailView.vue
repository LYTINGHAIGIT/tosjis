<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { ArrowLeft, Calendar, Check, FileText, MapPin, ShieldCheck } from 'lucide-vue-next'
import { useCatalogStore } from '@/stores/catalog'
import { useAuthStore } from '@/stores/auth'
import { useBookingsStore } from '@/stores/bookings'
import { useToastStore } from '@/stores/toast'
import ModalDialog from '@/components/ModalDialog.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import AvailabilityCalendar from '@/components/AvailabilityCalendar.vue'
import { localDateString, parseServerDateTime } from '@/utils/date'
import { formatRentalRef } from '@/utils/rental'

const route = useRoute()
const router = useRouter()
const catalog = useCatalogStore()
const auth = useAuthStore()
const bookings = useBookingsStore()
const toast = useToastStore()

const submitting = ref(false)
const imageFailed = ref(false)
const policyModalOpen = ref(false)

const todayStr = localDateString(0)

const form = reactive({
  PickupLocationID: '',
  DropoffLocationID: '',
  PickupDate: todayStr,
  ExpectedReturnDate: localDateString(3),
  PaymentMethod: 'Credit Card',
  AcceptedTerms: false,
})

const minReturnDate = computed(() => addDaysIso(form.PickupDate || todayStr, 1))

watch(
  () => form.PickupDate,
  (newPickup) => {
    if (newPickup) {
      const nextMin = addDaysIso(newPickup, 1)
      if (form.ExpectedReturnDate < nextMin) {
        form.ExpectedReturnDate = nextMin
      }
    }
  }
)

const vehicle = computed(() => catalog.currentVehicle)

const isVehicleDisabled = computed(() =>
  vehicle.value?.Status === 'Maintenance' || vehicle.value?.Status === 'Retired'
)

const durationPresets = [
  { label: '1 Day', days: 1 },
  { label: '3 Days', days: 3 },
  { label: '1 Week', days: 7 },
  { label: '1 Month', days: 30 },
  { label: '1 Year', days: 365 },
]

function addDaysIso(baseIso, days) {
  const [y, m, d] = (baseIso || todayStr).split('-').map(Number)
  const dt = new Date(Date.UTC(y, m - 1, d + days))
  return dt.toISOString().slice(0, 10)
}

function applyDurationPreset(days) {
  const start = form.PickupDate && form.PickupDate >= todayStr ? form.PickupDate : todayStr
  form.PickupDate = start
  form.ExpectedReturnDate = addDaysIso(start, days)
}

const suspendedUntil = computed(() => {
  const dt = parseServerDateTime(auth.user?.customer?.BookingSuspendedUntil)
  return !dt || dt <= new Date() ? null : dt
})

const rentalDays = computed(() => {
  if (!form.PickupDate || !form.ExpectedReturnDate) return 1
  const start = new Date(form.PickupDate)
  const end = new Date(form.ExpectedReturnDate)
  const diff = Math.round((end - start) / (1000 * 60 * 60 * 24))
  return Math.max(1, diff)
})

const dailyRate = computed(() => Number(vehicle.value?.DailyRate || 0))
const depositAmount = computed(() => Number(vehicle.value?.DepositAmount || 0))
const estimatedTotal = computed(() => (rentalDays.value * dailyRate.value).toFixed(2))

const specRows = computed(() => {
  if (!vehicle.value) return []
  return [
    { label: 'Category', value: vehicle.value.category?.CategoryName },
    { label: 'Model Year', value: vehicle.value.ManufactureYear },
    { label: 'License Plate', value: vehicle.value.LicensePlate, mono: true },
    { label: 'VIN', value: vehicle.value.VIN, mono: true },
    { label: 'Odometer', value: `${Number(vehicle.value.CurrentMileage).toLocaleString()} km`, mono: true },
    { label: 'Fuel Type', value: vehicle.value.FuelType },
    { label: 'Transmission', value: vehicle.value.Transmission },
    { label: 'Condition', value: vehicle.value.Condition },
  ]
})

async function handleBooking() {
  if (!auth.isAuthenticated) {
    router.push({ name: 'login', query: { redirect: route.fullPath } })
    return
  }

  submitting.value = true
  try {
    const created = await bookings.createBooking({
      VehicleID: vehicle.value.VehicleID,
      PickupLocationID: Number(form.PickupLocationID),
      DropoffLocationID: Number(form.DropoffLocationID),
      PickupDate: form.PickupDate,
      ExpectedReturnDate: form.ExpectedReturnDate,
      PaymentMethod: form.PaymentMethod,
      AcceptedTerms: form.AcceptedTerms,
    })
    toast.show(`Rental ${formatRentalRef(created)} confirmed. View details in My Rentals.`)
    router.push({ name: 'my-bookings' })
  } catch (err) {
    toast.error(err, 'Could not complete rental.')
  } finally {
    submitting.value = false
  }
}

watch(
  () => vehicle.value,
  (v) => {
    if (v) {
      form.PickupLocationID = v.CurrentLocationID
      form.DropoffLocationID = v.CurrentLocationID
    }
  }
)

function rangeOverlapsBooked(startIso, endIso) {
  return (catalog.bookedDates || []).some((b) => {
    const s = String(b.PickupDate).slice(0, 10)
    const rawEnd = String(b.ExpectedReturnDate).slice(0, 10)
    const e = rawEnd > s ? rawEnd : addDaysIso(s, 1)
    return s < endIso && e > startIso
  })
}

function findNextOpenDates() {
  for (let offset = 0; offset <= 365; offset++) {
    const start = addDaysIso(todayStr, offset)
    const end3 = addDaysIso(start, 3)
    if (!rangeOverlapsBooked(start, end3)) {
      return [start, end3]
    }
    const end1 = addDaysIso(start, 1)
    if (!rangeOverlapsBooked(start, end1)) {
      return [start, end1]
    }
  }
  return [todayStr, localDateString(3)]
}

async function loadVehicle(id) {
  imageFailed.value = false
  form.AcceptedTerms = false
  await catalog.fetchVehicle(id)
  if (rangeOverlapsBooked(form.PickupDate, form.ExpectedReturnDate)) {
    const [nextStart, nextEnd] = findNextOpenDates()
    form.PickupDate = nextStart
    form.ExpectedReturnDate = nextEnd
  }
}

watch(
  () => route.params.id,
  (newId) => {
    if (newId) loadVehicle(newId)
  }
)

onMounted(async () => {
  await Promise.all([
    catalog.fetchLocations(),
    loadVehicle(route.params.id),
    auth.isAuthenticated ? auth.refreshMe().catch(() => {}) : Promise.resolve(),
  ])
})
</script>

<template>
  <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <RouterLink
      to="/fleet"
      class="inline-flex items-center gap-1.5 text-xs font-semibold text-stone-600 hover:text-stone-950 transition"
    >
      <ArrowLeft class="h-3.5 w-3.5" />
      Back to fleet
    </RouterLink>

    <div v-if="catalog.loading" class="mt-6 h-96 rounded-xl border border-stone-200 bg-white animate-pulse" />

    <div v-else-if="vehicle" class="mt-6 grid grid-cols-1 gap-8 lg:grid-cols-12">
      <!-- Left Column: Vehicle Media & Specs -->
      <div class="lg:col-span-7 space-y-6">
        <div class="overflow-hidden rounded-xl border border-stone-200 bg-white">
          <div class="relative aspect-[16/10] w-full bg-stone-100">
            <img
              v-if="vehicle.ImageUrl && !imageFailed"
              :src="vehicle.ImageUrl"
              :alt="`${vehicle.Make} ${vehicle.Model}`"
              @error="imageFailed = true"
              class="h-full w-full object-cover"
            />
            <div v-else class="flex h-full items-center justify-center text-stone-400 font-mono text-sm">
              {{ vehicle.Make }} {{ vehicle.Model }}
            </div>
            <div class="absolute left-4 top-4 flex items-center gap-2">
              <StatusBadge :value="vehicle.Status" />
              <StatusBadge :value="vehicle.Condition" />
            </div>
          </div>

          <div class="p-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
              <div>
                <p class="font-mono text-xs uppercase tracking-[0.14em] text-[#C2511A]">
                  {{ vehicle.category?.CategoryName }} · {{ vehicle.ManufactureYear }}
                </p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-stone-950 sm:text-3xl">
                  {{ vehicle.Make }} {{ vehicle.Model }}
                </h1>
                <p class="mt-2 flex items-center gap-1.5 text-sm text-stone-600">
                  <MapPin class="h-4 w-4 text-stone-400" />
                  Located at <span class="font-medium text-stone-900">{{ vehicle.current_location?.BranchName }}</span>
                  ({{ vehicle.current_location?.City }})
                </p>
              </div>

              <div class="rounded-lg border border-stone-200 bg-stone-50 px-4 py-2.5 text-right">
                <p class="font-mono text-2xl font-bold text-stone-950">${{ dailyRate.toFixed(0) }}</p>
                <p class="text-[11px] text-stone-500">per day</p>
              </div>
            </div>

            <p v-if="vehicle.Description" class="mt-5 border-t border-stone-100 pt-5 text-sm leading-relaxed text-stone-600">
              {{ vehicle.Description }}
            </p>
          </div>
        </div>

        <!-- Technical Specifications -->
        <div class="rounded-xl border border-stone-200 bg-white p-6">
          <h2 class="text-sm font-bold uppercase tracking-wider text-stone-900">Vehicle Specifications</h2>
          <dl class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-4">
            <div
              v-for="row in specRows"
              :key="row.label"
              class="rounded-lg border border-stone-100 bg-stone-50/70 p-3"
            >
              <dt class="text-[11px] font-medium text-stone-500">{{ row.label }}</dt>
              <dd
                class="mt-1 text-sm font-semibold text-stone-900 truncate"
                :class="{ 'font-mono': row.mono }"
                :title="String(row.value || '')"
              >
                {{ row.value }}
              </dd>
            </div>
          </dl>
        </div>

        <!-- Visual Availability Calendar -->
        <AvailabilityCalendar
          :booked-dates="catalog.bookedDates"
          :vehicle-status="vehicle.Status"
          v-model:pickup-date="form.PickupDate"
          v-model:return-date="form.ExpectedReturnDate"
        />

        <!-- Booked Schedule Notice -->
        <div
          v-if="catalog.bookedDates.length > 0"
          class="rounded-xl border border-amber-200 bg-amber-50/70 p-5"
        >
          <h3 class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-amber-900">
            <Calendar class="h-4 w-4" />
            Existing Booked / Active Dates
          </h3>
          <ul class="mt-2.5 space-y-1.5 font-mono text-xs text-amber-900">
            <li v-for="b in catalog.bookedDates" :key="b.RentalID">
              #{{ b.RentalID }}: {{ b.PickupDate }} → {{ b.ExpectedReturnDate }} ({{ b.RentalStatus }})
            </li>
          </ul>
        </div>
      </div>

      <!-- Right Column: Sticky Rental Calculator -->
      <div class="lg:col-span-5">
        <div class="sticky top-24 rounded-xl border border-stone-200 bg-white p-6">
          <h2 class="text-lg font-bold tracking-tight text-stone-950">Rent This Vehicle</h2>
          <p class="mt-1 text-xs text-stone-500">
            Instant online rental linked to your TosJis customer profile.
          </p>

          <form @submit.prevent="handleBooking" class="mt-5 space-y-4">
            <div class="rounded-lg border border-stone-200 bg-stone-50 px-3.5 py-3 text-xs space-y-1">
              <div class="flex items-center justify-between">
                <span class="font-semibold text-stone-700">Pickup &amp; Return Branch</span>
                <span class="font-mono text-[10px] uppercase tracking-wider text-[#C2511A]">Same-Branch Return</span>
              </div>
              <p class="font-medium text-stone-950">
                {{ vehicle.current_location?.BranchName }} ({{ vehicle.current_location?.City }})
              </p>
              <p class="text-[11px] text-stone-500 leading-relaxed">
                Vehicles must be returned to the same branch where they were picked up (ត្រូវប្រគល់ឡានត្រឡប់ទៅសាខាដើមវិញ).
              </p>
            </div>

            <div class="space-y-1.5">
              <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-stone-700">Quick Duration</span>
                <span class="font-mono text-[11px] text-stone-500">Daily · Monthly · Yearly</span>
              </div>
              <div class="flex flex-wrap gap-1.5">
                <button
                  v-for="preset in durationPresets"
                  :key="preset.days"
                  type="button"
                  @click="applyDurationPreset(preset.days)"
                  class="rounded-md border px-2.5 py-1 text-[11px] font-semibold transition"
                  :class="rentalDays === preset.days
                    ? 'border-[#C2511A] bg-[#C2511A] text-white'
                    : 'border-stone-200 bg-stone-50 text-stone-700 hover:border-stone-400'"
                >
                  {{ preset.label }}
                </button>
              </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-xs font-semibold text-stone-700">Pickup Date</label>
                <input
                  v-model="form.PickupDate"
                  type="date"
                  :min="todayStr"
                  required
                  class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 font-mono text-xs text-stone-900 focus:border-[#C2511A] focus:outline-none"
                />
              </div>
              <div>
                <label class="block text-xs font-semibold text-stone-700">Return Date (Next Morning)</label>
                <input
                  v-model="form.ExpectedReturnDate"
                  type="date"
                  :min="minReturnDate"
                  required
                  class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 font-mono text-xs text-stone-900 focus:border-[#C2511A] focus:outline-none"
                />
              </div>
            </div>

            <div>
              <label class="block text-xs font-semibold text-stone-700">Payment Method</label>
              <select
                v-model="form.PaymentMethod"
                class="mt-1 w-full rounded-md border border-stone-300 bg-white px-3 py-2 text-sm text-stone-900 focus:border-[#C2511A] focus:outline-none"
              >
                <option value="Credit Card">Credit Card</option>
                <option value="Bank Transfer">Bank Transfer</option>
                <option value="ABA KHQR">ABA KHQR</option>
                <option value="Cash">Cash at Branch</option>
              </select>
            </div>

            <!-- Online Rental Payment & Security Deposit Summary -->
            <div class="rounded-lg border border-stone-200 bg-[#F6F5F1] p-4 space-y-2.5 text-xs">
              <div class="flex items-center justify-between rounded-md border border-[#C2511A]/25 bg-white px-3 py-2.5">
                <div>
                  <span class="font-bold text-stone-950">
                    Due Online Now ({{ rentalDays }} day{{ rentalDays === 1 ? '' : 's' }} × ${{ dailyRate.toFixed(2) }})
                  </span>
                  <p class="text-[11px] text-stone-500">Pay per-day rental price online to book</p>
                </div>
                <span class="font-mono text-base font-bold text-[#C2511A]">${{ estimatedTotal }}</span>
              </div>
              <div class="flex justify-between text-stone-600 pt-1">
                <span>
                  Refundable security deposit
                  <span class="block text-[10px] text-stone-400">Paid at branch check-out · Refunded on return</span>
                </span>
                <span class="font-mono font-medium text-stone-900">${{ depositAmount.toFixed(2) }}</span>
              </div>
            </div>

            <!-- Compact Policy Trigger & Acceptance -->
            <div class="rounded-lg border border-stone-200 bg-stone-50 p-3.5 space-y-2.5">
              <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold text-stone-800">Booking Policy &amp; Terms</span>
                <button
                  type="button"
                  @click="policyModalOpen = true"
                  class="inline-flex items-center gap-1.5 rounded-md border border-stone-300 bg-white px-2.5 py-1 text-xs font-semibold text-[#C2511A] hover:border-[#C2511A] hover:bg-orange-50/40 transition"
                >
                  <FileText class="h-3.5 w-3.5" />
                  View Full Policy (EN / ខ្មែរ)
                </button>
              </div>

              <label class="flex items-start gap-2.5 border-t border-stone-200 pt-2.5 cursor-pointer">
                <input
                  v-model="form.AcceptedTerms"
                  type="checkbox"
                  required
                  class="mt-0.5 h-4 w-4 rounded border-stone-300 accent-[#C2511A]"
                />
                <span class="text-xs font-medium text-stone-900 leading-snug">
                  I read and accept all Rental Rules &amp; Terms (ខ្ញុំបានអាន និងយល់ព្រមតាមលក្ខខណ្ឌទាំងអស់)
                </span>
              </label>
            </div>

            <!-- Action States -->
            <div v-if="isVehicleDisabled" class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
              This vehicle is currently marked as <strong>{{ vehicle.Status }}</strong> and cannot be rented online right now.
            </div>

            <div
              v-else-if="auth.isAuthenticated && !auth.isCustomer"
              class="rounded-lg border border-stone-200 bg-stone-50 p-3 text-xs text-stone-700"
            >
              You are signed in with a staff/admin account. To create a walk-in rental for any customer, use
              <RouterLink to="/admin/rentals" class="font-semibold text-[#C2511A] underline">Rentals &amp; Dispatch</RouterLink>.
            </div>

            <div
              v-else-if="suspendedUntil"
              class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-xs text-rose-900"
            >
              Online booking is suspended until <strong class="font-mono">{{ suspendedUntil.toLocaleString() }}</strong> after exceeding 3 quick cancellations within 15 minutes (ផ្អាកការកក់ ៧២ ម៉ោង).
            </div>

            <div v-else class="space-y-3">
              <div
                v-if="vehicle.Status === 'Rented'"
                class="rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 text-[11px] text-sky-900"
              >
                This vehicle is currently out on an active trip. You can still rent open future dates or a yearly plan shown on the calendar.
              </div>
              <button
                type="submit"
                :disabled="submitting || (auth.isAuthenticated && !form.AcceptedTerms)"
                class="flex w-full items-center justify-center gap-2 rounded-md bg-[#C2511A] px-4 py-3 text-sm font-semibold text-white hover:bg-[#A64212] disabled:opacity-60 transition"
              >
                <Check v-if="auth.isAuthenticated" class="h-4 w-4" />
                {{
                  !auth.isAuthenticated
                    ? 'Sign in to Rent'
                    : submitting
                      ? 'Confirming Rental...'
                      : Number(estimatedTotal) > 0
                        ? `Rent & Pay $${estimatedTotal}`
                        : 'Rent Now'
                }}
              </button>
            </div>

            <p class="flex items-center gap-1.5 text-[11px] text-stone-500 pt-1">
              <ShieldCheck class="h-3.5 w-3.5 text-emerald-700 shrink-0" />
              Cancel ≤15 min: 100% refund (&gt;3 times = 72h pause) · &gt;15 min or No-show: 0% refund · Deposit paid at check-out &amp; refunded on return.
            </p>
          </form>
        </div>
      </div>
    </div>

    <!-- Full Booking Policy Modal (English on top, Khmer at bottom) -->
    <ModalDialog
      :open="policyModalOpen"
      title="TosJis Full Booking Policy"
      subtitle="Please review all terms carefully in English or Khmer before confirming your booking."
      max-width="max-w-2xl"
      @close="policyModalOpen = false"
    >
      <div class="space-y-6">
        <!-- English Section (Top) -->
        <section class="space-y-3">
          <div class="flex items-center justify-between border-b border-stone-200 pb-2">
            <h4 class="text-xs font-bold uppercase tracking-[0.14em] text-stone-950">English Policy</h4>
            <span class="font-mono text-[10px] uppercase tracking-wider text-stone-400">EN</span>
          </div>
          <ol class="space-y-2.5 text-xs leading-relaxed text-stone-700 list-decimal pl-4">
            <li>
              <strong class="text-stone-950">Online Payment &amp; Cancel within 15 minutes:</strong>
              Online bookings pay the per-day rental price (<strong>Daily Rate × Days</strong>) upfront. Cancelling within 15 minutes receives a <strong>100% refund</strong> with no fee. However, if you cancel within 15 minutes <strong>more than 3 times</strong>, your account will be suspended from online booking for <strong>72 hours</strong>.
            </li>
            <li>
              <strong class="text-stone-950">Cancel after 15 minutes:</strong>
              <strong>0% refund</strong> — the company retains 100% of the rental fee paid.
            </li>
            <li>
              <strong class="text-stone-950">No-Show (failure to pick up without notice):</strong>
              <strong>0% refund</strong> — 100% of the rental fee is forfeited.
            </li>
            <li>
              <strong class="text-stone-950">Check-Out Security Deposit &amp; Vehicle Damage:</strong>
              At branch check-out, the customer pays the refundable <strong>Security Deposit</strong>. When the vehicle is returned undamaged, <strong>100% of the Security Deposit is refunded</strong> and the company keeps only the per-day rental fee. If the vehicle suffers any damage, the customer is responsible for <strong>100% of the full repair cost</strong>.
            </li>
            <li>
              <strong class="text-stone-950">Pickup ID &amp; Handover Evidence:</strong>
              You must present your original <strong>National ID</strong> (Cambodian citizens) or <strong>Passport</strong> (foreign visitors) at pickup. Staff will photograph the car exterior, start mileage (km), fuel level, and ID document as handover evidence.
            </li>
            <li>
              <strong class="text-stone-950">Same-Branch Return:</strong>
              Vehicles booked at a branch must be returned to that exact same branch to keep garage capacity balanced across our network.
            </li>
          </ol>
        </section>

        <!-- Khmer Section (Bottom) -->
        <section class="space-y-3 border-t border-stone-200 pt-5" style="font-family: 'Kantumruy Pro', 'Plus Jakarta Sans', sans-serif;">
          <div class="flex items-center justify-between border-b border-stone-200 pb-2">
            <h4 class="text-xs font-bold text-stone-950">គោលការណ៍ និងលក្ខខណ្ឌការកក់ឡាន (ភាសាខ្មែរ)</h4>
            <span class="font-mono text-[10px] uppercase tracking-wider text-stone-400">KH</span>
          </div>
          <ol class="space-y-2.5 text-xs leading-relaxed text-stone-700 list-decimal pl-4">
            <li>
              <strong class="text-stone-950">ការបង់ប្រាក់តាមអនឡាញ និងលុបចោលក្នុង ១៥ នាទី៖</strong>
              ភ្ញៀវបង់ថ្លៃជួលតាមថ្ងៃ (<strong>តម្លៃជួល/ថ្ងៃ × ចំនួនថ្ងៃ</strong>) ពេលកក់អនឡាញ។ បើលុបចោលក្នុងរយៈពេល ១៥ នាទី ភ្ញៀវទទួលបានប្រាក់វិញ <strong>១០០%</strong>។ ប៉ុន្តែប្រសិនបើលុបចោលក្នុង ១៥ នាទី <strong>លើសពី ៣ ដង</strong> គណនីនឹងត្រូវផ្អាកការកក់រយៈពេល <strong>៧២ ម៉ោង</strong>។
            </li>
            <li>
              <strong class="text-stone-950">លុបចោលក្រោយ ១៥ នាទី៖</strong>
              ក្រុមហ៊ុននឹងកាត់ប្រាក់ថ្លៃជួល <strong>១០០%</strong> — <strong>មិនប្រគល់ជូនវិញទេ (០%)</strong>។
            </li>
            <li>
              <strong class="text-stone-950">មិនមកទទួលឡានដោយមិនជូនដំណឹង (No-Show)៖</strong>
              ប្រាក់ថ្លៃជួលនឹង <strong>មិនត្រូវបានប្រគល់ជូនវិញទេ (០%)</strong>។
            </li>
            <li>
              <strong class="text-stone-950">ប្រាក់តម្កល់ពេលទទួលឡាន (Deposit) និងការខូចខាត៖</strong>
              ពេលមកទទួលឡាន (Check-Out) ភ្ញៀវត្រូវបង់ <strong>ប្រាក់តម្កល់ធានា (Security Deposit)</strong>។ ពេលប្រគល់ឡានវិញដោយគ្មានការខូចខាត ក្រុមហ៊ុននឹងប្រគល់ <strong>ប្រាក់តម្កល់វិញ ១០០%</strong> ហើយរក្សាទុកតែថ្លៃជួលតាមថ្ងៃ។ បើធ្វើឱ្យខូចខាតរថយន្ត ភ្ញៀវត្រូវសងថ្លៃជួសជុលពេញលេញ <strong>១០០%</strong>។
            </li>
            <li>
              <strong class="text-stone-950">ឯកសារពេលទទួលឡាន និងភស្តុតាង៖</strong>
              ភ្ញៀវត្រូវបង្ហាញ <strong>អត្តសញ្ញាណប័ណ្ណ</strong> (សម្រាប់ជនជាតិខ្មែរ) ឬ <strong>លិខិតឆ្លងដែន (Passport)</strong> (សម្រាប់ជនបរទេស) នៅពេលទទួលឡាន។ បុគ្គលិកនឹងថតរូបរថយន្ត គីឡូម៉ែត្រចាប់ផ្តើម កម្រិតសាំង និងអត្តសញ្ញាណប័ណ្ណ/Passport ទុកជាភស្តុតាង។
            </li>
            <li>
              <strong class="text-stone-950">ការប្រគល់ឡាននៅសាខាដើម៖</strong>
              នៅពេលកក់នៅសាខាណាមួយ ភ្ញៀវត្រូវប្រគល់រថយន្តត្រឡប់មកសាខាដដែលនោះវិញ ដើម្បីការពារការពេញចំណតសាខា។
            </li>
          </ol>
        </section>
      </div>

      <template #footer>
        <button
          type="button"
          @click="policyModalOpen = false"
          class="rounded-md border border-stone-300 px-4 py-2 text-xs font-semibold text-stone-700"
        >
          Close
        </button>
        <button
          type="button"
          @click="form.AcceptedTerms = true; policyModalOpen = false"
          class="rounded-md bg-[#C2511A] px-4 py-2 text-xs font-semibold text-white hover:bg-[#A64212] transition"
        >
          Accept Policy &amp; Close
        </button>
      </template>
    </ModalDialog>
  </div>
</template>
