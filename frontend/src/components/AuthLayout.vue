<script setup lang="ts">
import { ArrowLeft } from '@element-plus/icons-vue'
import BrandLogo from '@/components/BrandLogo.vue'
import BrandPanel from '@/components/BrandPanel.vue'
import { BRAND_PHOTOS } from '@/components/brandPhotos'
import LocaleSwitcher from '@/components/LocaleSwitcher.vue'
import ThemeToggle from '@/components/ThemeToggle.vue'
import { useBrandTheme } from '@/composables/useBrandTheme'
import type { Role } from '@/types/auth'
import { HAS_LANDING } from '@/router/registry'

const props = defineProps<{ role: Role; wide?: boolean }>()
const photo = BRAND_PHOTOS[props.role]

// Sign-in and registration wear the app's colours (styles/brand-theme.css).
useBrandTheme()
</script>

<template>
  <div class="auth">
    <BrandPanel :role="role" class="auth__brand" />

    <main class="auth__main">
      <header class="auth__top">
        <router-link v-if="HAS_LANDING" to="/" class="auth__back">
          <el-icon><ArrowLeft /></el-icon>
          <span>{{ $t('auth.home') }}</span>
        </router-link>
        <span v-else />
        <router-link to="/" class="auth__mobile-logo"><BrandLogo :size="30" /></router-link>
        <div class="auth__tools">
          <ThemeToggle />
          <LocaleSwitcher />
        </div>
      </header>

      <!-- Phones and tablets hide the side panel; a photo banner keeps the same mood. -->
      <div class="auth__banner">
        <img :src="photo.src" alt="" :style="{ objectPosition: photo.position, transform: photo.mirror ? 'scaleX(-1)' : undefined }" />
        <span class="auth__banner-shade" />
        <span class="auth__banner-text">
          <small>{{ $t(`roles.${role}`) }}</small>
          <b>{{ $t(`brand.title.${role}`) }}</b>
        </span>
      </div>

      <section class="auth__content" :class="{ 'auth__content--wide': wide }">
        <slot />
      </section>

      <footer class="auth__foot">
        <a href="/privacy-policy" target="_blank" rel="noopener">{{ $t('auth.register.privacy_link_short') }}</a>
      </footer>
    </main>
  </div>
</template>

<style scoped>
.auth {
  min-height: 100vh;
  display: grid;
  grid-template-columns: minmax(420px, 46%) 1fr;
}
.auth__brand {
  position: sticky;
  top: 0;
  height: 100vh;
}
.auth__main {
  position: relative;
  display: flex;
  flex-direction: column;
  min-width: 0;
  padding: 20px 40px;
  isolation: isolate;
}
/* Soft glow and dot grid behind the form. */
.auth__main::before {
  content: '';
  position: absolute;
  inset: 0;
  z-index: -1;
  background:
    radial-gradient(40% 30% at 100% 0%, color-mix(in srgb, var(--el-color-primary) 14%, transparent), transparent 70%),
    radial-gradient(30% 25% at 0% 100%, rgba(245, 165, 36, 0.08), transparent 70%),
    radial-gradient(circle at 1px 1px, color-mix(in srgb, var(--border-strong) 70%, transparent) 1px, transparent 0) 0 0 / 22px 22px;
  mask-image: linear-gradient(180deg, #000, transparent 85%);
  pointer-events: none;
}
.auth__top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}
.auth__back {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  height: 36px;
  padding: 0 14px 0 10px;
  border: 1px solid var(--border);
  border-radius: 999px;
  background: var(--surface);
  transition:
    border-color 0.2s ease,
    color 0.2s ease;
  color: var(--text-muted);
  font-weight: 500;
  font-size: 14px;
}
.auth__back:hover {
  border-color: var(--border-strong);
  color: var(--text);
}
.auth__back .el-icon {
  transition: transform 0.25s ease;
}
.auth__back:hover .el-icon {
  transform: translateX(-3px);
}
.auth__banner {
  display: none;
}
.auth__mobile-logo {
  display: none;
}
.auth__tools {
  display: flex;
  align-items: center;
  gap: 8px;
}
.auth__content {
  width: 100%;
  max-width: 440px;
  margin: auto;
  padding: 40px 0;
}
.auth__content--wide {
  max-width: 600px;
}
/* Heading, steps, form and links slide in one after another. */
.auth__content > :deep(*) {
  animation: auth-rise 0.7s cubic-bezier(0.22, 1, 0.36, 1) both;
}
.auth__content > :deep(*:nth-child(2)) {
  animation-delay: 0.08s;
}
.auth__content > :deep(*:nth-child(3)) {
  animation-delay: 0.16s;
}
.auth__content > :deep(*:nth-child(n + 4)) {
  animation-delay: 0.24s;
}
@keyframes auth-rise {
  from {
    opacity: 0;
    transform: translateY(18px);
  }
}
@media (prefers-reduced-motion: reduce) {
  .auth__content > :deep(*) {
    animation: none;
  }
}
.auth__foot {
  text-align: center;
  font-size: 13px;
}
.auth__foot a {
  color: var(--text-soft);
}
@media (max-width: 1080px) {
  .auth {
    grid-template-columns: 1fr;
  }
  .auth__brand {
    display: none;
  }
  .auth__back span {
    display: none;
  }
  .auth__mobile-logo {
    display: inline-flex;
  }
  .auth__back {
    padding: 0;
    width: 36px;
    justify-content: center;
  }
  .auth__banner {
    position: relative;
    display: flex;
    align-items: flex-end;
    height: 170px;
    margin: 16px auto 0;
    width: 100%;
    max-width: 600px;
    overflow: hidden;
    border-radius: 22px;
    color: #fff;
    isolation: isolate;
  }
  .auth__banner img {
    position: absolute;
    inset: 0;
    z-index: -2;
    width: 100%;
    height: 100%;
    object-fit: cover;
  }
  .auth__banner-shade {
    position: absolute;
    inset: 0;
    z-index: -1;
    background: linear-gradient(180deg, rgba(14, 16, 19, 0.1), rgba(14, 16, 19, 0.88));
  }
  .auth__banner-text {
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 18px 20px;
  }
  .auth__banner-text small {
    color: #ffd27a;
    font-size: 11.5px;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
  }
  .auth__banner-text b {
    font-family: var(--font-display);
    font-size: 19px;
    line-height: 1.2;
  }
}
@media (max-width: 560px) {
  .auth__main {
    padding: 16px;
  }
  .auth__content {
    padding: 28px 0;
  }
}
</style>
