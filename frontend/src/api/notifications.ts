import { http } from './http'
import type { Role } from '@/types/auth'
import type { AppNotification, NotificationPage } from '@/types/notification'

const base = (role: Role) => `/${role}/notifications`

/** The notification endpoints answer without the usual { success, data } envelope. */
export const notificationsApi = {
  async list(role: Role, page = 1, filter?: string[]): Promise<NotificationPage> {
    const { data } = await http[role].get<NotificationPage>(base(role), {
      params: { page, ...(filter?.length ? { filter: filter.join(',') } : {}) },
    })
    return data
  },

  async unreadCount(role: Role): Promise<number> {
    const { data } = await http[role].get<{ total: number }>(`${base(role)}/undercount`)
    return data.total ?? 0
  },

  async show(role: Role, id: number): Promise<AppNotification> {
    const { data } = await http[role].get<AppNotification>(`${base(role)}/${id}`)
    return data
  },

  markRead: (role: Role, id: number) => http[role].put(`${base(role)}/${id}`),

  /** All, or only those of the given `filter` (notifiable types). */
  markAllRead: (role: Role, filter?: string[]) =>
    http[role].post(`${base(role)}/mark-all-as-read`, null, { params: filter?.length ? { filter: filter.join(',') } : {} }),
}
