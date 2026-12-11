import { definePanel } from '../panel'
import { useCarrierAdminPermissions } from '@/composables/useCarrierAdminPermissions'
import { STANDALONE_ONLY } from '@/config/carrierAdminMenu'

/** IziCarrier's own admin panel — goes with IziCarrier (project-split-plan.md §11). */

const LoginView = () => import('@/views/auth/LoginView.vue')
const SoonView = () => import('@/views/common/SoonView.vue')

export default definePanel({
  role: 'carrier_admin',
  order: 25,
  routes: [
    { path: '/carrier-admin/login', name: 'carrier_admin-login', component: LoginView, meta: { role: 'carrier_admin', guest: true } },
    {
      path: '/carrier-admin',
      component: () => import('@/layouts/CarrierAdminLayout.vue'),
      meta: { role: 'carrier_admin', auth: true },
      children: [
        {
          path: '',
          name: 'carrier_admin-home',
          component: () => import('@/views/carrier-admin/DashboardView.vue'),
          meta: { title: 'carrier_admin.menu.dashboard', menu: 'dashboard' },
        },
        {
          path: 'profile',
          name: 'carrier_admin-profile',
          component: () => import('@/views/carrier-admin/ProfileView.vue'),
          meta: { title: 'carrier_admin.profile.title' },
        },
        {
          path: 'carriers',
          name: 'carrier_admin-carriers',
          component: () => import('@/views/carrier-admin/CarriersView.vue'),
          meta: { title: 'carrier_admin.menu.carriers', menu: 'carriers', permission: 'carriers.view' },
        },
        {
          path: 'packages',
          name: 'carrier_admin-packages',
          component: () => import('@/views/carrier-admin/PackagesView.vue'),
          meta: { title: 'carrier_admin.menu.packages', menu: 'packages', permission: 'carriers.view' },
        },
        {
          path: 'moderation',
          name: 'carrier_admin-moderation',
          component: () => import('@/views/carrier-admin/ModerationView.vue'),
          meta: { title: 'carrier_admin.menu.moderation', menu: 'moderation', permission: 'moderation.manage' },
        },
        {
          path: 'support',
          name: 'carrier_admin-support',
          component: () => import('@/views/carrier-admin/SupportView.vue'),
          meta: { title: 'carrier_admin.menu.support', menu: 'support', permission: 'support.answer' },
        },
        {
          path: 'announcements',
          name: 'carrier_admin-announcements',
          component: () => import('@/views/carrier-admin/AnnouncementsView.vue'),
          meta: { title: 'carrier_admin.menu.announcements', menu: 'announcements', permission: 'notifications.send' },
        },
        {
          path: 'wallets',
          name: 'carrier_admin-wallets',
          component: () => import('@/views/carrier-admin/WalletsView.vue'),
          meta: { title: 'carrier_admin.menu.wallets', menu: 'wallets', permission: 'wallet.manage' },
        },
        {
          path: 'references',
          name: 'carrier_admin-references',
          component: () => import('@/views/carrier-admin/ReferencesView.vue'),
          meta: { title: 'carrier_admin.menu.references', menu: 'references', permission: 'references.manage' },
        },
        {
          path: 'data-sources',
          name: 'carrier_admin-data-sources',
          component: () => import('@/views/carrier-admin/DataSourcesView.vue'),
          meta: { title: 'carrier_admin.menu.data_sources', menu: 'data_sources', permission: 'sources.manage' },
        },
        {
          path: 'settings',
          name: 'carrier_admin-settings',
          component: () => import('@/views/carrier-admin/SettingsView.vue'),
          meta: { title: 'carrier_admin.menu.settings', menu: 'settings', permission: 'settings.manage' },
        },
        {
          path: 'admins',
          name: 'carrier_admin-admins',
          component: () => import('@/views/carrier-admin/AdminsView.vue'),
          meta: { title: 'carrier_admin.menu.admins', menu: 'admins', permission: 'admins.manage' },
        },
        {
          path: 'roles',
          name: 'carrier_admin-roles',
          component: () => import('@/views/carrier-admin/RolesView.vue'),
          meta: { title: 'carrier_admin.menu.roles', menu: 'roles', permission: 'admins.manage' },
        },
        {
          path: 'audit',
          name: 'carrier_admin-audit',
          component: () => import('@/views/carrier-admin/AuditLogView.vue'),
          meta: { title: 'carrier_admin.menu.audit', menu: 'audit', permission: 'audit.view' },
        },
        { path: 'soon/:section', name: 'carrier_admin-soon', component: SoonView },
      ],
    },
  ],
  guard(to) {
    const { can, standalone } = useCarrierAdminPermissions()
    if (to.meta.permission && !can(to.meta.permission)) return { name: 'carrier_admin-home' }
    if (to.meta.menu && STANDALONE_ONLY.includes(to.meta.menu) && !standalone.value) return { name: 'carrier_admin-home' }
    return true
  },
})
