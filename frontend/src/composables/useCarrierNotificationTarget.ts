import { useRouter } from 'vue-router'
import type { AppNotification } from '@/types/notification'

/**
 * Vacancy notifications carry the vacancy, not the application: each type
 * opens that vacancy's applications at the stage it is about.
 */
const VACANCY_STATUS_BY_TYPE: Record<string, string> = {
  vacancy_application_received: 'pending',
  vacancy_application_document_uploaded: 'documents',
  vacancy_application_offer_accepted: 'hired',
  vacancy_application_offer_declined: 'rejected',
  vacancy_application_withdrawn: 'withdrawn',
}

/** Where a click on a carrier notification takes you. */
export function useCarrierNotificationTarget() {
  const router = useRouter()

  async function open(n: AppNotification): Promise<void> {
    if (n.notifiable_type === 'vacancy') {
      await router.push({
        name: 'carrier-applications',
        query: { vacancy: n.notifiable_id, status: VACANCY_STATUS_BY_TYPE[n.type] },
      })
      return
    }
    if (n.notifiable_type === 'cargo_trip_job') {
      // Trip progress arrives on the trip job too; the trip itself lives under "My trips".
      if (n.type === 'cargo_status_updated') await router.push({ name: 'carrier-assignments' })
      else await router.push({ name: 'carrier-trip-jobs', query: { open: n.notifiable_id } })
      return
    }
    if (n.notifiable_type === 'cargo_assignment') {
      await router.push({ name: 'carrier-assignments', query: { open: n.notifiable_id } })
      return
    }
    if (n.notifiable_type === 'transport_offer' || n.notifiable_type === 'transport_offer_request') {
      await router.push({ name: 'carrier-transport-offers', query: { tab: 'requests' } })
      return
    }
    if (n.notifiable_type === 'vehicle_service_record') {
      // The record's vehicle is looked up on the vehicles page, which then opens its service log.
      await router.push({ name: 'carrier-vehicles', query: { service_record: n.notifiable_id } })
      return
    }
    await router.push({ name: 'carrier-notifications' })
  }

  return { open }
}
