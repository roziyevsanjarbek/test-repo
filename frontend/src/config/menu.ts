import type { Component } from 'vue'

/** A sidebar entry of a panel (PanelShell); each panel has its own list. */
export interface MenuItem {
  key: string
  icon: Component
  /** Route name; items without one are not built yet and show "soon". */
  route?: string
  /** Needed to see the item; with a list, any one of them is enough. */
  permission?: string | string[]
  /** Small red count next to the label (e.g. new applications). */
  badge?: number
}

export interface MenuGroup {
  key: string
  items: MenuItem[]
}
