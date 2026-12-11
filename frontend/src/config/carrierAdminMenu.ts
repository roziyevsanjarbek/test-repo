import {
  ChatDotRound,
  Collection,
  Connection,
  DataLine,
  Document,
  Files,
  Key,
  Promotion,
  Setting,
  Tickets,
  User,
  Van,
  Wallet,
} from '@element-plus/icons-vue'
import type { MenuGroup } from './menu'

/** Sections shown only when IziCarrier runs standalone (connected, IziDriver's admins do this work). */
export const STANDALONE_ONLY = ['support', 'data_sources']

/** IziCarrier's own admin panel (project-split-plan.md §11). */
export const CARRIER_ADMIN_MENU: MenuGroup[] = [
  {
    key: 'main',
    items: [{ key: 'dashboard', icon: DataLine, route: 'carrier_admin-home' }],
  },
  {
    key: 'carriers',
    items: [
      { key: 'carriers', icon: Van, route: 'carrier_admin-carriers', permission: 'carriers.view' },
      { key: 'packages', icon: Collection, route: 'carrier_admin-packages', permission: 'carriers.view' },
    ],
  },
  {
    key: 'work',
    items: [
      { key: 'moderation', icon: Tickets, route: 'carrier_admin-moderation', permission: 'moderation.manage' },
      { key: 'support', icon: ChatDotRound, route: 'carrier_admin-support', permission: 'support.answer' },
      { key: 'announcements', icon: Promotion, route: 'carrier_admin-announcements', permission: 'notifications.send' },
      { key: 'wallets', icon: Wallet, route: 'carrier_admin-wallets', permission: 'wallet.manage' },
    ],
  },
  {
    key: 'system',
    items: [
      { key: 'references', icon: Files, route: 'carrier_admin-references', permission: 'references.manage' },
      { key: 'data_sources', icon: Connection, route: 'carrier_admin-data-sources', permission: 'sources.manage' },
      { key: 'settings', icon: Setting, route: 'carrier_admin-settings', permission: 'settings.manage' },
      { key: 'admins', icon: User, route: 'carrier_admin-admins', permission: 'admins.manage' },
      { key: 'roles', icon: Key, route: 'carrier_admin-roles', permission: 'admins.manage' },
      { key: 'audit', icon: Document, route: 'carrier_admin-audit', permission: 'audit.view' },
    ],
  },
]
