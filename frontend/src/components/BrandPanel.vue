<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { Van } from '@element-plus/icons-vue'
import BrandLogo from '@/components/BrandLogo.vue'
import { BRAND_PHOTOS } from '@/components/brandPhotos'
import type { Role } from '@/types/auth'

const props = defineProps<{ role: Role }>()
const { tm, rt } = useI18n()

// tm() gives the key back when a role has no list: show none rather than fail.
const features = computed(() => {
  const list = tm(`brand.features.${props.role}`)
  return Array.isArray(list) ? list.map((f) => rt(f as never)) : []
})
const photo = computed(() => BRAND_PHOTOS[props.role])

// Same live notifications as the landing hero, one at a time.
const TOASTS = [
  { key: 'load', tone: 'amber' },
  { key: 'border', tone: 'blue' },
  { key: 'applicant', tone: 'green' },
  { key: 'delivered', tone: 'green' },
] as const
const toast = ref(0)
let timer = 0
onMounted(() => {
  timer = window.setInterval(() => (toast.value = (toast.value + 1) % TOASTS.length), 3400)
})
onBeforeUnmount(() => window.clearInterval(timer))
</script>

<template>
  <aside class="brand">
    <div class="brand__media">
      <img
        :src="photo.src"
        alt=""
        :style="{ objectPosition: photo.position, '--flip': photo.mirror ? -1 : 1 }"
      />
    </div>
    <div class="brand__shade" />

    <router-link to="/" class="brand__logo"><BrandLogo inverted /></router-link>

    <div class="brand__body">
      <span class="brand__eyebrow rise" style="--d: 0.1s"><i class="pulse" />{{ $t(`roles.${role}`) }}</span>
      <h2 class="brand__title rise" style="--d: 0.2s">{{ $t(`brand.title.${role}`) }}</h2>

      <div class="trip rise" style="--d: 0.35s">
        <div class="trip__head">
          <span class="trip__tag"><i class="pulse pulse--green" />{{ $t('landing.live.label') }}</span>
          <span class="trip__id">#IZ-2048</span>
        </div>
        <div class="trip__route">
          <b>{{ $t('landing.live.from_city') }}</b>
          <span class="trip__track">
            <span class="trip__bar" />
            <span class="trip__truck"><el-icon :size="13"><Van /></el-icon></span>
          </span>
          <b>{{ $t('landing.live.to_city') }}</b>
        </div>
        <div class="trip__meta">
          <span>{{ $t('landing.live.cargo_value') }}</span>
          <span>{{ $t('landing.live.eta') }}: {{ $t('landing.live.eta_value') }}</span>
        </div>
      </div>

      <div class="toasts rise" style="--d: 0.5s" aria-hidden="true">
        <Transition name="toast">
          <div :key="toast" class="toast" :class="`toast--${TOASTS[toast]!.tone}`">
            <i />
            <span>
              <b>{{ $t(`landing.live.toasts.${TOASTS[toast]!.key}.title`) }}</b>
              <small>{{ $t(`landing.live.toasts.${TOASTS[toast]!.key}.text`) }}</small>
            </span>
          </div>
        </Transition>
      </div>

      <ul class="brand__features">
        <li v-for="(f, i) in features" :key="f" class="rise" :style="{ '--d': `${0.65 + i * 0.1}s` }">
          <span class="tick" aria-hidden="true">
            <svg width="12" height="12" viewBox="0 0 12 12"><path d="M2.5 6.2l2.3 2.3 4.7-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
          </span>
          {{ f }}
        </li>
      </ul>
    </div>

    <footer class="brand__foot">
      <span>© {{ new Date().getFullYear() }} IziCarrier</span>
      <span class="dot" />
      <span>{{ $t('brand.region') }}</span>
    </footer>
  </aside>
</template>

<style scoped>
.brand {
  --ease: cubic-bezier(0.22, 1, 0.36, 1);
  --amber: #f5a524;
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 28px;
  padding: 36px 48px;
  overflow: hidden;
  color: #fff;
  background: #0e1013;
  isolation: isolate;
}
.brand__media {
  position: absolute;
  inset: 0;
  z-index: -2;
}
.brand__media img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transform: scaleX(var(--flip));
  animation: kenburns 26s ease-in-out infinite alternate;
}
@keyframes kenburns {
  from {
    transform: scaleX(var(--flip)) scale(1.04);
  }
  to {
    transform: scaleX(var(--flip)) scale(1.16) translate(-2%, -1%);
  }
}
.brand__shade {
  position: absolute;
  inset: 0;
  z-index: -1;
  background:
    linear-gradient(180deg, rgba(14, 16, 19, 0.7) 0%, rgba(14, 16, 19, 0.25) 30%, rgba(14, 16, 19, 0.78) 62%, rgba(14, 16, 19, 0.96) 100%),
    linear-gradient(90deg, rgba(14, 16, 19, 0.55), transparent 70%),
    radial-gradient(60% 40% at 90% 10%, rgba(43, 142, 157, 0.35), transparent 70%);
}
.brand__logo {
  align-self: flex-start;
}

/* Staggered entrance, like the landing hero. */
.rise {
  animation: rise 0.9s var(--ease) both;
  animation-delay: var(--d, 0s);
}
@keyframes rise {
  from {
    opacity: 0;
    transform: translateY(26px);
  }
}

