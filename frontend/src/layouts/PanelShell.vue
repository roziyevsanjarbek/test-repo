<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { ArrowDown, Expand, Fold, SwitchButton } from '@element-plus/icons-vue'
import BrandLogo from '@/components/BrandLogo.vue'
import LocaleSwitcher from '@/components/LocaleSwitcher.vue'
import ThemeToggle from '@/components/ThemeToggle.vue'
import type { MenuGroup, MenuItem } from '@/config/menu'

/**
 * The panel frame shared by the admin and carrier panels:
 * sidebar with groups, collapse and mobile drawer, top bar with title,
 * tools and profile menu. Each panel brings its own menu, labels and logic.
 */
const props = defineProps<{
  menu: MenuGroup[]
  /** i18n prefix of the menu labels: `${prefix}.menu.<key>`, `${prefix}.menu_groups.<key>`. */
  prefix: string
  homeRoute: string
  soonRoute: string
  user: { name: string; subtitle?: string; email?: string; avatar?: string | null } | null
}>()
const emit = defineEmits<{ logout: [] }>()

const route = useRoute()

const COLLAPSE_KEY = `izi.${props.prefix}.sidebar`
function readCollapsed(): boolean {
  try {
    return localStorage.getItem(COLLAPSE_KEY) === '1'
  } catch {
    return false
  }
}

const collapsed = ref(readCollapsed())
const mobileOpen = ref(false)

// Below 1024px the sidebar is an off-canvas drawer, so "collapsed" does not apply.
const mobileQuery = window.matchMedia('(max-width: 1024px)')
const isMobile = ref(mobileQuery.matches)
const onMedia = (e: MediaQueryListEvent) => (isMobile.value = e.matches)
mobileQuery.addEventListener('change', onMedia)
onBeforeUnmount(() => mobileQuery.removeEventListener('change', onMedia))

watch(collapsed, (value) => {
  try {
    localStorage.setItem(COLLAPSE_KEY, value ? '1' : '0')
  } catch {
    // ignore
  }
})
watch(() => route.fullPath, () => (mobileOpen.value = false))

const initials = computed(() =>
  (props.user?.name || props.user?.email || '?')
    .split(/\s+/)
    .map((w) => w[0])
    .join('')
    .slice(0, 2)
    .toUpperCase(),
)
const pageTitle = computed(() => {
  const section = route.params.section
  if (typeof section === 'string') return `${props.prefix}.menu.${section}`
  return (route.meta.title as string | undefined) ?? ''
})

function isActive(item: MenuItem): boolean {
  return route.meta.menu === item.key || route.params.section === item.key
}

function itemTarget(item: MenuItem) {
  return item.route ? { name: item.route } : { name: props.soonRoute, params: { section: item.key } }
}
</script>

