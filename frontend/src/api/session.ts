import type { Router } from 'vue-router'
import { http } from './http'
import { useAuthStore } from '@/stores/auth'
import { ROLES } from '@/types/auth'
import { carrierCan } from '@/config/carrierFeatures'
import { ElMessage } from 'element-plus'
import { tr } from '@/i18n'

/**
 * A 401 on a signed-in request means the token is gone: drop the session and go to that panel's login.
 * A carrier's 403 `feature_disabled` means an admin took a page away meanwhile: re-read the carrier
 * so the menu follows, and leave the page if it is the one that went away.
 * IziCarrier's admin panel answers 403 `carrier_admin_closed` when IziCarrier is connected to IziDriver
 * (IziDriver's admins do this work then): drop that session and say why.
 */
export function installSessionExpiry(router: Router): void {
  for (const role of ROLES) {
    http[role].interceptors.response.use(undefined, (error) => {
      const auth = useAuthStore()
      if (error?.response?.status === 401 && auth.isSignedIn(role)) {
        auth.clear(role)
        router.push({ name: `${role}-login`, query: { redirect: router.currentRoute.value.fullPath } })
      }
      if (role === 'carrier_admin' && error?.response?.status === 403 && error.response.data?.code === 'carrier_admin_closed' && auth.isSignedIn(role)) {
        auth.clear(role)
        ElMessage.error(tr('response.carrier_admin.panel_closed'))
        router.push({ name: 'carrier_admin-login' })
      }
      if (role === 'carrier' && error?.response?.status === 403 && error.response.data?.code === 'feature_disabled') {
        auth.refreshCarrier().then(() => {
          const current = router.currentRoute.value
          if (current.meta.role === 'carrier' && !carrierCan(auth.user('carrier'), current.meta.menu)) {
            router.replace({ name: 'carrier-home' })
          }
        })
      }
      return Promise.reject(error)
    })
  }
}
