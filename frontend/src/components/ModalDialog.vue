<script setup>
import { onMounted, onUnmounted } from 'vue'
import { X } from 'lucide-vue-next'

const props = defineProps({
  open: { type: Boolean, required: true },
  title: { type: String, required: true },
  subtitle: { type: String, default: '' },
  maxWidth: { type: String, default: 'max-w-2xl' },
})

const emit = defineEmits(['close'])

function onKeydown(e) {
  if (e.key === 'Escape' && props.open) {
    emit('close')
  }
}

onMounted(() => window.addEventListener('keydown', onKeydown))
onUnmounted(() => window.removeEventListener('keydown', onKeydown))
</script>

<template>
  <Teleport to="body">
    <div
      v-if="open"
      class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6"
      role="dialog"
      aria-modal="true"
    >
      <div
        class="fixed inset-0 bg-[#121316]/60 backdrop-blur-[2px]"
        @click="emit('close')"
      />

      <div
        class="relative z-10 w-full rounded-xl border border-stone-200 bg-white shadow-xl flex flex-col max-h-[90vh]"
        :class="maxWidth"
      >
        <div class="flex items-start justify-between gap-4 border-b border-stone-200 px-6 py-4">
          <div>
            <h3 class="text-base font-semibold tracking-tight text-stone-950">{{ title }}</h3>
            <p v-if="subtitle" class="mt-0.5 text-xs text-stone-500">{{ subtitle }}</p>
          </div>
          <button
            type="button"
            @click="emit('close')"
            class="rounded-md p-1 text-stone-400 hover:bg-stone-100 hover:text-stone-700 transition"
            aria-label="Close dialog"
          >
            <X class="h-4 w-4" />
          </button>
        </div>

        <div class="overflow-y-auto px-6 py-5">
          <slot />
        </div>

        <div
          v-if="$slots.footer"
          class="flex items-center justify-end gap-2.5 border-t border-stone-200 bg-stone-50/70 px-6 py-3.5 rounded-b-xl"
        >
          <slot name="footer" />
        </div>
      </div>
    </div>
  </Teleport>
</template>
