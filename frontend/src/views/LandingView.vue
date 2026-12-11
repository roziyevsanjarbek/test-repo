<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import LandingApp from '@/components/landing/LandingApp.vue'
import LandingAudience from '@/components/landing/LandingAudience.vue'
import LandingCta from '@/components/landing/LandingCta.vue'
import LandingFeatures from '@/components/landing/LandingFeatures.vue'
import LandingFooter from '@/components/landing/LandingFooter.vue'
import LandingHero from '@/components/landing/LandingHero.vue'
import LandingMarquee from '@/components/landing/LandingMarquee.vue'
import LandingNav from '@/components/landing/LandingNav.vue'
import LandingNetwork from '@/components/landing/LandingNetwork.vue'
import LandingPlatform from '@/components/landing/LandingPlatform.vue'
import LandingStats from '@/components/landing/LandingStats.vue'
import LandingSteps from '@/components/landing/LandingSteps.vue'
import '@/components/landing/landing.css'
import { useBrandTheme } from '@/composables/useBrandTheme'

// The landing wears the app's colours (styles/brand-theme.css).
useBrandTheme()

const { t } = useI18n()

const links = computed(() =>
  // The app section is #mobile: the page root already owns #app.
  (['audience', 'platform', 'features', 'how', 'mobile'] as const).map((k) => ({ href: `#${k}`, label: t(`landing.nav.${k}`) })),
)
</script>

<template>
  <div class="lp">
    <LandingNav :links="links" />
    <LandingHero />
    <LandingStats />
    <LandingMarquee />
    <LandingAudience />
    <LandingPlatform />
    <LandingFeatures />
    <LandingSteps />
    <LandingNetwork />
    <LandingApp />
    <LandingCta />
    <LandingFooter />
  </div>
</template>
