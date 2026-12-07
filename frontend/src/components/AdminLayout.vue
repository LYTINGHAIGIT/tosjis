<script setup>
import { ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import {
  LayoutDashboard,
  Car,
  ClipboardList,
  CreditCard,
  Users,
  Tags,
  MapPin,
  UserCog,
  ArrowUpRight,
  LogOut,
  KeyRound,
  Menu,
  X,
} from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import ChangePasswordModal from '@/components/ChangePasswordModal.vue'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const toast = useToastStore()
const sidebarOpen = ref(false)
const passwordModalOpen = ref(false)

const sections = [
  {
    label: 'Operations',
    items: [
      { to: '/admin', name: 'admin-dashboard', title: 'Overview', icon: LayoutDashboard },
      { to: '/admin/rentals', name: 'admin-rentals', title: 'Rentals & Dispatch', icon: ClipboardList },
      { to: '/admin/vehicles', name: 'admin-vehicles', title: 'Fleet Inventory', icon: Car },
      { to: '/admin/payments', name: 'admin-payments', title: 'Payments Ledger', icon: CreditCard },
    ],
  },
  {
    label: 'Directory & Setup',
    items: [
      { to: '/admin/customers', name: 'admin-customers', title: 'Customers', icon: Users },
      { to: '/admin/categories', name: 'admin-categories', title: 'Vehicle Categories', icon: Tags },
      { to: '/admin/locations', name: 'admin-locations', title: 'Branches', icon: MapPin },
      { to: '/admin/employees', name: 'admin-employees', title: 'Staff Directory', icon: UserCog },
    ],
  },
]

async function handleLogout() {
  await auth.logout()
  toast.show('Signed out.', 'info')
  router.push('/login')
}
</script>

<template>
  <div class="min-h-screen flex bg-[#F4F3EF]">
    <!-- Mobile backdrop -->
    <div
      v-if="sidebarOpen"
      class="fixed inset-0 z-40 bg-black/50 lg:hidden"
      @click="sidebarOpen = false"
    />

    <!-- Dark Asphalt Sidebar -->
    <aside
      class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-[#121316] text-stone-300 transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0"
      :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
    >
      <div class="flex h-16 items-center justify-between border-b border-zinc-800/90 px-5">
        <RouterLink to="/admin" class="flex items-center justify-between gap-2 w-full pr-2">
          <img src="/tosjis-logo-dark.svg?v=2" alt="TosJis — តោះជិះ" class="h-8 w-auto shrink-0 object-contain" />
          <span class="rounded border border-zinc-800 bg-zinc-900 px-1.5 py-0.5 font-mono text-[10px] uppercase tracking-wider text-zinc-400">OPS</span>
        </RouterLink>
        <button
          type="button"
          @click="sidebarOpen = false"
          class="lg:hidden text-zinc-400 hover:text-white"
        >
          <X class="h-5 w-5" />
        </button>
      </div>

      <nav class="flex-1 overflow-y-auto px-3 py-5 space-y-6">
        <div v-for="section in sections" :key="section.label">
          <p class="px-3 text-[10px] font-semibold uppercase tracking-[0.16em] text-zinc-500">
            {{ section.label }}
          </p>
          <ul class="mt-2 space-y-1">
            <li v-for="item in section.items" :key="item.to">
              <RouterLink
                :to="item.to"
                @click="sidebarOpen = false"
                class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition"
                :class="
                  route.name === item.name
                    ? 'bg-zinc-800/90 text-white'
                    : 'text-zinc-400 hover:bg-zinc-900 hover:text-zinc-100'
                "
              >
                <component
                  :is="item.icon"
                  class="h-4 w-4 shrink-0"
                  :class="route.name === item.name ? 'text-[#E07A48]' : 'text-zinc-500'"
                />
                <span>{{ item.title }}</span>
              </RouterLink>
            </li>
          </ul>
        </div>
      </nav>

      <div class="border-t border-zinc-800/90 p-4 space-y-3">
        <RouterLink
          to="/"
          class="flex items-center justify-between rounded-lg border border-zinc-800 bg-zinc-900/70 px-3 py-2 text-xs font-medium text-zinc-300 hover:border-zinc-700 hover:text-white transition"
        >
          <span>Customer Storefront</span>
          <ArrowUpRight class="h-3.5 w-3.5 text-zinc-500" />
        </RouterLink>

        <div class="flex items-center justify-between gap-2 px-1">
          <div class="min-w-0">
            <p class="truncate text-xs font-semibold text-white">{{ auth.user?.name }}</p>
            <p class="font-mono text-[10px] uppercase tracking-wider text-zinc-500">
              {{ auth.user?.role }} · {{ auth.user?.employee?.location?.City || 'HQ' }}
            </p>
          </div>
          <div class="flex items-center gap-1 shrink-0">
            <button
              type="button"
              @click="passwordModalOpen = true"
              class="rounded-md p-1.5 text-zinc-400 hover:bg-zinc-800 hover:text-white transition"
              title="Change password"
            >
              <KeyRound class="h-4 w-4" />
            </button>
            <button
              type="button"
              @click="handleLogout"
              class="rounded-md p-1.5 text-zinc-400 hover:bg-zinc-800 hover:text-white transition"
              title="Sign out"
            >
              <LogOut class="h-4 w-4" />
            </button>
          </div>
        </div>
      </div>
    </aside>

    <ChangePasswordModal :open="passwordModalOpen" @close="passwordModalOpen = false" />

    <!-- Main Workspace -->
    <div class="flex-1 flex flex-col min-w-0">
      <header class="flex h-16 items-center justify-between border-b border-stone-200/90 bg-white px-4 sm:px-6 lg:px-8">
        <div class="flex items-center gap-3">
          <button
            type="button"
            @click="sidebarOpen = true"
            class="rounded-md p-1.5 text-stone-600 hover:bg-stone-100 lg:hidden"
            aria-label="Open navigation"
          >
            <Menu class="h-5 w-5" />
          </button>
          <div>
            <h1 class="text-base font-bold tracking-tight text-stone-950">
              {{ route.meta?.title || 'Operations Console' }}
            </h1>
            <p v-if="route.meta?.subtitle" class="text-xs text-stone-500 hidden sm:block">
              {{ route.meta.subtitle }}
            </p>
          </div>
        </div>

        <div class="flex items-center gap-2 font-mono text-xs text-stone-500">
          <span class="hidden sm:inline">CarRentalDB</span>
          <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" />
          <span class="text-stone-700 font-medium">Live</span>
        </div>
      </header>

      <main class="flex-1 p-4 sm:p-6 lg:p-8">
        <RouterView />
      </main>
    </div>
  </div>
</template>
