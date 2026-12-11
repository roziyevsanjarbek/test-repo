import Echo from 'laravel-echo'
import Pusher from 'pusher-js'
import { http } from '@/api/http'
import type { Role } from '@/types/auth'

export type EchoClient = Echo<'pusher'>

const KEY = import.meta.env.VITE_PUSHER_APP_KEY
const CLUSTER = import.meta.env.VITE_PUSHER_APP_CLUSTER || 'ap2'

export const realtimeConfigured = !!KEY

/**
 * One connection per panel. Private channels are authorised through our own
 * axios client, so the call carries that panel's bearer token and goes via
 * the same base URL / dev proxy as every other API request.
 */
export function createEcho(role: Role): EchoClient | null {
  if (!KEY) return null

  return new Echo({
    broadcaster: 'pusher',
    key: KEY,
    cluster: CLUSTER,
    forceTLS: true,
    Pusher,
    authorizer: (channel: { name: string }) => ({
      authorize: (socketId: string, callback: (error: Error | null, data: any) => void) => {
        http[role]
          .post('/broadcasting/auth', { socket_id: socketId, channel_name: channel.name })
          .then((response) => callback(null, response.data))
          .catch((error) => callback(error instanceof Error ? error : new Error(String(error)), null))
      },
    }),
  })
}