<template>
  <div class="shell" :class="{ 'shell--collapsed': collapsed && !isMobile, 'shell--mobile-open': mobileOpen }">
    <div class="scrim" @click="mobileOpen = false" />

    <aside class="side">
      <div class="side__head">
        <router-link :to="{ name: homeRoute }" class="side__logo">
          <BrandLogo inverted :size="32" />
        </router-link>
      </div>

      <nav class="side__nav">
        <section v-for="group in menu" :key="group.key" class="group">
          <p class="group__title">{{ $t(`${prefix}.menu_groups.${group.key}`) }}</p>
          <el-tooltip
            v-for="item in group.items"
            :key="item.key"
            :content="item.route ? $t(`${prefix}.menu.${item.key}`) : `${$t(`${prefix}.menu.${item.key}`)} · ${$t('admin.soon')}`"
            placement="right"
            :disabled="!collapsed && !!item.route"
          >
            <router-link :to="itemTarget(item)" class="item" :class="{ 'item--active': isActive(item), 'item--soon': !item.route }">
              <el-icon :size="18" class="item__icon"><component :is="item.icon" /></el-icon>
              <span class="item__label">{{ $t(`${prefix}.menu.${item.key}`) }}</span>
              <span v-if="item.badge" class="item__badge">{{ item.badge > 99 ? '99+' : item.badge }}</span>
              <span v-else-if="!item.route" class="item__soon" aria-hidden="true" />
            </router-link>
          </el-tooltip>
        </section>
      </nav>

      <button type="button" class="side__collapse" @click="collapsed = !collapsed">
        <el-icon :size="16"><Expand v-if="collapsed" /><Fold v-else /></el-icon>
        <span>{{ $t('admin.collapse') }}</span>
      </button>
    </aside>

    <div class="main">
      <header class="top">
        <button type="button" class="top__burger" :aria-label="$t('admin.open_menu')" @click="mobileOpen = true">
          <el-icon :size="20"><Expand /></el-icon>
        </button>
        <div class="top__title">
          <h1>{{ pageTitle ? $t(pageTitle) : '' }}</h1>
        </div>
        <div class="top__tools">
          <slot name="tools" />
          <ThemeToggle />
          <LocaleSwitcher />
          <el-dropdown trigger="click">
            <button type="button" class="me">
              <span class="me__avatar"><img v-if="user?.avatar" :src="user.avatar" alt="" /><template v-else>{{ initials }}</template></span>
              <span class="me__text">
                <b>{{ user?.name }}</b>
                <small>{{ user?.subtitle }}</small>
              </span>
              <el-icon :size="12"><ArrowDown /></el-icon>
            </button>
            <template #dropdown>
              <div class="me__card">
                <b>{{ user?.name }}</b>
                <span>{{ user?.email }}</span>
              </div>
              <el-dropdown-menu>
                <slot name="menu" />
                <el-dropdown-item :icon="SwitchButton" @click="emit('logout')">{{ $t('auth.logout') }}</el-dropdown-item>
              </el-dropdown-menu>
            </template>
          </el-dropdown>
        </div>
      </header>

      <main class="content">
        <slot name="banner" />
        <router-view v-slot="{ Component }">
          <transition name="page" mode="out-in">
            <component :is="Component" :key="route.matched[1]?.path" />
          </transition>
        </router-view>
      </main>
    </div>
  </div>
</template>

<style>
.panel-toast {
  cursor: pointer;
  border-radius: 14px !important;
}
.panel-toast .toast-msg {
  display: block;
  color: var(--text-muted);
}
</style>

<style scoped>
.shell {
  --side-w: 268px;
  min-height: 100vh;
  display: grid;
  grid-template-columns: var(--side-w) 1fr;
  transition: grid-template-columns 0.2s ease;
}
.shell--collapsed {
  --side-w: 76px;
}

/* ---------- sidebar ---------- */
.side {
  position: sticky;
  top: 0;
  height: 100vh;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  color: var(--side-fg);
  background: var(--side-bg);
  border-right: 1px solid var(--side-border);
  z-index: 30;
}
.side__head {
  display: flex;
  align-items: center;
  height: 68px;
  padding: 0 22px;
  flex: none;
}
.side__logo {
  display: flex;
}
.side__logo :deep(.logo--inverted) {
  color: var(--side-fg-hover);
}
.shell--collapsed .side__logo :deep(.logo__text) {
  display: none;
}
.side__nav {
  flex: 1;
  overflow-y: auto;
  padding: 4px 12px 16px;
  scrollbar-width: thin;
  scrollbar-color: var(--side-divider) transparent;
}
.group + .group {
  margin-top: 18px;
}
.group__title {
  margin: 0 0 6px;
  padding: 0 12px;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: var(--side-muted);
  white-space: nowrap;
}
.shell--collapsed .group__title {
  visibility: hidden;
  height: 0;
  margin: 0;
}
.shell--collapsed .group + .group {
  margin-top: 10px;
  padding-top: 10px;
  border-top: 1px solid var(--side-divider);
}
.item {
  position: relative;
  display: flex;
  align-items: center;
  gap: 12px;
  height: 40px;
  padding: 0 12px;
  margin: 2px 0;
  border-radius: 10px;
  color: var(--side-fg);
  font-weight: 500;
  font-size: 14px;
  white-space: nowrap;
  transition: background-color 0.15s ease, color 0.15s ease;
}
.item:hover {
  background: var(--side-hover-bg);
  color: var(--side-fg-hover);
}
.item--active {
  background: var(--side-active-bg);
  color: var(--side-active-fg);
}
.item--active::before {
  content: '';
  position: absolute;
  left: -12px;
  top: 9px;
  bottom: 9px;
  width: 3px;
  border-radius: 0 3px 3px 0;
  background: var(--side-active-bar);
}
.item--active .item__icon {
  color: var(--side-active-icon);
}
.item--soon {
  color: var(--side-muted);
}
.item__icon {
  flex: none;
}
.item__label {
  flex: 1;
  overflow: hidden;
  text-overflow: ellipsis;
}
.item__badge {
  flex: none;
  min-width: 20px;
  height: 20px;
  padding: 0 6px;
  border-radius: 999px;
  background: var(--side-badge-bg);
  color: var(--side-badge-fg);
  font-size: 11px;
  font-weight: 700;
  line-height: 20px;
  text-align: center;
}
.shell--collapsed .item__badge {
  position: absolute;
  top: 4px;
  right: 6px;
  min-width: 8px;
  width: 8px;
  height: 8px;
  padding: 0;
  font-size: 0;
}
.item__soon {
  flex: none;
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: var(--side-divider);
}
.shell--collapsed .item {
  justify-content: center;
  padding: 0;
}
.shell--collapsed .item__label,
.shell--collapsed .item__soon {
  display: none;
}
.side__collapse {
  display: flex;
  align-items: center;
  gap: 12px;
  height: 52px;
  padding: 0 24px;
  border: 0;
  border-top: 1px solid var(--side-divider);
  background: none;
  color: var(--side-muted);
  font: 500 13.5px var(--font-sans);
  cursor: pointer;
  white-space: nowrap;
}
.side__collapse:hover {
  color: var(--side-fg-hover);
}
.shell--collapsed .side__collapse {
  justify-content: center;
  padding: 0;
}
.shell--collapsed .side__collapse span {
  display: none;
}

