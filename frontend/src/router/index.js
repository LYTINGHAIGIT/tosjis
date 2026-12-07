import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

import StorefrontLayout from '@/components/StorefrontLayout.vue'
import AdminLayout from '@/components/AdminLayout.vue'

import HomeView from '@/views/storefront/HomeView.vue'
import FleetView from '@/views/storefront/FleetView.vue'
import VehicleDetailView from '@/views/storefront/VehicleDetailView.vue'
import LoginView from '@/views/storefront/LoginView.vue'
import RegisterView from '@/views/storefront/RegisterView.vue'
import MyBookingsView from '@/views/storefront/MyBookingsView.vue'

import AdminDashboardView from '@/views/admin/AdminDashboardView.vue'
import AdminVehiclesView from '@/views/admin/AdminVehiclesView.vue'
import AdminRentalsView from '@/views/admin/AdminRentalsView.vue'
import AdminPaymentsView from '@/views/admin/AdminPaymentsView.vue'
import AdminCustomersView from '@/views/admin/AdminCustomersView.vue'
import AdminCategoriesView from '@/views/admin/AdminCategoriesView.vue'
import AdminLocationsView from '@/views/admin/AdminLocationsView.vue'
import AdminEmployeesView from '@/views/admin/AdminEmployeesView.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  scrollBehavior(to) {
    if (to.hash) {
      return { el: to.hash, behavior: 'smooth' }
    }
    return { top: 0 }
  },
  routes: [
    {
      path: '/',
      component: StorefrontLayout,
      children: [
        { path: '', name: 'home', component: HomeView },
        { path: 'fleet', name: 'fleet', component: FleetView },
        { path: 'vehicles/:id', name: 'vehicle-detail', component: VehicleDetailView },
        { path: 'login', name: 'login', component: LoginView, meta: { guestOnly: true } },
        { path: 'register', name: 'register', component: RegisterView, meta: { guestOnly: true } },
        {
          path: 'my-bookings',
          name: 'my-bookings',
          component: MyBookingsView,
          meta: { requiresAuth: true },
        },
      ],
    },
    {
      path: '/admin',
      component: AdminLayout,
      meta: { requiresAuth: true, requiresStaff: true },
      children: [
        {
          path: '',
          name: 'admin-dashboard',
          component: AdminDashboardView,
          meta: { title: 'Operations Overview', subtitle: 'Live fleet utilization, revenue, and dispatch pipeline' },
        },
        {
          path: 'vehicles',
          name: 'admin-vehicles',
          component: AdminVehiclesView,
          meta: { title: 'Fleet Inventory', subtitle: 'Manage vehicles, branch assignments, and photos' },
        },
        {
          path: 'rentals',
          name: 'admin-rentals',
          component: AdminRentalsView,
          meta: { title: 'Rentals & Dispatch', subtitle: 'Check-out reservations, track active trips, and process returns' },
        },
        {
          path: 'payments',
          name: 'admin-payments',
          component: AdminPaymentsView,
          meta: { title: 'Payments Ledger', subtitle: 'Deposits, rental fees, late fees, and refunds' },
        },
        {
          path: 'customers',
          name: 'admin-customers',
          component: AdminCustomersView,
          meta: { title: 'Customer Directory', subtitle: 'Registered drivers and license records' },
        },
        {
          path: 'categories',
          name: 'admin-categories',
          component: AdminCategoriesView,
          meta: { title: 'Vehicle Categories', subtitle: 'Garage vehicle types and classifications' },
        },
        {
          path: 'locations',
          name: 'admin-locations',
          component: AdminLocationsView,
          meta: { title: 'Branch Network', subtitle: 'Regional pickup and drop-off hubs' },
        },
        {
          path: 'employees',
          name: 'admin-employees',
          component: AdminEmployeesView,
          meta: { title: 'Staff Directory', subtitle: 'Branch managers, rental agents, and fleet inspectors' },
        },
      ],
    },
  ],
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()
  if (!auth.initialized) {
    await auth.init()
  }

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  if (to.meta.requiresStaff && !auth.isStaff) {
    return { name: 'home' }
  }

  if (to.meta.guestOnly && auth.isAuthenticated) {
    return auth.isStaff ? { name: 'admin-dashboard' } : { name: 'home' }
  }

  return true
})

export default router
