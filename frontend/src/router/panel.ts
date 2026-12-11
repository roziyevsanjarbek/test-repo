import type { RouteLocationNormalized, RouteLocationRaw, RouteRecordRaw } from 'vue-router'
import type { Role } from '@/types/auth'

declare module 'vue-router' {
  interface RouteMeta {
    role?: Role
    /** Only for signed-out users of `role` (login, register). */
    guest?: boolean
    /** Needs a session of `role`. */
    auth?: boolean
    /** i18n key of the page title shown in the panel header. */
    title?: string
    /** Sidebar item this page belongs to. */
    menu?: string
    /** Admin permission needed to open the page; with a list, any one is enough. */
    permission?: string | string[]
  }
}

/**
 * One part of the app, kept whole by the project that serves it after the
 * split: the admin panel stays in IziDriver, the carrier panel and the landing
 * go to IziCarrier. Each part is a file in ./panels; the router takes whatever
 * files are there (tools/split/fork.php leaves out the other project's).
 */
export interface Panel {
  /** The signed-in area, for a panel; the landing has none. */
  role?: Role
  /** Routes of the part, its login (and sign-up) pages included. */
  routes: RouteRecordRaw[]
  /** Runs after the common sign-in checks, for this panel's pages only. */
  guard?: (to: RouteLocationNormalized) => true | RouteLocationRaw
  /** Without a landing, `/` leads to the home of the panel with the lowest order. */
  order: number
}

export function definePanel(panel: Panel): Panel {
  return panel
}
