<script setup lang="ts">
import { Top } from '@element-plus/icons-vue'
import BrandLogo from '@/components/BrandLogo.vue'
import LocaleSwitcher from '@/components/LocaleSwitcher.vue'
import { useLandingSettings } from './settings'

const sections = ['audience', 'platform', 'features', 'how', 'mobile'] as const
const account = [
  { to: '/carrier/login', key: 'carrier_login' },
  { to: '/carrier/register', key: 'carrier_register' },
] as const

// Contacts and the carriers' privacy policy come from IziCarrier's admin panel.
const { contacts, address, telegramUrl, privacyUrl } = useLandingSettings()

const toTop = () => window.scrollTo({ top: 0, behavior: 'smooth' })
</script>

<template>
  <footer class="foot">
    <div class="foot__inner lp-container">
      <div class="foot__brand">
        <BrandLogo inverted :size="38" />
        <p>{{ $t('landing.footer.about') }}</p>
        <LocaleSwitcher class="foot__locale" />
      </div>

      <nav class="foot__col">
        <b>{{ $t('landing.footer.product') }}</b>
        <a v-for="s in sections" :key="s" :href="`#${s}`">{{ $t(`landing.nav.${s}`) }}</a>
      </nav>

      <nav class="foot__col">
        <b>{{ $t('landing.footer.account') }}</b>
        <router-link v-for="a in account" :key="a.key" :to="a.to">{{ $t(`landing.footer.${a.key}`) }}</router-link>
      </nav>

      <div class="foot__col">
        <b>{{ $t('landing.footer.support') }}</b>
        <span>{{ $t('landing.footer.support_text') }}</span>
        <a v-if="contacts.phone" :href="`tel:${contacts.phone.replace(/[^\d+]/g, '')}`">{{ contacts.phone }}</a>
        <a v-if="contacts.email" :href="`mailto:${contacts.email}`">{{ contacts.email }}</a>
        <a v-if="telegramUrl" :href="telegramUrl" target="_blank" rel="noopener">Telegram</a>
        <span v-if="address">{{ address }}</span>
        <a :href="privacyUrl" target="_blank" rel="noopener">{{ $t('auth.register.privacy_link_short') }}</a>
      </div>
    </div>

    <div class="foot__word" aria-hidden="true">IziCarrier</div>

    <div class="foot__bar lp-container">
      <span>© {{ new Date().getFullYear() }} IziCarrier · {{ $t('brand.region') }}</span>
      <button type="button" class="foot__top" :aria-label="$t('landing.footer.top')" @click="toTop">
        <el-icon><Top /></el-icon>
      </button>
    </div>
  </footer>
</template>

<style scoped>
.foot {
  position: relative;
  margin-top: 140px;
  overflow: hidden;
  color: rgba(233, 236, 239, 0.7);
  background: var(--lp-ink);
}
.foot::before {
  content: '';
  position: absolute;
  top: 0;
  left: 10%;
  right: 10%;
  height: 1px;
  background: linear-gradient(90deg, transparent, rgba(91, 192, 207, 0.7), rgba(245, 165, 36, 0.7), transparent);
}
.foot__inner {
  display: grid;
  grid-template-columns: 1.6fr 1fr 1fr 1.2fr;
  gap: 40px;
  padding-top: 80px;
}
.foot__brand p {
  max-width: 340px;
  margin: 18px 0 22px;
  font-size: 14.5px;
  line-height: 1.6;
}
.foot__locale :deep(button) {
  border-color: rgba(255, 255, 255, 0.16);
  background: rgba(255, 255, 255, 0.06);
  color: #fff;
}
.foot__col {
  display: flex;
  flex-direction: column;
  gap: 12px;
  font-size: 14.5px;
}
.foot__col b {
  margin-bottom: 6px;
  color: #fff;
  font-size: 13px;
  letter-spacing: 0.1em;
  text-transform: uppercase;
}
.foot__col a {
  align-self: flex-start;
  color: rgba(233, 236, 239, 0.7);
  background: linear-gradient(var(--lp-amber), var(--lp-amber)) 0 100% / 0 1.5px no-repeat;
  transition:
    color 0.2s ease,
    background-size 0.3s var(--lp-ease);
}
.foot__col a:hover {
  color: #fff;
  background-size: 100% 1.5px;
}
.foot__col span {
  line-height: 1.6;
}
/* Oversized wordmark that rises out of the bottom edge. */
.foot__word {
  margin: 60px 0 -0.24em;
  font-family: var(--font-display);
  font-size: clamp(80px, 17vw, 260px);
  font-weight: 800;
  line-height: 1;
  letter-spacing: -0.06em;
  text-align: center;
  white-space: nowrap;
  background: linear-gradient(180deg, rgba(91, 192, 207, 0.28), rgba(91, 192, 207, 0));
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
  user-select: none;
}
.foot__bar {
  position: relative;
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding-top: 20px;
  padding-bottom: 28px;
  border-top: 1px solid rgba(255, 255, 255, 0.08);
  font-size: 13.5px;
}
.foot__top {
  display: grid;
  place-items: center;
  width: 42px;
  height: 42px;
  border: 1px solid rgba(255, 255, 255, 0.16);
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.05);
  color: #fff;
  cursor: pointer;
  transition:
    transform 0.3s var(--lp-ease),
    background-color 0.3s ease,
    color 0.3s ease;
}
.foot__top:hover {
  background: var(--lp-amber);
  color: #1b1202;
  transform: translateY(-4px);
}
@media (max-width: 960px) {
  .foot__inner {
    grid-template-columns: 1fr 1fr;
  }
  .foot__brand {
    grid-column: 1 / -1;
  }
}
@media (max-width: 560px) {
  .foot {
    margin-top: 100px;
  }
  .foot__inner {
    grid-template-columns: 1fr;
    gap: 32px;
    padding-top: 56px;
  }
}
</style>
