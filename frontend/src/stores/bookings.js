import { ref } from 'vue'
import { defineStore, acceptHMRUpdate } from 'pinia'
import api from '@/api/client'

export const useBookingsStore = defineStore('bookings', () => {
  const myRentals = ref([])
  const loading = ref(false)

  async function fetchMyRentals() {
    loading.value = true
    try {
      const { data } = await api.get('/my-rentals')
      myRentals.value = data.data
      return data.data
    } finally {
      loading.value = false
    }
  }

  async function createBooking(payload) {
    const { data } = await api.post('/bookings', payload)
    myRentals.value = [data.data, ...myRentals.value]
    return data.data
  }

  async function cancelRental(id) {
    const { data } = await api.post(`/my-rentals/${id}/cancel`)
    const idx = myRentals.value.findIndex((r) => r.RentalID === id)
    if (idx !== -1) {
      myRentals.value[idx] = { ...myRentals.value[idx], ...data.data }
    }
    return data
  }

  return {
    myRentals,
    loading,
    fetchMyRentals,
    createBooking,
    cancelRental,
  }
})

if (import.meta.hot) {
  import.meta.hot.accept(acceptHMRUpdate(useBookingsStore, import.meta.hot))
}
