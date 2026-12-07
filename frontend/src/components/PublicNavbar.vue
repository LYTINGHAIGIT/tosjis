<script setup>
import { ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { Menu, X, LogOut, LayoutDashboard, CalendarCheck, KeyRound } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import ChangePasswordModal from '@/components/ChangePasswordModal.vue'

const auth = useAuthStore()
const toast = useToastStore()
const router = useRouter()
const mobileOpen = ref(false)
const passwordModalOpen = ref(false)

async function handleLogout() {
  await auth.logout()
  mobileOpen.value = false
  toast.show('Signed out.', 'info')
  router.push('/')
}
</script>

<template>
  <header class="sticky top-0 z-40 border-b border-stone-200/90 bg-[#F6F5F1]/95 backdrop-blur-sm">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
      <!-- Brand -->
      <RouterLink to="/" class="flex items-center gap-3 group">
        <img src="/tosjis-logo.svg?v=2" alt="TosJis — តោះជិះ" class="h-10 w-auto shrink-0 object-contain transition group-hover:opacity-90" />
        <span class="hidden lg:inline-block border-l border-stone-300 pl-3 text-[10px] font-semibold uppercase tracking-[0.16em] text-stone-500">
          Cambodia Fleet
        </span>
      </RouterLink>

      <!-- Desktop Nav -->
      <nav class="hidden md:flex items-center gap-7 text-sm font-medium text-stone-600">
        <RouterLink to="/fleet" class="hover:text-stone-950 transition" active-class="text-stone-950 font-semibold">
          Vehicles
        </RouterLink>
        <RouterLink to="/#rates" class="hover:text-stone-950 transition">
          Rates
        </RouterLink>
        <RouterLink to="/#branches" class="hover:text-stone-950 transition">
          Branches
        </RouterLink>
        <RouterLink
          v-if="auth.isAuthenticated && auth.isCustomer"
          to="/my-bookings"
          class="inline-flex items-center gap-1.5 hover:text-stone-950 transition"
          active-class="text-stone-950 font-semibold"
        >
          <CalendarCheck class="h-4 w-4 text-[#C2511A]" />
          My Rentals
        </RouterLink>
      </nav>

      <!-- Desktop Actions -->
      <div class="hidden md:flex items-center gap-3">
        <template v-if="auth.isAuthenticated">
          <RouterLink
            v-if="auth.isStaff"
            to="/admin"
            class="inline-flex items-center gap-1.5 rounded-md bg-[#121316] px-3.5 py-2 text-xs font-semibold text-white hover:bg-stone-800 transition"
          >
            <LayoutDashboard class="h-3.5 w-3.5 text-[#E07A48]" />
            Operations Console
          </RouterLink>

          <div class="flex items-center gap-2.5 rounded-md border border-stone-200 bg-white px-3 py-1.5">
            <span class="text-xs font-medium text-stone-800 max-w-[140px] truncate">{{ auth.user?.name }}</span>
            <span class="rounded bg-stone-100 px-1.5 py-0.5 font-mono text-[10px] uppercase tracking-wider text-stone-600">
              {{ auth.user?.role }}
            </span>
            <button
              type="button"
              @click="passwordModalOpen = true"
              class="ml-1 text-stone-400 hover:text-stone-900 transition"
              title="Change password"
            >
              <KeyRound class="h-3.5 w-3.5" />
            </button>
            <button
              type="button"
              @click="handleLogout"
              class="text-stone-400 hover:text-stone-900 transition"
              title="Sign out"
            >
              <LogOut class="h-3.5 w-3.5" />
            </button>
          </div>
        </template>

        <template v-else>
          <RouterLink
            to="/login"
            class="rounded-md px-3.5 py-2 text-sm font-medium text-stone-700 hover:text-stone-950 transition"
          >
            Sign in
          </RouterLink>
          <RouterLink
            to="/register"
            class="rounded-md bg-[#C2511A] px-4 py-2 text-sm font-semibold text-white hover:bg-[#A64212] transition"
          >
            Create Account
          </RouterLink>
        </template>
      </div>

      <!-- Mobile toggle -->
      <button
        type="button"
        @click="mobileOpen = !mobileOpen"
        class="md:hidden rounded-md p-2 text-stone-700 hover:bg-stone-200/70"
        aria-label="Toggle menu"
      >
        <X v-if="mobileOpen" class="h-5 w-5" />
        <Menu v-else class="h-5 w-5" />
      </button>
    </div>

    <!-- Mobile drawer -->
    <div v-if="mobileOpen" class="md:hidden border-t border-stone-200 bg-white px-4 py-4 space-y-3">
      <RouterLink @click="mobileOpen = false" to="/fleet" class="block py-1.5 text-sm font-medium text-stone-800">
        Vehicles
      </RouterLink>
      <RouterLink @click="mobileOpen = false" to="/#rates" class="block py-1.5 text-sm font-medium text-stone-800">
        Rates
      </RouterLink>
      <RouterLink @click="mobileOpen = false" to="/#branches" class="block py-1.5 text-sm font-medium text-stone-800">
        Branches
      </RouterLink>
      <RouterLink
        v-if="auth.isAuthenticated && auth.isCustomer"
        @click="mobileOpen = false"
        to="/my-bookings"
        class="block py-1.5 text-sm font-medium text-[#C2511A]"
      >
        My Rentals
      </RouterLink>
      <RouterLink
        v-if="auth.isStaff"
        @click="mobileOpen = false"
        to="/admin"
        class="block py-1.5 text-sm font-semibold text-stone-950"
      >
        Operations Console
      </RouterLink>

      <div class="pt-3 border-t border-stone-200 flex items-center gap-3">
        <template v-if="auth.isAuthenticated">
          <span class="text-xs text-stone-600 flex-1 truncate">{{ auth.user?.name }} ({{ auth.user?.role }})</span>
          <button
            type="button"
            @click="mobileOpen = false; passwordModalOpen = true"
            class="rounded-md border border-stone-300 px-2.5 py-1.5 text-xs font-medium text-stone-800"
          >
            Password
          </button>
          <button
            type="button"
            @click="handleLogout"
            class="rounded-md border border-stone-300 px-3 py-1.5 text-xs font-medium text-stone-800"
          >
            Sign out
          </button>
        </template>
        <template v-else>
          <RouterLink
            @click="mobileOpen = false"
            to="/login"
            class="flex-1 rounded-md border border-stone-300 py-2 text-center text-sm font-medium text-stone-800"
          >
            Sign in
          </RouterLink>
          <RouterLink
            @click="mobileOpen = false"
            to="/register"
            class="flex-1 rounded-md bg-[#C2511A] py-2 text-center text-sm font-semibold text-white"
          >
            Register
          </RouterLink>
        </template>
      </div>
    </div>
  </header>

  <ChangePasswordModal :open="passwordModalOpen" @close="passwordModalOpen = false" />
</template>
