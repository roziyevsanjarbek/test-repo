import { computed } from 'vue'
import { useAuthStore } from '@/stores/auth'

/**
 * IziCarrier's own admins: the backend sends the resolved permission list
 * (all of them for a super admin) and whether IziCarrier runs standalone.
 */
export function useCarrierAdminPermissions() {
  const auth = useAuthStore()
  const admin = computed(() => auth.user('carrier_admin'))
  const granted = computed(() => new Set(admin.value?.permissions ?? []))

  /** One permission, or a list where any one is enough. */
  function can(permission?: string | string[]): boolean {
    if (!permission || (Array.isArray(permission) && !permission.length)) return true
    if (admin.value?.is_super_admin) return true
    return (Array.isArray(permission) ? permission : [permission]).some((p) => granted.value.has(p))
  }

  /** Approval, packages, the support chat and data sources are this panel's only standalone. */
  const standalone = computed(() => admin.value?.standalone === true)

  return { can, standalone }
}
