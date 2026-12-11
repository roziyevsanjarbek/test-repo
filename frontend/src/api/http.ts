import axios from 'axios'
import type { Role } from '@/types/auth'
import { i18n } from '@/i18n'

const TOKEN_KEY = (role: Role) => `izi.token.${role}`

export function getToken(role: Role): string | null {
  try {
    return localStorage.getItem(TOKEN_KEY(role))
  } catch {
    return null
  }
}

export function setToken(role: Role, token: string | null): void {
  try {
    if (token) localStorage.setItem(TOKEN_KEY(role), token)
    else localStorage.removeItem(TOKEN_KEY(role))
  } catch {
    // storage unavailable (private mode) — the session just won't survive a reload
  }
}

/** One axios instance per role, so each panel sends its own bearer token. */
export function createClient(role: Role) {
  const client = axios.create({
    baseURL: import.meta.env.VITE_API_URL || '/api',
    headers: { Accept: 'application/json' },
  })

  client.interceptors.request.use((config) => {
    const token = getToken(role)
    if (token) config.headers.Authorization = `Bearer ${token}`
    config.headers['Accept-Language'] = i18n.global.locale.value
    return config
  })

  return client
}

export const http = {
  admin: createClient('admin'),
  carrier: createClient('carrier'),
  carrier_admin: createClient('carrier_admin'),
}
