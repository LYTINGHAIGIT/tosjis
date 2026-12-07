import { ref } from 'vue'
import { defineStore, acceptHMRUpdate } from 'pinia'
import api from '@/api/client'

export const useAdminStore = defineStore('admin', () => {
  const dashboard = ref(null)
  const vehicles = ref([])
  const categories = ref([])
  const locations = ref([])
  const customers = ref([])
  const employees = ref([])
  const rentals = ref([])
  const payments = ref([])
  const loading = ref(false)

  async function fetchDashboard() {
    loading.value = true
    try {
      const { data } = await api.get('/admin/dashboard')
      dashboard.value = data
      return data
    } finally {
      loading.value = false
    }
  }

  async function fetchVehicles(params = {}) {
    loading.value = true
    try {
      const { data } = await api.get('/admin/vehicles', { params })
      vehicles.value = data.data
      return data.data
    } finally {
      loading.value = false
    }
  }

  async function createVehicle(formData) {
    const { data } = await api.post('/admin/vehicles', formData)
    vehicles.value = [data.data, ...vehicles.value]
    return data.data
  }

  async function updateVehicle(id, formData) {
    if (formData instanceof FormData) {
      formData.append('_method', 'PUT')
      const { data } = await api.post(`/admin/vehicles/${id}`, formData)
      vehicles.value = vehicles.value.map((v) => (v.VehicleID === id ? data.data : v))
      return data.data
    }
    const { data } = await api.put(`/admin/vehicles/${id}`, formData)
    vehicles.value = vehicles.value.map((v) => (v.VehicleID === id ? data.data : v))
    return data.data
  }

  async function deleteVehicle(id) {
    await api.delete(`/admin/vehicles/${id}`)
    vehicles.value = vehicles.value.filter((v) => v.VehicleID !== id)
  }

  async function fetchCategories() {
    loading.value = true
    try {
      const { data } = await api.get('/admin/categories')
      categories.value = data.data
      return data.data
    } finally {
      loading.value = false
    }
  }

  async function createCategory(payload) {
    const { data } = await api.post('/admin/categories', payload)
    categories.value.push({ ...data.data, vehicles_count: 0 })
    return data.data
  }

  async function updateCategory(id, payload) {
    const { data } = await api.put(`/admin/categories/${id}`, payload)
    categories.value = categories.value.map((c) => (c.CategoryID === id ? { ...c, ...data.data } : c))
    return data.data
  }

  async function deleteCategory(id) {
    await api.delete(`/admin/categories/${id}`)
    categories.value = categories.value.filter((c) => c.CategoryID !== id)
  }

  async function fetchLocations() {
    loading.value = true
    try {
      const { data } = await api.get('/admin/locations')
      locations.value = data.data
      return data.data
    } finally {
      loading.value = false
    }
  }

  async function createLocation(payload) {
    const { data } = await api.post('/admin/locations', payload)
    locations.value.push({ ...data.data, vehicles_count: 0, employees_count: 0 })
    return data.data
  }

  async function updateLocation(id, payload) {
    const { data } = await api.put(`/admin/locations/${id}`, payload)
    locations.value = locations.value.map((l) => (l.LocationID === id ? { ...l, ...data.data } : l))
    return data.data
  }

  async function deleteLocation(id) {
    await api.delete(`/admin/locations/${id}`)
    locations.value = locations.value.filter((l) => l.LocationID !== id)
  }

  async function fetchCustomers(params = {}) {
    loading.value = true
    try {
      const { data } = await api.get('/admin/customers', { params })
      customers.value = data.data
      return data.data
    } finally {
      loading.value = false
    }
  }

  async function createCustomer(payload) {
    const { data } = await api.post('/admin/customers', payload)
    customers.value = [{ ...data.data, rentals_count: 0 }, ...customers.value]
    return data.data
  }

  async function updateCustomer(id, payload) {
    const { data } = await api.put(`/admin/customers/${id}`, payload)
    customers.value = customers.value.map((c) => (c.CustomerID === id ? { ...c, ...data.data } : c))
    return data.data
  }

  async function deleteCustomer(id) {
    await api.delete(`/admin/customers/${id}`)
    customers.value = customers.value.filter((c) => c.CustomerID !== id)
  }

  async function unsuspendCustomer(id) {
    const { data } = await api.post(`/admin/customers/${id}/unsuspend`)
    customers.value = customers.value.map((c) => (c.CustomerID === id ? data.data : c))
    return data.data
  }

  async function unbanCustomer(id) {
    const { data } = await api.post(`/admin/customers/${id}/unban`)
    customers.value = customers.value.map((c) => (c.CustomerID === id ? data.data : c))
    return data.data
  }

  async function fetchEmployees() {
    loading.value = true
    try {
      const { data } = await api.get('/admin/employees')
      employees.value = data.data
      return data.data
    } finally {
      loading.value = false
    }
  }

  async function createEmployee(payload) {
    const { data } = await api.post('/admin/employees', payload)
    employees.value.push(data.data)
    return data.data
  }

  async function updateEmployee(id, payload) {
    const { data } = await api.put(`/admin/employees/${id}`, payload)
    employees.value = employees.value.map((e) => (e.EmployeeID === id ? data.data : e))
    return data.data
  }

  async function deleteEmployee(id) {
    await api.delete(`/admin/employees/${id}`)
    employees.value = employees.value.filter((e) => e.EmployeeID !== id)
  }

  async function fetchRentals(params = {}) {
    loading.value = true
    try {
      const cleanParams = Object.fromEntries(
        Object.entries(params).filter(([, value]) => value !== '' && value !== null && value !== undefined)
      )
      const { data } = await api.get('/admin/rentals', { params: cleanParams })
      rentals.value = data.data
      return data.data
    } finally {
      loading.value = false
    }
  }

  async function createRental(payload) {
    const { data } = await api.post('/admin/rentals', payload)
    rentals.value = [data.data, ...rentals.value]
    return data.data
  }

  async function updateRental(id, payload) {
    const { data } = await api.put(`/admin/rentals/${id}`, payload)
    rentals.value = rentals.value.map((r) => (r.RentalID === id ? data.data : r))
    return data.data
  }

  async function checkoutRental(id, payload) {
    const { data } = await api.post(`/admin/rentals/${id}/checkout`, payload)
    rentals.value = rentals.value.map((r) => (r.RentalID === id ? data.data : r))
    return data.data
  }

  async function returnRental(id, payload) {
    const { data } = await api.post(`/admin/rentals/${id}/return`, payload)
    rentals.value = rentals.value.map((r) => (r.RentalID === id ? data.data : r))
    return data.data
  }

  async function markNoShow(id) {
    const { data } = await api.post(`/admin/rentals/${id}/no-show`)
    rentals.value = rentals.value.map((r) => (r.RentalID === id ? data.data : r))
    return data.data
  }

  async function deleteRental(id) {
    await api.delete(`/admin/rentals/${id}`)
    rentals.value = rentals.value.filter((r) => r.RentalID !== id)
    payments.value = payments.value.filter((p) => p.RentalID !== id)
  }

  async function fetchPayments() {
    loading.value = true
    try {
      const { data } = await api.get('/admin/payments')
      payments.value = data.data
      return data.data
    } finally {
      loading.value = false
    }
  }

  async function createPayment(payload) {
    const { data } = await api.post('/admin/payments', payload)
    payments.value = [data.data, ...payments.value]
    return data.data
  }

  async function deletePayment(id) {
    await api.delete(`/admin/payments/${id}`)
    payments.value = payments.value.filter((p) => p.PaymentID !== id)
  }

  return {
    dashboard,
    vehicles,
    categories,
    locations,
    customers,
    employees,
    rentals,
    payments,
    loading,
    fetchDashboard,
    fetchVehicles,
    createVehicle,
    updateVehicle,
    deleteVehicle,
    fetchCategories,
    createCategory,
    updateCategory,
    deleteCategory,
    fetchLocations,
    createLocation,
    updateLocation,
    deleteLocation,
    fetchCustomers,
    createCustomer,
    updateCustomer,
    deleteCustomer,
    unsuspendCustomer,
    unbanCustomer,
    fetchEmployees,
    createEmployee,
    updateEmployee,
    deleteEmployee,
    fetchRentals,
    createRental,
    updateRental,
    checkoutRental,
    returnRental,
    markNoShow,
    deleteRental,
    fetchPayments,
    createPayment,
    deletePayment,
  }
})

if (import.meta.hot) {
  import.meta.hot.accept(acceptHMRUpdate(useAdminStore, import.meta.hot))
}
