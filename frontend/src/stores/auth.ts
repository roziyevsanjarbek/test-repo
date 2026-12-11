import { defineStore } from 'pinia'
import { reactive } from 'vue'
import { adminAuth, carrierAdminAuth, carrierAuth } from '@/api/auth'
import { getToken, setToken } from '@/api/http'
import { ROLES, type Role, type Session, type UserByRole } from '@/types/auth'

const USER_KEY = (role: Role) => `izi.user.${role}`

function readUser<R extends Role>(role: R): UserByRole[R] | null {
  try {
    const raw = localStorage.getItem(USER_KEY(role))
    return raw ? (JSON.parse(raw) as UserByRole[R]) : null
  } catch {
    return null
  }
}

function writeUser(role: Role, user: unknown): void {
  try {
    if (user) localStorage.setItem(USER_KEY(role), JSON.stringify(user))
    else localStorage.removeItem(USER_KEY(role))
  } catch {
    // ignore
  }
}

const logoutCalls: Record<Role, () => Promise<unknown>> = {
  admin: adminAuth.logout,
  carrier: carrierAuth.logout,
  carrier_admin: carrierAdminAuth.logout,
}

/** Each panel keeps its own session, so one browser can be signed in to several. */
export const useAuthStore = defineStore('auth', () => {
  const sessions = reactive({} as { [R in Role]: Session<R> | null })

  for (const role of ROLES) {
    const token = getToken(role)
    const user = readUser(role)
    ;(sessions as Record<Role, Session | null>)[role] = token && user ? { token, user } : null
  }

  function isSignedIn(role: Role): boolean {
    return sessions[role] !== null
  }

  function user<R extends Role>(role: R): UserByRole[R] | null {
    return (sessions[role]?.user as UserByRole[R] | undefined) ?? null
  }

  function signIn<R extends Role>(role: R, session: Session<R>): void {
    setToken(role, session.token)
    writeUser(role, session.user)
    ;(sessions as Record<Role, Session | null>)[role] = session
  }

  /** Replaces the cached user after a profile edit; the token stays. */
  function updateUser<R extends Role>(role: R, user: UserByRole[R]): void {
    const session = sessions[role]
    if (!session) return
    writeUser(role, user)
    ;(sessions as Record<Role, Session | null>)[role] = { token: session.token, user }
  }

  /** Forgets the session locally; used both on logout and when the token is rejected (401). */
  function clear(role: Role): void {
    setToken(role, null)
    writeUser(role, null)
    sessions[role] = null
  }

  async function signOut(role: Role): Promise<void> {
    try {
      await logoutCalls[role]()
    } catch {
      // the token may already be invalid — signing out locally is what matters
    }
    clear(role)
  }

  /**
   * Re-reads the admin (roles and permissions are cached from login, so a
   * permission granted later wouldn't show until the next sign-in).
   */
  async function refreshAdmin(): Promise<void> {
    const session = sessions.admin
    if (!session) return
    try {
      const user = await adminAuth.profile()
      if (sessions.admin?.token !== session.token) return
      writeUser('admin', user)
      sessions.admin = { token: session.token, user }
    } catch {
      // keep the cached user; a dead token is handled by the 401 interceptor
    }
  }

  /** Re-reads the carrier, e.g. after an admin changed which pages it sees. */
  async function refreshCarrier(): Promise<void> {
    const session = sessions.carrier
    if (!session) return
    try {
      const fresh = await carrierAuth.me()
      if (sessions.carrier?.token !== session.token) return
      const user = { ...session.user, ...fresh }
      writeUser('carrier', user)
      sessions.carrier = { token: session.token, user }
    } catch {
      // keep the cached user; a dead token is handled by the 401 interceptor
    }
  }

  /** Re-reads IziCarrier's admin: permissions and the standalone flag may have changed. */
  async function refreshCarrierAdmin(): Promise<void> {
    const session = sessions.carrier_admin
    if (!session) return
    try {
      const user = await carrierAdminAuth.me()
      if (sessions.carrier_admin?.token !== session.token) return
      writeUser('carrier_admin', user)
      sessions.carrier_admin = { token: session.token, user }
    } catch {
      // keep the cached user; a dead token is handled by the 401 interceptor
    }
  }

  return { sessions, isSignedIn, user, signIn, updateUser, clear, signOut, refreshAdmin, refreshCarrier, refreshCarrierAdmin }
})
