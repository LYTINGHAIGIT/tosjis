<script setup>
import { computed } from 'vue'

const props = defineProps({
  value: {
    type: String,
    required: true,
  },
})

const styles = computed(() => {
  switch (props.value) {
    case 'Available':
    case 'Completed':
    case 'Excellent':
    case 'RentalFee':
      return {
        pill: 'bg-emerald-50 text-emerald-800 border-emerald-200/80',
        dot: 'bg-emerald-600',
      }
    case 'Reserved':
    case 'Maintenance':
    case 'Fair':
    case 'Deposit':
    case 'Suspended':
      return {
        pill: 'bg-amber-50 text-amber-800 border-amber-200/80',
        dot: 'bg-amber-500',
      }
    case 'Active':
    case 'Rented':
    case 'Good':
      return {
        pill: 'bg-sky-50 text-sky-800 border-sky-200/80',
        dot: 'bg-sky-600',
      }
    case 'Cancelled':
    case 'NoShow':
    case 'Retired':
    case 'Bad':
    case 'Banned':
    case 'DamageFee':
    case 'LateFee':
    case 'Refund':
      return {
        pill: 'bg-rose-50 text-rose-800 border-rose-200/80',
        dot: 'bg-rose-600',
      }
    default:
      return {
        pill: 'bg-stone-100 text-stone-700 border-stone-200',
        dot: 'bg-stone-500',
      }
  }
})
</script>

<template>
  <span
    class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-medium tracking-tight"
    :class="styles.pill"
  >
    <span class="h-1.5 w-1.5 rounded-full" :class="styles.dot" />
    {{ value }}
  </span>
</template>
