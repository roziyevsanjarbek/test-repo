/** Mirrors docs/api/notifications-frontend.md §2. */
export interface AppNotification {
  id: number
  recipient_type: string
  recipient_id: number
  title: string
  message: string
  /** e.g. admin_service_submitted, admin_service_paid */
  type: string
  /** What it is about: service, driver, trip_declaration… */
  notifiable_type: string
  notifiable_id: number
  is_read: boolean
  read_at: string | null
  created_at: string
}

export interface NotificationPage {
  current_page: number
  data: AppNotification[]
  last_page: number
  per_page: number
  total: number
}

/** private-recipient.{guard}.{id} → .recipient.push.notification */
export interface RecipientPushEvent {
  data: { service: string; count: number }[]
  unread_count: number
}

/** private-recipient.{guard}.{id} → .model.status.updated */
export interface ModelStatusUpdatedEvent {
  model_type: string
  model_id: number
  status: string
}
