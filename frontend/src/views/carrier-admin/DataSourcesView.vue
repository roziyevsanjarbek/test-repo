<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage } from 'element-plus'
import { Refresh, Clock } from '@element-plus/icons-vue'
import { carrierAdminDataSourcesApi as api, type DataSourceKey, type DataSourceRun, type DataSourceState, type Page } from '@/api/carrierAdmin'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { formatDate, formatRelative } from '@/utils/date'

/**
 * Section 9 (standalone only): the outside data IziCarrier keeps itself —
 * border queues, truck parkings, fuel stations, EGS loads. Each refreshes on
 * its schedule; here an admin sees how that went and can start one by hand.
 */
const { t } = useI18n()

const sources = ref<DataSourceState[]>([])
const loading = ref(false)
const error = ref('')

async function load(): Promise<void> {
  loading.value = !sources.value.length
  try {
    sources.value = await api.list()
    error.value = ''
  } catch (e) {
    error.value = tr(parseApiError(e).message)
  } finally {
    loading.value = false
  }
}

// While a refresh runs, look again every few seconds.
const anyRunning = computed(() => sources.value.some((s) => s.running))
let timer: number | undefined
onMounted(async () => {
  await load()
  timer = window.setInterval(() => anyRunning.value && load(), 5000)
})
onBeforeUnmount(() => window.clearInterval(timer))

const starting = ref<DataSourceKey | null>(null)
async function refresh(source: DataSourceState): Promise<void> {
  starting.value = source.key
  try {
    await api.refresh(source.key)
    ElMessage.success(t('carrier_admin.data_sources.started'))
    await load()
  } catch (e) {
    const parsed = parseApiError(e)
    ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    starting.value = null
  }
}

/* ---------- history ---------- */
const historyOf = ref<DataSourceKey | null>(null)
const runs = ref<Page<DataSourceRun> | null>(null)
const runsLoading = ref(false)

async function openHistory(key: DataSourceKey, pageNo = 1): Promise<void> {
  historyOf.value = key
  runsLoading.value = true
  try {
    runs.value = await api.runs(key, pageNo)
  } catch (e) {
    ElMessage.error(tr(parseApiError(e).message))
  } finally {
    runsLoading.value = false
  }
}

const duration = (run: DataSourceRun) => {
  if (!run.started_at || !run.finished_at) return ''
  const seconds = Math.max(0, Math.round((new Date(run.finished_at).getTime() - new Date(run.started_at).getTime()) / 1000))
  return seconds < 60 ? `${seconds} s` : `${Math.floor(seconds / 60)} min ${seconds % 60} s`
}
const statsText = (run: DataSourceRun) =>
  run.stats ? Object.entries(run.stats).map(([k, v]) => `${k}: ${typeof v === 'object' ? JSON.stringify(v) : v}`).join(' · ') : ''
</script>

