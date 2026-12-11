import { ElMessage } from 'element-plus'
import { definePanel } from '../panel'
import { carrierCan } from '@/config/carrierFeatures'
import { useAuthStore } from '@/stores/auth'
import { useCarrierNotificationTarget } from '@/composables/useCarrierNotificationTarget'
import { i18n } from '@/i18n'

/** The carrier panel with its sign-up — IziCarrier. */

const LoginView = () => import('@/views/auth/LoginView.vue')
const SoonView = () => import('@/views/common/SoonView.vue')
const NotificationsView = () => import('@/views/common/NotificationsView.vue')

export default definePanel({
  role: 'carrier',
  order: 20,
  routes: [
    { path: '/carrier/login', name: 'carrier-login', component: LoginView, meta: { role: 'carrier', guest: true } },
    {
      path: '/carrier',
      component: () => import('@/layouts/CarrierLayout.vue'),
      meta: { role: 'carrier', auth: true },
      children: [
        {
          path: '',
          name: 'carrier-home',
          component: () => import('@/views/carrier/DashboardView.vue'),
          meta: { title: 'carrier.menu.dashboard', menu: 'dashboard' },
        },
        {
          path: 'vacancies',
          name: 'carrier-vacancies',
          component: () => import('@/views/carrier/VacanciesView.vue'),
          meta: { title: 'carrier.menu.vacancies', menu: 'vacancies' },
        },
        {
          path: 'employees',
          name: 'carrier-employees',
          component: () => import('@/views/carrier/EmployeesView.vue'),
          meta: { title: 'carrier.menu.employees', menu: 'employees' },
        },
        {
          path: 'vehicles',
          name: 'carrier-vehicles',
          component: () => import('@/views/carrier/VehiclesView.vue'),
          meta: { title: 'carrier.menu.vehicles', menu: 'vehicles' },
        },
        {
          path: 'trip-jobs',
          name: 'carrier-trip-jobs',
          component: () => import('@/views/carrier/TripJobsView.vue'),
          meta: { title: 'carrier.menu.trip_jobs', menu: 'trip_jobs' },
        },
        {
          // Applicants live in the trip's sheet now; old links and notifications land there.
          path: 'trip-jobs/:id/applicants',
          name: 'carrier-trip-applicants',
          redirect: (to) => ({ name: 'carrier-trip-jobs', query: { open: String(to.params.id), sec: 'applicants' } }),
        },
        {
          path: 'cargos',
          name: 'carrier-cargos',
          component: () => import('@/views/carrier/CargoMarketView.vue'),
          meta: { title: 'carrier.menu.cargos', menu: 'cargos' },
        },
        {
          path: 'assignments',
          name: 'carrier-assignments',
          component: () => import('@/views/carrier/AssignmentsView.vue'),
          meta: { title: 'carrier.menu.assignments', menu: 'assignments' },
        },
        {
          path: 'transport-offers',
          name: 'carrier-transport-offers',
          component: () => import('@/views/carrier/TransportOffersView.vue'),
          meta: { title: 'carrier.menu.transport_offers', menu: 'transport_offers' },
        },
        {
          path: 'truck-market',
          name: 'carrier-truck-market',
          component: () => import('@/views/carrier/TruckMarketView.vue'),
          meta: { title: 'carrier.menu.truck_market', menu: 'truck_market' },
        },
        {
          path: 'checkpoints',
          name: 'carrier-checkpoints',
          component: () => import('@/views/carrier/CheckpointsView.vue'),
          meta: { title: 'carrier.menu.checkpoints', menu: 'checkpoints' },
        },
        {
          path: 'fuel-stations',
          name: 'carrier-fuel-stations',
          component: () => import('@/views/carrier/FuelStationsView.vue'),
          meta: { title: 'carrier.menu.fuel_stations', menu: 'fuel_stations' },
        },
        {
          path: 'parkings',
          name: 'carrier-parkings',
          component: () => import('@/views/carrier/ParkingsView.vue'),
          meta: { title: 'carrier.menu.parkings', menu: 'parkings' },
        },
        {
          path: 'profile',
          name: 'carrier-profile',
          component: () => import('@/views/carrier/ProfileView.vue'),
          meta: { title: 'carrier.profile.title' },
        },
        {
          path: 'chat',
          name: 'carrier-chat',
          component: () => import('@/views/carrier/ChatView.vue'),
          meta: { title: 'carrier.menu.chat', menu: 'chat' },
        },
        {
          path: 'reviews',
          name: 'carrier-reviews',
          component: () => import('@/views/carrier/ReviewsView.vue'),
          meta: { title: 'carrier.menu.reviews', menu: 'reviews' },
        },
        {
          path: 'applications',
          name: 'carrier-applications',
          component: () => import('@/views/carrier/ApplicationsView.vue'),
          meta: { title: 'carrier.menu.applications', menu: 'applications' },
        },
        {
          path: 'notifications',
          name: 'carrier-notifications',
          component: NotificationsView,
          props: { useTarget: useCarrierNotificationTarget },
          meta: { title: 'carrier.menu.notifications', menu: 'notifications' },
        },
        { path: 'soon/:section', name: 'carrier-soon', component: SoonView },
      ],
    },
    {
      path: '/carrier/register',
      name: 'carrier-register',
      component: () => import('@/views/auth/CarrierRegisterView.vue'),
      meta: { role: 'carrier', guest: true },
    },
  ],
  guard(to) {
    // A page outside the carrier's package (an old link, a bookmark).
    if (to.meta.auth && !carrierCan(useAuthStore().user('carrier'), to.meta.menu)) {
      ElMessage.warning(i18n.global.t('carrier.feature_locked'))
      return { name: 'carrier-home' }
    }
    return true
  },
})
