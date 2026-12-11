import type { Panel } from './panel'
import type { Role } from '@/types/auth'

const modules = import.meta.glob<{ default: Panel }>('./panels/*.ts', { eager: true })

/** The parts this build serves (all of them in the monolith), in order. */
export const PANELS: Panel[] = Object.values(modules)
  .map((module) => module.default)
  .sort((a, b) => a.order - b.order)

/** Roles with a panel in this build: the login page offers only these. */
export const PANEL_ROLES: Role[] = PANELS.flatMap((panel) => (panel.role ? [panel.role] : []))

/** Whether this build has the public landing at `/`. */
export const HAS_LANDING = PANELS.some((panel) => panel.routes.some((route) => route.path === '/'))

export function panelOf(role: Role): Panel | undefined {
  return PANELS.find((panel) => panel.role === role)
}