<template>
  <div class="page">
    <p class="field-hint intro">{{ $t('carrier_admin.data_sources.intro') }}</p>
    <el-alert v-if="error" type="error" :title="error" show-icon :closable="false" class="block" />

    <div v-loading="loading" class="grid">
      <article v-for="s in sources" :key="s.key" class="card card--pad source">
        <header class="source__head">
          <div>
            <b>{{ $t(`carrier_admin.data_sources.sources.${s.key}.name`) }}</b>
            <p class="muted">{{ $t(`carrier_admin.data_sources.sources.${s.key}.desc`) }}</p>
          </div>
          <span class="state" :class="`state--${s.running ? 'running' : s.available ? (s.last_run?.status ?? 'idle') : 'off'}`">
            {{
              s.running
                ? $t('carrier_admin.data_sources.states.running')
                : !s.available
                  ? $t('carrier_admin.data_sources.states.off')
                  : $t(`carrier_admin.data_sources.states.${s.last_run?.status ?? 'idle'}`)
            }}
          </span>
        </header>

        <dl class="facts">
          <div>
            <dt>{{ $t('carrier_admin.data_sources.last_data') }}</dt>
            <dd>{{ s.last_data_at ? formatRelative(s.last_data_at) : '—' }}</dd>
          </div>
          <div>
            <dt>{{ $t('carrier_admin.data_sources.last_success') }}</dt>
            <dd>{{ s.last_success_at ? formatDate(s.last_success_at, true) : '—' }}</dd>
          </div>
        </dl>

        <p v-if="!s.available" class="field-hint">{{ $t('carrier_admin.data_sources.unavailable') }}</p>
        <el-alert
          v-else-if="s.last_run?.status === 'failed' && s.last_run.message"
          type="error"
          :title="$t('carrier_admin.data_sources.last_error')"
          :description="s.last_run.message"
          :closable="false"
          show-icon
        />
        <p v-if="s.last_run?.admin" class="muted small">
          {{ $t('carrier_admin.data_sources.started_by', { name: s.last_run.admin.name ?? '—', when: formatDate(s.last_run.started_at, true) }) }}
        </p>

        <footer class="source__foot">
          <el-button :icon="Clock" text @click="openHistory(s.key)">{{ $t('carrier_admin.data_sources.history') }}</el-button>
          <el-button type="primary" :icon="Refresh" :disabled="!s.available || s.running" :loading="starting === s.key || s.running" @click="refresh(s)">
            {{ $t('carrier_admin.data_sources.refresh') }}
          </el-button>
        </footer>
      </article>
    </div>

    <el-drawer
      :model-value="!!historyOf"
      size="520px"
      :title="historyOf ? $t(`carrier_admin.data_sources.sources.${historyOf}.name`) : ''"
      append-to-body
      @close="historyOf = null"
    >
      <div v-loading="runsLoading">
        <p v-if="runs && !runs.data.length" class="muted">{{ $t('carrier_admin.data_sources.no_runs') }}</p>
        <div v-for="r in runs?.data ?? []" :key="r.id" class="run" :class="`run--${r.status}`">
          <div class="run__head">
            <b>{{ $t(`carrier_admin.data_sources.states.${r.status}`) }}</b>
            <span class="muted">{{ formatDate(r.started_at, true) }}<template v-if="duration(r)"> · {{ duration(r) }}</template></span>
          </div>
          <p class="muted small">{{ r.admin ? r.admin.name : $t('carrier_admin.data_sources.by_schedule') }}</p>
          <p v-if="r.message" class="run__msg">{{ r.message }}</p>
          <p v-if="statsText(r)" class="muted small">{{ statsText(r) }}</p>
        </div>
        <el-pagination
          v-if="runs && runs.last_page > 1"
          :current-page="runs.current_page"
          :page-size="runs.per_page"
          :total="runs.total"
          layout="prev, pager, next"
          small
          class="runs__pager"
          @current-change="(p: number) => historyOf && openHistory(historyOf, p)"
        />
      </div>
    </el-drawer>
  </div>
</template>

<style scoped src="./panel.css"></style>
<style scoped>
.intro {
  margin: 0;
  font-size: 13.5px;
}
.grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
  gap: 16px;
  min-height: 120px;
}
.source {
  display: grid;
  gap: 14px;
  align-content: start;
}
.source__head {
  display: flex;
  justify-content: space-between;
  gap: 12px;
}
.source__head b {
  font-size: 16px;
}
.source__head p {
  margin: 4px 0 0;
}
.state {
  --c: var(--text-muted);
  align-self: start;
  padding: 3px 10px;
  border-radius: 999px;
  font-size: 12px;
  font-weight: 600;
  white-space: nowrap;
  color: var(--c);
  background: color-mix(in srgb, var(--c) 12%, transparent);
}
.state--succeeded {
  --c: #059669;
}
.state--failed {
  --c: #dc2626;
}
.state--running {
  --c: #3a6ff8;
}
.facts {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
  margin: 0;
}
.facts dt {
  font-size: 12.5px;
  color: var(--text-muted);
}
.facts dd {
  margin: 2px 0 0;
  font-weight: 600;
}
.small {
  margin: 0;
  font-size: 12.5px;
}
.source__foot {
  display: flex;
  justify-content: space-between;
  align-items: center;
}
.run {
  padding: 10px 12px;
  border-left: 3px solid var(--border);
}
.run + .run {
  margin-top: 8px;
}
.run--succeeded {
  border-left-color: #059669;
}
.run--failed {
  border-left-color: #dc2626;
}
.run--running {
  border-left-color: #3a6ff8;
}
.run__head {
  display: flex;
  justify-content: space-between;
  gap: 8px;
}
.run p {
  margin: 4px 0 0;
}
.run__msg {
  font-size: 13px;
  word-break: break-word;
}
.runs__pager {
  margin-top: 12px;
}
</style>
