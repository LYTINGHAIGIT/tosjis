import { ref } from 'vue'
import { defineStore } from 'pinia'

let nextId = 1

export const useToastStore = defineStore('toast', () => {
  const toasts = ref([])

  function show(message, type = 'success', duration = 3800) {
    const id = nextId++
    toasts.value.push({ id, message, type })
    if (duration > 0) {
      setTimeout(() => dismiss(id), duration)
    }
  }

  function dismiss(id) {
    toasts.value = toasts.value.filter((item) => item.id !== id)
  }

  function error(err, fallback = 'Something went wrong.') {
    const validation = err?.response?.data?.errors
    if (validation && typeof validation === 'object') {
      const firstKey = Object.keys(validation)[0]
      if (firstKey && Array.isArray(validation[firstKey]) && validation[firstKey][0]) {
        show(validation[firstKey][0], 'error', 5000)
        return
      }
    }
    if (!err?.response && err?.message === 'Network Error') {
      show(
        'Network error — check that the Laravel API server (127.0.0.1:8000) is running and upload size is within limits.',
        'error',
        5500
      )
      return
    }
    const msg = err?.response?.data?.message || err?.message || fallback
    show(msg, 'error', 4800)
  }

  return { toasts, show, dismiss, error }
})
