import { onBeforeUnmount, watch } from 'vue'
import { useNotificationsStore } from '@/stores/notifications'
import type { ModelStatusUpdatedEvent } from '@/types/notification'

/**
 * Calls `refresh` when a real-time event about `modelType` arrives, so open
 * lists update without a reload. Bursts of events collapse into one call.
 */
export function useLiveRefresh(modelType: string, refresh: (event: ModelStatusUpdatedEvent) => void, wait = 400): void {
  const store = useNotificationsStore()
  let timer: ReturnType<typeof setTimeout> | undefined

  watch(
    () => store.lastEvent,
    (event) => {
      if (!event || event.model_type !== modelType) return
      clearTimeout(timer)
      timer = setTimeout(() => refresh(event), wait)
    },
  )
  onBeforeUnmount(() => clearTimeout(timer))
}
