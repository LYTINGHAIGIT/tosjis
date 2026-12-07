import { computed, ref } from 'vue'
import { defineStore, acceptHMRUpdate } from 'pinia'
import api from '@/api/client'

export const useAuthStore = defineStore('auth', () => {
  const user = ref(null)
  const token = ref(localStorage.getItem('car_rental_token') || null)
  const initialized = ref(false)
  const loading = ref(false)

  const isAuthenticated = computed(() => Boolean(token.value && user.value))
  const isStaff = computed(() => user.value?.role === 'admin' || user.value?.role === 'staff')
  const isAdmin = computed(() => user.value?.role === 'admin')
  const isCustomer = computed(() => Boolean(user.value?.customer_id))

  function setSession(newToken, newUser) {
    token.value = newToken
    user.value = newUser
    if (newToken) {
      localStorage.setItem('car_rental_token', newToken)
    } else {
      localStorage.removeItem('car_rental_token')
    }
  }

  if (typeof window !== 'undefined') {
    window.addEventListener('auth:unauthorized', () => {
      token.value = null
      user.value = null
    })
  }

  async function init() {
    if (initialized.value) return
    if (!token.value) {
      initialized.value = true
      return
    }
    try {
      const { data } = await api.get('/auth/me')
      user.value = data.user
    } catch {
      setSession(null, null)
    } finally {
      initialized.value = true
    }
  }

  async function refreshMe() {
    if (!token.value) return null
    const { data } = await api.get('/auth/me')
    user.value = data.user
    return data.user
  }

  async function login(email, password) {
    loading.value = true
    try {
      const { data } = await api.post('/auth/login', { email, password })
      setSession(data.token, data.user)
      initialized.value = true
      return data.user
    } finally {
      loading.value = false
    }
  }

  async function register(payload) {
    loading.value = true
    try {
      const { data } = await api.post('/auth/register', payload)
      setSession(data.token, data.user)
      initialized.value = true
      return data.user
    } finally {
      loading.value = false
    }
  }

  async function changePassword(payload) {
    const { data } = await api.post('/auth/change-password', payload)
    return data
  }

  async function logout() {
    try {
      if (token.value) {
        await api.post('/auth/logout')
      }
    } catch {
      // ignore logout error if token already expired
    } finally {
      setSession(null, null)
    }
  }

  return {
    user,
    token,
    initialized,
    loading,
    isAuthenticated,
    isStaff,
    isAdmin,
    isCustomer,
    init,
    refreshMe,
    login,
    register,
    changePassword,
    logout,
  }
})

if (import.meta.hot) {
  import.meta.hot.accept(acceptHMRUpdate(useAuthStore, import.meta.hot))
}
