import { computed, ref } from 'vue'
import { defineStore, acceptHMRUpdate } from 'pinia'
import api from '@/api/client'

export const useCatalogStore = defineStore('catalog', () => {
  const vehicles = ref([])
  const categories = ref([])
  const locations = ref([])
  const currentVehicle = ref(null)
  const bookedDates = ref([])
  const loading = ref(false)

  const branchCount = computed(() => locations.value.length)
  const uniqueCities = computed(() => {
    const seen = new Set()
    const list = []
    locations.value.forEach((loc) => {
      const city = String(loc.City || '').trim()
      if (city && !seen.has(city)) {
        seen.add(city)
        list.push(city)
      }
    })
    return list
  })
  const cityListText = computed(() => {
    const list = uniqueCities.value
    if (list.length === 0) return 'Cambodia'
    if (list.length === 1) return list[0]
    if (list.length === 2) return `${list[0]} and ${list[1]}`
    return `${list.slice(0, -1).join(', ')}, and ${list[list.length - 1]}`
  })
  const cityStripText = computed(() =>
    uniqueCities.value.length > 0 ? uniqueCities.value.join(' · ') : 'Cambodia'
  )

  async function fetchLocations() {
    const { data } = await api.get('/locations')
    locations.value = data.data
    return data.data
  }

  async function fetchCategories() {
    const { data } = await api.get('/categories')
    categories.value = data.data
    return data.data
  }

  async function fetchVehicles(params = {}) {
    loading.value = true
    try {
      const cleanParams = Object.fromEntries(
        Object.entries(params).filter(([, value]) => value !== '' && value !== null && value !== undefined && value !== false)
      )
      if (params.available_only) {
        cleanParams.available_only = 1
      }
      const { data } = await api.get('/vehicles', { params: cleanParams })
      vehicles.value = data.data
      return data.data
    } finally {
      loading.value = false
    }
  }

  async function fetchVehicle(id) {
    loading.value = true
    try {
      const { data } = await api.get(`/vehicles/${id}`)
      currentVehicle.value = data.data
      bookedDates.value = data.booked_dates || []
      return data.data
    } finally {
      loading.value = false
    }
  }

  return {
    vehicles,
    categories,
    locations,
    currentVehicle,
    bookedDates,
    loading,
    branchCount,
    uniqueCities,
    cityListText,
    cityStripText,
    fetchLocations,
    fetchCategories,
    fetchVehicles,
    fetchVehicle,
  }
})

if (import.meta.hot) {
  import.meta.hot.accept(acceptHMRUpdate(useCatalogStore, import.meta.hot))
}
