<script setup>
import { X, CheckCircle2, AlertCircle, Info } from 'lucide-vue-next'
import { useToastStore } from '@/stores/toast'

const toast = useToastStore()
</script>

<template>
  <div class="fixed bottom-5 right-5 z-50 flex flex-col gap-2.5 max-w-sm w-full pointer-events-none px-4 sm:px-0">
    <TransitionGroup
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="translate-y-2 opacity-0"
      enter-to-class="translate-y-0 opacity-100"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="translate-y-0 opacity-100"
      leave-to-class="translate-y-2 opacity-0"
    >
      <div
        v-for="item in toast.toasts"
        :key="item.id"
        class="pointer-events-auto flex items-start gap-3 rounded-lg border px-4 py-3 text-sm shadow-sm"
        :class="{
          'bg-[#121316] border-zinc-800 text-stone-100': item.type === 'success',
          'bg-red-950 border-red-900 text-red-100': item.type === 'error',
          'bg-white border-stone-200 text-stone-900': item.type === 'info',
        }"
      >
        <CheckCircle2 v-if="item.type === 'success'" class="w-4 h-4 text-emerald-400 shrink-0 mt-0.5" />
        <AlertCircle v-else-if="item.type === 'error'" class="w-4 h-4 text-red-400 shrink-0 mt-0.5" />
        <Info v-else class="w-4 h-4 text-[#C2511A] shrink-0 mt-0.5" />

        <p class="flex-1 leading-snug font-medium">{{ item.message }}</p>

        <button
          type="button"
          @click="toast.dismiss(item.id)"
          class="opacity-60 hover:opacity-100 transition p-0.5"
          aria-label="Dismiss notification"
        >
          <X class="w-4 h-4" />
        </button>
      </div>
    </TransitionGroup>
  </div>
</template>
