<script setup lang="ts">
import { computed, toRef } from 'vue'
import { useI18n } from 'vue-i18n'
import type { CarrierDesk } from '@/api/carrierDesk'
import { useSectionLoad } from '@/composables/useSectionLoad'
import type { CarrierEmployee } from '@/types/users'
import { formatDate } from '@/utils/date'

/** The carrier's drivers: those working now, then those who left. */
const props = defineProps<{ carrierId: number; desk: CarrierDesk }>()
const { t, te } = useI18n()
const { data, loading, error } = useSectionLoad(
  toRef(props, 'carrierId'),
  (id) => props.desk.carriers.employees(id),
  [] as CarrierEmployee[],
)

const working = computed(() => data.value.filter((e) => e.status === 'active' || e.status === 'paused'))
const gone = computed(() => data.value.filter((e) => e.status === 'ended' || e.status === 'terminated'))
const groups = computed(() =>
  [
    { key: 'working', label: t('users.sheet.employees.working'), items: working.value },
    { key: 'gone', label: t('users.sheet.employees.gone'), items: gone.value },
  ].filter((g) => g.items.length),
)

const TONE: Record<CarrierEmployee['status'], 'success' | 'warning' | 'info' | 'danger'> = {
  active: 'success',
  paused: 'warning',
  ended: 'info',
  terminated: 'danger',
}
const label = (group: string, value: string | null) =>
  value ? (te(`users.sheet.${group}.${value}`) ? t(`users.sheet.${group}.${value}`) : value) : ''
</script>

<template>
  <section class="rs-card">
    <h3>
      {{ $t('users.sheet.sections.drivers') }}
      <span v-if="data.length" class="rs-nav__count">{{ working.length }}</span>
    </h3>
    <el-skeleton v-if="loading && !data.length" :rows="5" animated />
    <el-alert v-else-if="error" type="error" :title="error" show-icon :closable="false" />
    <p v-else-if="!data.length" class="rs-muted">{{ $t('users.sheet.empty.employees') }}</p>

    <template v-else>
      <div v-for="g in groups" :key="g.key" class="emp-group">
        <p class="emp-group__title">{{ g.label }} · {{ g.items.length }}</p>
        <ul class="emps">
          <li v-for="e in g.items" :key="e.id" class="emp" :class="{ 'emp--gone': g.key === 'gone' }">
            <span class="emp__avatar">{{ (e.driver?.name ?? '#').slice(0, 1) }}</span>
            <div class="emp__main">
              <b class="emp__name">{{ e.driver?.name ?? '—' }}</b>
              <span class="emp__meta">
                <a v-if="e.driver?.phone" :href="`tel:${e.driver.phone}`">{{ e.driver.phone }}</a>
                <span v-if="e.position">{{ e.position }}</span>
                <span v-if="e.employment_type">{{ label('employment_types', e.employment_type) }}</span>
              </span>
              <span v-if="e.termination_type || e.termination_reason" class="emp__end">
                {{ label('termination_types', e.termination_type) }}<template v-if="e.termination_type && e.termination_reason">: </template>{{ e.termination_reason }}
              </span>
            </div>
            <div class="emp__side">
              <el-tag :type="TONE[e.status]" size="small" effect="light">{{ label('employment_statuses', e.status) }}</el-tag>
              <span class="emp__period">
                {{ formatDate(e.started_at) }} — {{ e.ended_at ? formatDate(e.ended_at) : $t('users.sheet.until_now') }}
              </span>
            </div>
          </li>
        </ul>
      </div>
    </template>
  </section>
</template>

<style scoped>
.emp-group + .emp-group {
  margin-top: 18px;
}
.emp-group__title {
  margin: 0 0 6px;
  font-size: 12px;
  font-weight: 600;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: var(--text-muted);
}
.emps {
  margin: 0;
  padding: 0;
  list-style: none;
}
.emp {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 11px 2px;
  border-top: 1px solid var(--border);
}
.emp:first-child {
  border-top: 0;
}
.emp--gone .emp__avatar {
  background: var(--surface-muted);
  color: var(--text-muted);
}
.emp__avatar {
  display: grid;
  flex-shrink: 0;
  place-items: center;
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background: color-mix(in srgb, var(--avatar-bg, #0f6575) 14%, transparent);
  color: var(--avatar-bg, #0f6575);
  font-weight: 650;
}
.emp__main {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}
.emp__name {
  overflow: hidden;
  font-size: 14px;
  font-weight: 600;
  color: var(--text);
  text-overflow: ellipsis;
  white-space: nowrap;
}
a.emp__name:hover {
  color: var(--el-color-primary);
}
.emp__meta {
  display: flex;
  flex-wrap: wrap;
  gap: 2px 12px;
  font-size: 12.5px;
  color: var(--text-muted);
}
.emp__meta a {
  color: inherit;
}
.emp__end {
  font-size: 12.5px;
  color: var(--text-soft);
}
.emp__side {
  display: flex;
  flex-direction: column;
  flex-shrink: 0;
  align-items: flex-end;
  gap: 4px;
}
.emp__period {
  font-size: 12.5px;
  color: var(--text-muted);
  white-space: nowrap;
}
@media (max-width: 760px) {
  .emp {
    flex-wrap: wrap;
  }
  .emp__side {
    align-items: flex-start;
    width: 100%;
    padding-left: 48px;
  }
}
</style>
