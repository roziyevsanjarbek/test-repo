import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { HAS_LANDING, PANELS, PANEL_ROLES, panelOf } from './registry'

// The parts of the app are in ./panels (panel.ts): the monolith serves all of
// them, each project after the split only its own.
const routes: RouteRecordRaw[] = PANELS.flatMap((panel) => panel.routes)
if (!HAS_LANDING && PANEL_ROLES.length) {
  routes.push({ path: '/', redirect: { name: `${PANEL_ROLES[0]}-home` } })
}
routes.push({ path: '/:pathMatch(.*)*', redirect: '/' })

export const router = createRouter({
  history: createWebHistory(),
  routes,
})

router.beforeEach((to) => {
  const role = to.meta.role
  if (!role) return true

  const auth = useAuthStore()
  if (to.meta.auth && !auth.isSignedIn(role)) {
    return { name: `${role}-login`, query: { redirect: to.fullPath } }
  }
  if (to.meta.guest && auth.isSignedIn(role)) {
    return { name: `${role}-home` }
  }
  return panelOf(role)?.guard?.(to) ?? true
})