/* ---------- top bar ---------- */
.main {
  min-width: 0;
  display: flex;
  flex-direction: column;
}
.top {
  position: sticky;
  top: 0;
  z-index: 20;
  display: flex;
  align-items: center;
  gap: 16px;
  height: 68px;
  padding: 0 28px;
  background: var(--top-bg);
  backdrop-filter: saturate(1.4) blur(12px);
  border-bottom: 1px solid var(--border);
}
.top__burger {
  display: none;
  border: 0;
  background: none;
  color: var(--text);
  cursor: pointer;
}
.top__title {
  flex: 1;
  min-width: 0;
}
.top__title h1 {
  margin: 0;
  font-size: 19px;
  font-weight: 700;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.top__tools {
  display: flex;
  align-items: center;
  gap: 8px;
}
.me {
  display: flex;
  align-items: center;
  gap: 10px;
  height: 44px;
  padding: 0 10px 0 4px;
  border: 1px solid var(--border);
  border-radius: 999px;
  background: var(--surface);
  color: var(--text);
  cursor: pointer;
}
.me__avatar {
  display: grid;
  place-items: center;
  overflow: hidden;
  width: 34px;
  height: 34px;
  border-radius: 50%;
  background: var(--avatar-bg);
  color: #fff;
  font: 700 13px var(--font-display);
}
.me__avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  background: #fff;
}
.me__text {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  line-height: 1.2;
  text-align: left;
}
.me__text b {
  font-size: 13.5px;
  max-width: 150px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.me__text small {
  font-size: 11.5px;
  color: var(--text-soft);
}
.me__card {
  display: flex;
  flex-direction: column;
  padding: 12px 16px;
  border-bottom: 1px solid var(--border);
  min-width: 220px;
}
.me__card span {
  font-size: 12.5px;
  color: var(--text-muted);
}
.content {
  flex: 1;
  padding: 28px;
}
.page-enter-active,
.page-leave-active {
  transition: opacity 0.15s ease, transform 0.15s ease;
}
.page-enter-from {
  opacity: 0;
  transform: translateY(6px);
}
.page-leave-to {
  opacity: 0;
}
.scrim {
  display: none;
}

/* ---------- mobile ---------- */
@media (max-width: 1024px) {
  .shell {
    grid-template-columns: 1fr;
  }
  .side {
    position: fixed;
    inset: 0 auto 0 0;
    width: 280px;
    transform: translateX(-100%);
    transition: transform 0.25s ease;
  }
  .shell--mobile-open .side {
    transform: none;
  }
  .side__collapse {
    display: none;
  }
  .scrim {
    position: fixed;
    inset: 0;
    z-index: 25;
    background: rgba(5, 10, 25, 0.5);
    opacity: 0;
    pointer-events: none;
    transition: opacity 0.2s ease;
  }
  .shell--mobile-open .scrim {
    display: block;
    opacity: 1;
    pointer-events: auto;
  }
  .top__burger {
    display: inline-flex;
  }
  .top {
    padding: 0 16px;
  }
  .me__text {
    display: none;
  }
  .content {
    padding: 20px 16px;
  }
}
</style>
