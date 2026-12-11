<script setup lang="ts">
defineProps<{ title: string; text: string }>()
</script>

<template>
  <div class="success">
    <div class="badge" aria-hidden="true">
      <svg width="36" height="36" viewBox="0 0 24 24">
        <path class="check" d="M5 12.5l4.2 4.2L19 7" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" />
      </svg>
    </div>
    <h1>{{ title }}</h1>
    <p>{{ text }}</p>
    <div class="actions"><slot /></div>
  </div>
</template>

<style scoped>
.success {
  text-align: center;
  animation: rise 0.4s ease both;
}
.badge {
  display: grid;
  place-items: center;
  width: 84px;
  height: 84px;
  margin: 0 auto 28px;
  border-radius: 50%;
  background: linear-gradient(160deg, #34d399, #059669);
  box-shadow: 0 0 0 10px rgba(16, 185, 129, 0.12), 0 16px 32px -12px rgba(5, 150, 105, 0.6);
}
.check {
  stroke-dasharray: 24;
  stroke-dashoffset: 24;
  animation: draw 0.5s 0.2s ease forwards;
}
h1 {
  margin: 0 0 12px;
  font-size: 28px;
  font-weight: 800;
}
p {
  margin: 0 auto;
  max-width: 400px;
  color: var(--text-muted);
}
.actions {
  margin-top: 32px;
}
@keyframes draw {
  to {
    stroke-dashoffset: 0;
  }
}
@keyframes rise {
  from {
    opacity: 0;
    transform: translateY(8px);
  }
}
</style>
