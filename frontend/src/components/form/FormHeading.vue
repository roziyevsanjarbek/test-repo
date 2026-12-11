<script setup lang="ts">
defineProps<{ title: string; subtitle?: string }>()
</script>

<template>
  <div class="heading">
    <h1>{{ title }}</h1>
    <p v-if="subtitle">{{ subtitle }}</p>
  </div>
</template>

<style scoped>
.heading {
  margin-bottom: 28px;
}
h1 {
  margin: 0;
  font-size: clamp(26px, 3vw, 32px);
  line-height: 1.15;
  font-weight: 800;
}
p {
  margin: 10px 0 0;
  color: var(--text-muted);
  font-size: 15px;
}
</style>
