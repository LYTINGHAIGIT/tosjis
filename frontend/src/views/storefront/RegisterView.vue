<script setup>
import { reactive, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'

const auth = useAuthStore()
const toast = useToastStore()
const router = useRouter()

const form = reactive({
  FirstName: '',
  LastName: '',
  Email: '',
  Phone: '',
  DateOfBirth: '',
  DriverLicenseNumber: '',
  LicenseExpiryDate: '',
  Address: '',
  City: 'Phnom Penh',
  Country: 'Cambodia',
  Password: '',
  Password_confirmation: '',
})

const errors = ref({})

function localOffsetDate(yearsOffset, daysOffset = 0) {
  const d = new Date()
  d.setFullYear(d.getFullYear() + yearsOffset)
  d.setDate(d.getDate() + daysOffset)
  const y = d.getFullYear()
  const m = String(d.getMonth() + 1).padStart(2, '0')
  const day = String(d.getDate()).padStart(2, '0')
  return `${y}-${m}-${day}`
}

const maxDob = localOffsetDate(-18)
const minLicenseExpiry = localOffsetDate(0, 1)

async function handleRegister() {
  errors.value = {}
  try {
    await auth.register(form)
    toast.show('Account created! You can now rent vehicles.')
    router.push('/fleet')
  } catch (err) {
    if (err?.response?.data?.errors) {
      errors.value = err.response.data.errors
    } else {
      toast.error(err, 'Registration failed.')
    }
  }
}
</script>

<template>
  <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="rounded-2xl border border-stone-200 bg-white p-6 sm:p-8">
      <div class="border-b border-stone-200 pb-5">
        <p class="font-mono text-xs uppercase tracking-[0.16em] text-[#C2511A]">Driver Registration</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-stone-950">Create a Customer Account</h1>
        <p class="mt-1 text-sm text-stone-500">
          Your driver license details are verified once at pickup.
        </p>
      </div>

      <form @submit.prevent="handleRegister" class="mt-6 space-y-6">
        <!-- Identity -->
        <div>
          <h2 class="text-xs font-bold uppercase tracking-wider text-stone-500">Personal Details</h2>
          <div class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
              <label class="block text-xs font-semibold text-stone-700">First Name</label>
              <input v-model="form.FirstName" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-[#C2511A] focus:outline-none" />
              <p v-if="errors.FirstName" class="mt-1 text-xs text-red-600">{{ errors.FirstName[0] }}</p>
            </div>
            <div>
              <label class="block text-xs font-semibold text-stone-700">Last Name</label>
              <input v-model="form.LastName" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-[#C2511A] focus:outline-none" />
              <p v-if="errors.LastName" class="mt-1 text-xs text-red-600">{{ errors.LastName[0] }}</p>
            </div>
            <div>
              <label class="block text-xs font-semibold text-stone-700">Email</label>
              <input v-model="form.Email" type="email" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-[#C2511A] focus:outline-none" />
              <p v-if="errors.Email" class="mt-1 text-xs text-red-600">{{ errors.Email[0] }}</p>
            </div>
            <div>
              <label class="block text-xs font-semibold text-stone-700">Phone</label>
              <input v-model="form.Phone" required placeholder="+855-12-000-000" class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm font-mono focus:border-[#C2511A] focus:outline-none" />
              <p v-if="errors.Phone" class="mt-1 text-xs text-red-600">{{ errors.Phone[0] }}</p>
            </div>
            <div>
              <label class="block text-xs font-semibold text-stone-700">Date of Birth</label>
              <input v-model="form.DateOfBirth" type="date" :max="maxDob" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 font-mono text-xs focus:border-[#C2511A] focus:outline-none" />
              <p v-if="errors.DateOfBirth" class="mt-1 text-xs text-red-600">{{ errors.DateOfBirth[0] }}</p>
            </div>
          </div>
        </div>

        <!-- Driver License -->
        <div class="border-t border-stone-100 pt-5">
          <h2 class="text-xs font-bold uppercase tracking-wider text-stone-500">Driver License &amp; Address</h2>
          <div class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
              <label class="block text-xs font-semibold text-stone-700">Driver License Number</label>
              <input v-model="form.DriverLicenseNumber" required placeholder="KH-DL-0000000" class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 font-mono text-sm focus:border-[#C2511A] focus:outline-none" />
              <p v-if="errors.DriverLicenseNumber" class="mt-1 text-xs text-red-600">{{ errors.DriverLicenseNumber[0] }}</p>
            </div>
            <div>
              <label class="block text-xs font-semibold text-stone-700">License Expiry Date</label>
              <input v-model="form.LicenseExpiryDate" type="date" :min="minLicenseExpiry" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 font-mono text-xs focus:border-[#C2511A] focus:outline-none" />
              <p v-if="errors.LicenseExpiryDate" class="mt-1 text-xs text-red-600">{{ errors.LicenseExpiryDate[0] }}</p>
            </div>
            <div class="sm:col-span-2">
              <label class="block text-xs font-semibold text-stone-700">Street Address</label>
              <input v-model="form.Address" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-[#C2511A] focus:outline-none" />
              <p v-if="errors.Address" class="mt-1 text-xs text-red-600">{{ errors.Address[0] }}</p>
            </div>
            <div>
              <label class="block text-xs font-semibold text-stone-700">City</label>
              <input v-model="form.City" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-[#C2511A] focus:outline-none" />
            </div>
            <div>
              <label class="block text-xs font-semibold text-stone-700">Country</label>
              <input v-model="form.Country" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-[#C2511A] focus:outline-none" />
            </div>
          </div>
        </div>

        <!-- Password -->
        <div class="border-t border-stone-100 pt-5">
          <h2 class="text-xs font-bold uppercase tracking-wider text-stone-500">Account Security</h2>
          <div class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
              <label class="block text-xs font-semibold text-stone-700">Password (min 6 characters)</label>
              <input v-model="form.Password" type="password" required minlength="6" class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-[#C2511A] focus:outline-none" />
              <p v-if="errors.Password" class="mt-1 text-xs text-red-600">{{ errors.Password[0] }}</p>
            </div>
            <div>
              <label class="block text-xs font-semibold text-stone-700">Confirm Password</label>
              <input v-model="form.Password_confirmation" type="password" required minlength="6" class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-[#C2511A] focus:outline-none" />
            </div>
          </div>
        </div>

        <div class="flex flex-col-reverse items-center justify-between gap-4 border-t border-stone-200 pt-5 sm:flex-row">
          <p class="text-xs text-stone-600">
            Already registered?
            <RouterLink to="/login" class="font-semibold text-[#C2511A] hover:underline">Sign in</RouterLink>
          </p>
          <button
            type="submit"
            :disabled="auth.loading"
            class="w-full sm:w-auto rounded-md bg-[#C2511A] px-6 py-2.5 text-sm font-semibold text-white hover:bg-[#A64212] disabled:opacity-60 transition"
          >
            {{ auth.loading ? 'Creating Account...' : 'Create Customer Account' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>
