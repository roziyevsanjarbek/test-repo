import { ref } from 'vue'
import { applicationsApi } from '@/api/carrier'

// Module-level, so the sidebar badge and the pages share one value.
const pendingApplications = ref(0)

/** Counters shown in the carrier sidebar (currently: applications waiting for an answer). */
export function useCarrierCounters() {
  async function refresh(): Promise<void> {
    pendingApplications.value = await applicationsApi.count({ status: 'pending' }).catch(() => pendingApplications.value)
  }
  return { pendingApplications, refresh }
}
