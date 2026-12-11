import { definePanel } from '../panel'

/** The public landing page — IziCarrier. */
export default definePanel({
  order: 30,
  routes: [{ path: '/', name: 'landing', component: () => import('@/views/LandingView.vue') }],
})
