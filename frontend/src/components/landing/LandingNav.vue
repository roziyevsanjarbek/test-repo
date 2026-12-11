<script setup lang="ts">
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import { ArrowDown, ArrowRight } from '@element-plus/icons-vue'
import BrandLogo from '@/components/BrandLogo.vue'
import LocaleSwitcher from '@/components/LocaleSwitcher.vue'
import ThemeToggle from '@/components/ThemeToggle.vue'
import { useScrollY } from './motion'

defineProps<{ links: { href: string; label: string }[] }>()

const router = useRouter()
const scrollY = useScrollY()
// Transparent over the hero photo, a frosted bar once the page moves.
const solid = computed(() => scrollY.value > 24)
</script>

<template>
  <header class="nav" :class="{ 'nav--solid': solid }">
    <div class="nav__inner lp-container">
      <router-link to="/" class="nav__brand" aria-label="IziCarrier">
        <BrandLogo :inverted="!solid" />
      </router-link>

      <nav class="nav__links">
        <a v-for="l in links" :key="l.href" :href="l.href">{{ l.label }}</a>
      </nav>

      <div class="nav__tools">
        <ThemeToggle class="nav__chip" />
        <LocaleSwitcher class="nav__chip" />
        <el-dropdown trigger="click" @command="(role: string) => router.push(`/${role}/login`)">
          <button type="button" class="nav__login">
            {{ $t('auth.login.submit') }} <el-icon :size="12"><ArrowDown /></el-icon>
          </button>
          <template #dropdown>
            <el-dropdown-menu>
              <el-dropdown-item command="carrier">{{ $t('roles.carrier') }}</el-dropdown-item>
            </el-dropdown-menu>
          </template>
        </el-dropdown>
        <router-link to="/carrier/register" class="nav__cta">
          {{ $t('landing.nav.start') }} <el-icon><ArrowRight /></el-icon>
        </router-link>
      </div>
    </div>
  </header>
</template>

<style scoped>
.nav {
  position: fixed;
  inset: 0 0 auto;
  z-index: 50;
  color: #fff;
  transition:
    background-color 0.35s ease,
    box-shadow 0.35s ease,
    color 0.35s ease;
}
.nav__inner {
  display: flex;
  align-items: center;
  gap: 32px;
  height: 76px;
  transition: height 0.35s ease;
}
.nav--solid {
  color: var(--text);
  background: color-mix(in srgb, var(--surface) 82%, transparent);
  backdrop-filter: saturate(1.6) blur(16px);
  box-shadow: 0 1px 0 var(--border);
}
.nav--solid .nav__inner {
  height: 64px;
}
.nav__brand {
  display: inline-flex;
  flex: none;
}
.nav__links {
  display: flex;
  gap: 28px;
  margin-right: auto;
}
.nav__links a {
  position: relative;
  color: inherit;
  font-size: 14.5px;
  font-weight: 600;
  opacity: 0.86;
}
.nav__links a::after {
  content: '';
  position: absolute;
  left: 0;
  right: 0;
  bottom: -6px;
  height: 2px;
  border-radius: 2px;
  background: var(--lp-amber);
  transform: scaleX(0);
  transform-origin: left;
  transition: transform 0.3s var(--lp-ease);
}
.nav__links a:hover {
  opacity: 1;
}
.nav__links a:hover::after {
  transform: scaleX(1);
}
.nav__tools {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-left: auto;
}
.nav:not(.nav--solid) .nav__chip:is(button),
.nav:not(.nav--solid) .nav__chip :deep(button) {
  border-color: rgba(255, 255, 255, 0.2);
  background: rgba(255, 255, 255, 0.08);
  color: #fff;
}
.nav__login {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  height: 38px;
  padding: 0 14px;
  border: 0;
  border-radius: 999px;
  background: transparent;
  color: var(--text);
  font: 600 14.5px var(--font-sans);
  cursor: pointer;
}
.nav:not(.nav--solid) .nav__login {
  color: #fff;
}
.nav__login:hover {
  background: color-mix(in srgb, currentColor 10%, transparent);
}
.nav__cta {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  height: 40px;
  padding: 0 18px;
  border-radius: 999px;
  background: var(--lp-amber);
  color: #1b1202;
  font-size: 14.5px;
  font-weight: 700;
  transition:
    transform 0.2s ease,
    box-shadow 0.2s ease;
}
.nav__cta:hover {
  color: #1b1202;
  transform: translateY(-1px);
  box-shadow: 0 10px 24px -10px rgba(245, 165, 36, 0.9);
}
@media (max-width: 1180px) {
  .nav__links {
    display: none;
  }
}
@media (max-width: 640px) {
  .nav__inner {
    gap: 12px;
  }
  .nav__cta,
  .nav__chip:is(button) {
    display: none;
  }
}
</style>
