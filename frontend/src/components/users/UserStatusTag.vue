<script setup lang="ts">
import type { AccountStatus, DriverStatus } from '@/types/users'

/** `driver` statuses (is_verified) and carrier `account` statuses use different labels. */
defineProps<{ kind: 'driver' | 'account'; status: DriverStatus | AccountStatus; size?: 'sm' | 'md' }>()
</script>

<template>
  <span class="tag" :class="[`tag--${kind}-${status}`, `tag--${size ?? 'md'}`]">
    <span class="tag__dot" />
    {{ $t(`users.${kind}_statuses.${status}`) }}
  </span>
</template>

<style scoped>
.tag {
  --c: #64748b;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 3px 10px;
  border-radius: 999px;
  font-size: 12.5px;
  font-weight: 600;
  white-space: nowrap;
  color: var(--c);
  background: color-mix(in srgb, var(--c) 12%, transparent);
}
.tag--sm {
  padding: 2px 8px;
  font-size: 12px;
}
.tag__dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: currentColor;
}
.tag--driver-inprogress,
.tag--account-pending {
  --c: #d97706;
}
.tag--driver-pending {
  --c: var(--brand-solid, #3a6ff8);
}
.tag--driver-incomplete {
  --c: #7c3aed;
}
.tag--driver-completed,
.tag--account-approved {
  --c: #059669;
}
.tag--driver-rejected,
.tag--account-rejected {
  --c: #dc2626;
}
</style>
