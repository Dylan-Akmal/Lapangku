import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import LoginPage from '../pages/LoginPage.vue'
import DashboardPage from '../pages/DashboardPage.vue'
import VenuesPage from '../pages/VenuesPage.vue'
import CourtsPage from '../pages/CourtsPage.vue'
import CourtSchedulePage from '../pages/CourtSchedulePage.vue'
import BookingsPage from '../pages/BookingsPage.vue'
import ReportsPage from '../pages/ReportsPage.vue'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/masuk', name: 'login', component: LoginPage, meta: { guest: true } },
    { path: '/', name: 'dashboard', component: DashboardPage },
    { path: '/tempat', name: 'venues', component: VenuesPage },
    { path: '/tempat/:venueId/lapangan', name: 'courts', component: CourtsPage },
    { path: '/lapangan/:courtId/jadwal', name: 'court-schedule', component: CourtSchedulePage },
    { path: '/pemesanan', name: 'bookings', component: BookingsPage },
    { path: '/laporan', name: 'reports', component: ReportsPage },
  ],
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()

  if (to.meta.guest) {
    return auth.isLoggedIn ? { name: 'dashboard' } : true
  }

  if (!auth.isLoggedIn) {
    return { name: 'login' }
  }

  if (!auth.user) {
    try {
      await auth.fetchUser()
    } catch {
      return { name: 'login' }
    }
  }

  return true
})

export default router