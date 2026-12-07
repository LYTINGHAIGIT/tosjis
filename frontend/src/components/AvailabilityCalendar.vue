<script setup>
import { computed, ref, watch } from 'vue'
import { ChevronLeft, ChevronRight, CalendarDays } from 'lucide-vue-next'

const props = defineProps({
  bookedDates: {
    type: Array,
    default: () => [],
  },
  pickupDate: {
    type: String,
    default: '',
  },
  returnDate: {
    type: String,
    default: '',
  },
  vehicleStatus: {
    type: String,
    default: 'Available',
  },
})

const emit = defineEmits(['update:pickupDate', 'update:returnDate'])

const now = new Date()
const todayStr = formatIso(now.getFullYear(), now.getMonth(), now.getDate())
const currentYear = now.getFullYear()
const yearOptions = [currentYear, currentYear + 1, currentYear + 2, currentYear + 3]
const monthNames = [
  'January', 'February', 'March', 'April', 'May', 'June',
  'July', 'August', 'September', 'October', 'November', 'December',
]
const weekdays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']

function parseIso(str) {
  if (!str) return null
  const [y, m, d] = str.split('-').map(Number)
  if (!y || !m || !d) return null
  return new Date(y, m - 1, d)
}

function addDaysIso(isoStr, days) {
  const [y, m, d] = String(isoStr).split('-').map(Number)
  const dt = new Date(Date.UTC(y, m - 1, d + days))
  return dt.toISOString().slice(0, 10)
}

function formatIso(year, monthIndex, day) {
  const m = String(monthIndex + 1).padStart(2, '0')
  const d = String(day).padStart(2, '0')
  return `${year}-${m}-${d}`
}

const initDate = parseIso(props.pickupDate) || now
const viewYear = ref(initDate.getFullYear())
const viewMonth = ref(initDate.getMonth())
const pickingReturn = ref(false)
const rangeError = ref('')

watch(() => props.pickupDate, (val) => {
  const dt = parseIso(val)
  if (dt && !pickingReturn.value) {
    viewYear.value = Math.min(currentYear + 3, Math.max(currentYear, dt.getFullYear()))
    viewMonth.value = dt.getMonth()
  }
})

const normalizedRanges = computed(() =>
  (props.bookedDates || []).map((b) => {
    const start = String(b.PickupDate).slice(0, 10)
    const end = String(b.ExpectedReturnDate).slice(0, 10)
    return {
      start,
      effectiveEnd: end > start ? end : addDaysIso(start, 1),
      status: b.RentalStatus,
    }
  })
)

const isFleetDisabled = computed(() =>
  props.vehicleStatus === 'Maintenance' || props.vehicleStatus === 'Retired'
)

function isDateBooked(iso) {
  return normalizedRanges.value.some((r) => iso >= r.start && iso < r.effectiveEnd)
}

function rangeHasBooking(startIso, endExclusiveIso) {
  return normalizedRanges.value.some((r) => r.start < endExclusiveIso && r.effectiveEnd > startIso)
}

const calendarCells = computed(() => {
  const firstDay = new Date(viewYear.value, viewMonth.value, 1).getDay()
  const daysInMonth = new Date(viewYear.value, viewMonth.value + 1, 0).getDate()
  const cells = []

  const effectiveReturn =
    props.pickupDate && props.returnDate && props.returnDate > props.pickupDate
      ? props.returnDate
      : props.pickupDate
        ? addDaysIso(props.pickupDate, 1)
        : ''
  const lastRentedIso = effectiveReturn ? addDaysIso(effectiveReturn, -1) : ''

  for (let i = 0; i < firstDay; i++) {
    cells.push({ empty: true, key: `pad-${i}` })
  }

  for (let day = 1; day <= daysInMonth; day++) {
    const iso = formatIso(viewYear.value, viewMonth.value, day)
    const past = iso < todayStr
    const booked = isFleetDisabled.value || isDateBooked(iso)
    const isStart = props.pickupDate === iso
    const isEnd = lastRentedIso === iso
    const inRange = Boolean(
      props.pickupDate &&
      effectiveReturn &&
      iso >= props.pickupDate &&
      iso < effectiveReturn
    )

    cells.push({
      empty: false,
      key: iso,
      day,
      iso,
      past,
      booked,
      disabled: past || booked,
      isStart,
      isEnd,
      inRange,
    })
  }

  return cells
})

const monthSummary = computed(() => {
  const activeDays = calendarCells.value.filter((c) => !c.empty && !c.past)
  const unavailableCount = activeDays.filter((c) => c.booked).length
  const availableCount = activeDays.length - unavailableCount
  return { availableCount, unavailableCount }
})

function prevMonth() {
  if (viewYear.value === currentYear && viewMonth.value === now.getMonth()) return
  if (viewMonth.value === 0) {
    viewMonth.value = 11
    viewYear.value -= 1
  } else {
    viewMonth.value -= 1
  }
}

function nextMonth() {
  if (viewYear.value === currentYear + 3 && viewMonth.value === 11) return
  if (viewMonth.value === 11) {
    viewMonth.value = 0
    viewYear.value += 1
  } else {
    viewMonth.value += 1
  }
}

