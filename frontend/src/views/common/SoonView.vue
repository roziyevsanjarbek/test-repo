<script setup lang="ts">
import { useRoute } from 'vue-router'

const route = useRoute()
// Shared by the admin and company panels; labels and home follow the panel.
const panel = (route.meta.role as string | undefined) ?? 'admin'
</script>

<template>
  <div class="soon">
    <div class="soon__icon" aria-hidden="true">
      <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round">
        <path d="M12 3v3M12 18v3M4.2 7.5l2.6 1.5M17.2 15l2.6 1.5M4.2 16.5l2.6-1.5M17.2 9l2.6-1.5" />
        <circle cx="12" cy="12" r="3.2" />
      </svg>
    </div>
    <h2>{{ $t(`${panel}.menu.${route.meta.menu ?? route.params.section}`) }}</h2>
    <p>{{ $t('admin.soon_text') }}</p>
    <router-link :to="{ name: `${panel}-home` }">← {{ $t(`${panel}.menu.dashboard`) }}</router-link>
  </div>
</template>

<style scoped>
.soon {
  max-width: 460px;
  margin: 10vh auto 0;
  text-align: center;
}
.soon__icon {
  display: grid;
  place-items: center;
  width: 84px;
  height: 84px;
  margin: 0 auto 24px;
  border-radius: 24px;
  background: var(--brand-50);
  color: var(--el-color-primary);
}
h2 {
  margin: 0 0 10px;
  font-size: 24px;
}
p {
  margin: 0 0 24px;
  color: var(--text-muted);
}
a {
  font-weight: 600;
}
</style>
