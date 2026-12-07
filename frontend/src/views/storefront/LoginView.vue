<script setup>
import { onMounted, reactive, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useCatalogStore } from '@/stores/catalog'
import { useToastStore } from '@/stores/toast'

const auth = useAuthStore()
const catalog = useCatalogStore()
const toast = useToastStore()
const route = useRoute()
const router = useRouter()

const form = reactive({
  email: '',
  password: '',
})
const errorMsg = ref('')

async function handleSubmit() {
  errorMsg.value = ''
  try {
    const user = await auth.login(form.email, form.password)
    toast.show(`Welcome back, ${user.name}.`)

    const redirect = route.query.redirect
    if (redirect) {
      router.push(String(redirect))
    } else if (user.role === 'admin' || user.role === 'staff') {
      router.push('/admin')
    } else {
      router.push('/my-bookings')
    }
  } catch (err) {
    errorMsg.value =
      err?.response?.data?.errors?.email?.[0] ||
      err?.response?.data?.message ||
      'Unable to sign in.'
  }
}

onMounted(() => {
  if (catalog.locations.length === 0) {
    catalog.fetchLocations().catch(() => {})
  }
})
</script>

<template>
  <div class="mx-auto max-w-5xl px-4 py-12 sm:px-6 lg:px-8">
    <div class="grid grid-cols-1 overflow-hidden rounded-2xl border border-stone-200 bg-white md:grid-cols-12">
      <!-- Editorial Left Side -->
      <div class="bg-[#121316] p-8 text-stone-200 md:col-span-5 flex flex-col justify-between">
        <div>
          <p class="font-mono text-[11px] uppercase tracking-[0.18em] text-[#E07A48]">Account Access</p>
          <h1 class="mt-3 text-2xl font-bold tracking-tight text-white">
            Sign in to TosJis
          </h1>
          <p class="mt-3 text-sm leading-relaxed text-zinc-400">
            Customers can rent vehicles and manage upcoming trips. Staff and branch managers sign in to access live fleet dispatch.
          </p>
        </div>

        <div class="mt-8 border-t border-zinc-800 pt-5 space-y-2 text-xs text-zinc-400">
          <p class="font-mono text-[10px] uppercase tracking-[0.16em] text-zinc-500">
            24/7 Dispatch Support
          </p>
          <p class="font-mono text-stone-200">+855 23 890 101</p>
          <p>{{ catalog.cityStripText }}</p>
        </div>
      </div>

      <!-- Form Right Side -->
      <div class="p-8 md:col-span-7 flex flex-col justify-center">
        <h2 class="text-xl font-bold tracking-tight text-stone-950">Welcome back</h2>
        <p class="mt-1 text-sm text-stone-500">Enter your credentials below.</p>

        <div
          v-if="errorMsg"
          class="mt-4 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-800"
        >
          {{ errorMsg }}
        </div>

        <form @submit.prevent="handleSubmit" class="mt-6 space-y-4">
          <div>
            <label class="block text-xs font-semibold text-stone-700">Email Address</label>
            <input
              v-model="form.email"
              type="email"
              required
              placeholder="name@example.com"
              class="mt-1 w-full rounded-md border border-stone-300 px-3.5 py-2.5 text-sm text-stone-900 focus:border-[#C2511A] focus:outline-none"
            />
          </div>

          <div>
            <label class="block text-xs font-semibold text-stone-700">Password</label>
            <input
              v-model="form.password"
              type="password"
              required
              placeholder="••••••••"
              class="mt-1 w-full rounded-md border border-stone-300 px-3.5 py-2.5 text-sm text-stone-900 focus:border-[#C2511A] focus:outline-none"
            />
          </div>

          <button
            type="submit"
            :disabled="auth.loading"
            class="w-full rounded-md bg-[#C2511A] py-2.5 text-sm font-semibold text-white hover:bg-[#A64212] disabled:opacity-60 transition"
          >
            {{ auth.loading ? 'Signing in...' : 'Sign in' }}
          </button>
        </form>

        <p class="mt-6 text-center text-xs text-stone-600">
          New customer?
          <RouterLink to="/register" class="font-semibold text-[#C2511A] hover:underline">
            Register a driver account
          </RouterLink>
        </p>
      </div>
    </div>
  </div>
</template>