function selectDay(cell) {
  if (cell.disabled) return
  rangeError.value = ''

  if (!pickingReturn.value || !props.pickupDate || cell.iso < props.pickupDate) {
    const nextMorning = addDaysIso(cell.iso, 1)
    if (rangeHasBooking(cell.iso, nextMorning)) {
      rangeError.value = 'Selected day overlaps an unavailable rental.'
      return
    }
    emit('update:pickupDate', cell.iso)
    emit('update:returnDate', nextMorning)
    pickingReturn.value = true
    return
  }

  const nextMorning = addDaysIso(cell.iso, 1)
  if (rangeHasBooking(props.pickupDate, nextMorning)) {
    rangeError.value = 'Selected dates overlap an unavailable rental. Pick an open range.'
    return
  }

  emit('update:returnDate', nextMorning)
  pickingReturn.value = false
}

function tileClasses(cell) {
  if (cell.past) {
    return 'bg-stone-100 text-stone-400 border-stone-200/70 cursor-not-allowed'
  }
  if (cell.booked) {
    return 'bg-rose-50 text-rose-700 border-rose-200 line-through cursor-not-allowed'
  }
  if (cell.isStart || cell.isEnd) {
    return 'bg-[#C2511A] text-white border-[#C2511A] shadow-sm ring-2 ring-[#C2511A]/25'
  }
  if (cell.inRange) {
    return 'bg-[#C2511A]/15 text-[#9E3F12] border-[#C2511A]/40 font-bold'
  }
  return 'bg-[#1D1F24] text-stone-100 border-[#1D1F24] hover:bg-[#121316] hover:border-[#C2511A]'
}
</script>

<template>
  <div class="rounded-xl border border-stone-200 bg-white p-4 space-y-3.5">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div class="flex items-center gap-2">
        <CalendarDays class="h-4 w-4 text-[#C2511A]" />
        <h3 class="text-xs font-bold uppercase tracking-wider text-stone-900">
          Availability Calendar
        </h3>
      </div>

      <div class="flex items-center gap-1.5">
        <button
          type="button"
          @click="prevMonth"
          class="rounded-md border border-stone-200 bg-stone-50 p-1.5 text-stone-700 hover:bg-stone-100 disabled:opacity-40"
          :disabled="viewYear === currentYear && viewMonth === now.getMonth()"
          aria-label="Previous month"
        >
          <ChevronLeft class="h-3.5 w-3.5" />
        </button>

        <select
          v-model.number="viewMonth"
          class="rounded-md border border-stone-200 bg-stone-50 px-2 py-1 text-xs font-semibold text-stone-800 focus:border-[#C2511A] focus:outline-none"
        >
          <option v-for="(name, idx) in monthNames" :key="name" :value="idx">{{ name }}</option>
        </select>

        <select
          v-model.number="viewYear"
          class="rounded-md border border-stone-200 bg-stone-50 px-2 py-1 font-mono text-xs font-semibold text-stone-800 focus:border-[#C2511A] focus:outline-none"
        >
          <option v-for="y in yearOptions" :key="y" :value="y">{{ y }}</option>
        </select>

        <button
          type="button"
          @click="nextMonth"
          class="rounded-md border border-stone-200 bg-stone-50 p-1.5 text-stone-700 hover:bg-stone-100 disabled:opacity-40"
          :disabled="viewYear === currentYear + 3 && viewMonth === 11"
          aria-label="Next month"
        >
          <ChevronRight class="h-3.5 w-3.5" />
        </button>
      </div>
    </div>

    <div class="flex items-center justify-between text-[11px] text-stone-500">
      <span>
        <template v-if="isFleetDisabled">
          Vehicle is currently in {{ vehicleStatus.toLowerCase() }}.
        </template>
        <template v-else-if="pickingReturn">
          Start <span class="font-mono font-semibold text-stone-900">{{ pickupDate }}</span> — click last rental day (returns next morning)
        </template>
        <template v-else>
          Click a dark day tile to pick start date, then last rental day
        </template>
      </span>
      <span class="font-mono">
        {{ monthSummary.availableCount }} open · {{ monthSummary.unavailableCount }} booked
      </span>
    </div>

    <div class="grid grid-cols-7 gap-1.5 text-center">
      <div
        v-for="wd in weekdays"
        :key="wd"
        class="pb-1 text-[10px] font-semibold uppercase tracking-wider text-stone-400"
      >
        {{ wd }}
      </div>

      <template v-for="cell in calendarCells" :key="cell.key">
        <div v-if="cell.empty" class="h-9" />
        <button
          v-else
          type="button"
          :disabled="cell.disabled"
          :title="cell.booked ? `${cell.iso} — Unavailable / Booked` : cell.past ? `${cell.iso} — Past` : `${cell.iso} — Available`"
          @click="selectDay(cell)"
          class="flex h-9 items-center justify-center rounded-lg border font-mono text-xs font-semibold transition"
          :class="tileClasses(cell)"
        >
          {{ cell.day }}
        </button>
      </template>
    </div>

    <p v-if="rangeError" class="rounded-md border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs text-rose-700">
      {{ rangeError }}
    </p>

    <div class="flex flex-wrap items-center gap-4 border-t border-stone-100 pt-2.5 text-[11px] text-stone-600">
      <span class="inline-flex items-center gap-1.5">
        <span class="h-3 w-3 rounded bg-[#1D1F24]" /> Available
      </span>
      <span class="inline-flex items-center gap-1.5">
        <span class="h-3 w-3 rounded bg-[#C2511A]" /> Selected
      </span>
      <span class="inline-flex items-center gap-1.5">
        <span class="h-3 w-3 rounded border border-rose-200 bg-rose-50" /> Unavailable
      </span>
      <span class="inline-flex items-center gap-1.5">
        <span class="h-3 w-3 rounded border border-stone-200 bg-stone-100" /> Past
      </span>
    </div>
  </div>
</template>