.brand__body {
  display: flex;
  flex: 1;
  flex-direction: column;
  justify-content: flex-end;
  max-width: 520px;
}
.brand__eyebrow {
  display: inline-flex;
  align-items: center;
  align-self: flex-start;
  gap: 10px;
  padding: 7px 14px 7px 11px;
  border: 1px solid rgba(255, 255, 255, 0.18);
  border-radius: 999px;
  background: rgba(14, 16, 19, 0.35);
  backdrop-filter: blur(10px);
  color: #dcedef;
  font-size: 12.5px;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
}
.pulse {
  position: relative;
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: var(--amber);
}
.pulse::after {
  content: '';
  position: absolute;
  inset: 0;
  border-radius: 50%;
  background: inherit;
  animation: ping 1.8s ease-out infinite;
}
.pulse--green {
  background: #34d399;
}
@keyframes ping {
  to {
    transform: scale(3.2);
    opacity: 0;
  }
}
.brand__title {
  margin: 18px 0 26px;
  color: #fff;
  font-family: var(--font-display);
  font-size: clamp(28px, 2.6vw, 38px);
  font-weight: 800;
  line-height: 1.12;
  letter-spacing: -0.03em;
}

.trip {
  padding: 18px;
  border: 1px solid rgba(255, 255, 255, 0.14);
  border-radius: 20px;
  background: linear-gradient(160deg, rgba(30, 34, 40, 0.72), rgba(16, 18, 22, 0.62));
  backdrop-filter: blur(16px) saturate(1.4);
  box-shadow: 0 30px 60px -30px rgba(0, 0, 0, 0.7);
}
.trip__head,
.trip__meta {
  display: flex;
  justify-content: space-between;
  gap: 12px;
}
.trip__tag {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  color: #a7f3d0;
  font-size: 12.5px;
  font-weight: 700;
}
.trip__id {
  color: rgba(233, 236, 239, 0.5);
  font-size: 12px;
  font-weight: 600;
}
.trip__route {
  display: grid;
  grid-template-columns: auto 1fr auto;
  align-items: center;
  gap: 14px;
  margin: 16px 0 14px;
}
.trip__route b {
  font-family: var(--font-display);
  font-size: 18px;
  font-weight: 800;
}
.trip__track {
  position: relative;
  height: 4px;
  border-radius: 4px;
  background: repeating-linear-gradient(90deg, rgba(255, 255, 255, 0.28) 0 6px, transparent 6px 12px);
}
.trip__bar {
  position: absolute;
  inset: 0 auto 0 0;
  width: 64%;
  border-radius: 4px;
  background: linear-gradient(90deg, #5bc0cf, var(--amber));
  animation: grow 2.4s var(--ease) 0.8s both;
}
.trip__truck {
  position: absolute;
  top: 50%;
  left: 64%;
  display: grid;
  place-items: center;
  width: 26px;
  height: 26px;
  border-radius: 50%;
  background: var(--amber);
  color: #1b1202;
  box-shadow: 0 0 0 5px rgba(245, 165, 36, 0.22);
  transform: translate(-50%, -50%);
  animation: drive 2.4s var(--ease) 0.8s both;
}
@keyframes grow {
  from {
    width: 0;
  }
}
@keyframes drive {
  from {
    left: 0;
  }
}
.trip__meta {
  color: rgba(233, 236, 239, 0.65);
  font-size: 12.5px;
}

.toasts {
  display: grid;
  height: 62px;
  margin-top: 12px;
}
.toast {
  grid-area: 1 / 1;
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 14px;
  border: 1px solid rgba(255, 255, 255, 0.14);
  border-radius: 16px;
  background: rgba(20, 22, 27, 0.7);
  backdrop-filter: blur(14px);
}
.toast i {
  flex: none;
  width: 32px;
  height: 32px;
  border-radius: 10px;
  background: var(--tone) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23fff' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M5 12l5 5L20 7'/%3E%3C/svg%3E") center / 15px no-repeat;
}
.toast--amber {
  --tone: var(--amber);
}
.toast--blue {
  --tone: #0f6575;
}
.toast--green {
  --tone: #16a34a;
}
.toast span {
  display: flex;
  flex-direction: column;
  min-width: 0;
}
.toast b {
  font-size: 13.5px;
}
.toast small {
  overflow: hidden;
  color: rgba(233, 236, 239, 0.65);
  font-size: 12px;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.toast-enter-active,
.toast-leave-active {
  transition:
    opacity 0.45s ease,
    transform 0.6s var(--ease);
}
.toast-enter-from {
  opacity: 0;
  transform: translateY(20px) scale(0.95);
}
.toast-leave-to {
  opacity: 0;
  transform: translateY(-14px) scale(0.97);
}

.brand__features {
  display: grid;
  gap: 11px;
  margin: 26px 0 0;
  padding: 0;
  list-style: none;
}
.brand__features li {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  color: rgba(233, 236, 239, 0.88);
  font-size: 14.5px;
}
.tick {
  display: grid;
  flex: none;
  place-items: center;
  width: 22px;
  height: 22px;
  margin-top: 1px;
  border-radius: 50%;
  background: rgba(245, 165, 36, 0.22);
  color: #ffd27a;
}
.brand__foot {
  display: flex;
  align-items: center;
  gap: 10px;
  color: rgba(233, 236, 239, 0.5);
  font-size: 13px;
}
.dot {
  width: 3px;
  height: 3px;
  border-radius: 50%;
  background: currentColor;
}
/* Short laptop screens: keep the card and drop the list. */
@media (max-height: 800px) {
  .brand__features {
    display: none;
  }
  .brand__title {
    margin-bottom: 20px;
  }
}
@media (prefers-reduced-motion: reduce) {
  .brand *,
  .brand *::before,
  .brand *::after {
    animation-duration: 0.01ms !important;
    animation-iteration-count: 1 !important;
  }
}
</style>
