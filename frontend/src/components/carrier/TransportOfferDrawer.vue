<script setup lang="ts">
import { ref, watch } from 'vue'
import { Close, Delete, EditPen, Right } from '@element-plus/icons-vue'
import TransportRequestCard from '@/components/carrier/TransportRequestCard.vue'
import { transportOffersApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import type { TransportOffer, TransportRequest } from '@/types/carrier'
import { formatDate, formatMoney } from '@/utils/date'
import { weightLabel } from '@/utils/carrier'

/** One of our transport listings in full, with the requests to it. */
const props = defineProps<{ id: number | null }>()
const emit = defineEmits<{ close: []; changed: []; edit: [offer: TransportOffer]; remove: [offer: TransportOffer] }>()

const offer = ref<TransportOffer | null>(null)
const requests = ref<TransportRequest[]>([])
const loading = ref(false)
const error = ref('')

async function load(id: number): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    const [o, r] = await Promise.all([transportOffersApi.show(id), transportOffersApi.received({ transport_offer_id: id, per_page: 100 })])
    offer.value = o
    // Waiting ones first.
    requests.value = [...r.items].sort((a, b) => Number(b.status === 'pending') - Number(a.status === 'pending'))
  } catch (e) {
    offer.value = null
    const parsed = parseApiError(e)
    error.value = tr(Object.values(parsed.fields)[0] ?? parsed.message, parsed.params)
  } finally {
    loading.value = false
  }
}
watch(
  () => props.id,
  (id) => id !== null && load(id),
  { immediate: true },
)
defineExpose({ reload: () => offer.value && load(offer.value.id) })

function onChanged(): void {
  if (offer.value) load(offer.value.id)
  emit('changed')
}

const place = (p: TransportOffer['from']) => p.city?.name ?? '—'
const money = (v: string | number | null) => (v != null && Number(v) > 0 ? formatMoney(v, offer.value?.currency?.code) : null)
</script>

<template>
  <el-drawer :model-value="id !== null" size="880px" :with-header="false" class="tofr-drawer" @close="emit('close')">
    <div class="drawer">
      <el-skeleton v-if="loading && !offer" :rows="10" animated class="pad" />
      <el-result v-else-if="error" icon="warning" :title="error" />

      <template v-else-if="offer">
        <header class="head">
          <div class="head__main">
            <span class="pill" :class="`pill--${offer.status}`"><i />{{ $t(`carrier.tofr.status.${offer.status}`) }}</span>
            <h2 class="route">{{ place(offer.from) }} <el-icon class="arrow"><Right /></el-icon> {{ place(offer.to) }}</h2>
            <p class="sub">{{ $t('carrier.tofr.available', { date: formatDate(offer.available_date) }) }} · {{ offer.transport_type?.name }}</p>
          </div>
          <div class="price">
            <b v-if="money(offer.price)">{{ money(offer.price) }}</b>
            <span v-else>{{ $t('carrier.tofr.price_any') }}</span>
          </div>
          <button type="button" class="close" :aria-label="$t('common.close')" @click="emit('close')"><el-icon :size="18"><Close /></el-icon></button>
        </header>

        <div class="body">
          <section class="section">
            <h3>{{ $t('carrier.tofr.offer_drawer.details') }}</h3>
            <dl class="grid">
              <div><dt>{{ $t('carrier.tofr.offer_drawer.route') }}</dt><dd>{{ place(offer.from) }} → {{ place(offer.to) }}</dd></div>
              <div><dt>{{ $t('carrier.tofr.offer_drawer.date') }}</dt><dd>{{ formatDate(offer.available_date) }}</dd></div>
              <div><dt>{{ $t('carrier.tofr.offer_drawer.truck') }}</dt><dd>{{ offer.transport_type?.name ?? '—' }}</dd></div>
              <div>
                <dt>{{ $t('carrier.tofr.offer_drawer.capacity') }}</dt>
                <dd>{{ [weightLabel(offer.capacity_weight != null ? Number(offer.capacity_weight) : null), offer.capacity_volume ? `${Number(offer.capacity_volume)} m³` : null].filter(Boolean).join(' · ') || '—' }}</dd>
              </div>
              <div><dt>{{ $t('carrier.tofr.offer_drawer.price') }}</dt><dd>{{ money(offer.price) ?? $t('carrier.tofr.price_any') }}</dd></div>
              <div><dt>{{ $t('carrier.tofr.offer_drawer.advance') }}</dt><dd>{{ money(offer.advance_amount) ?? '—' }}</dd></div>
              <div><dt>{{ $t('carrier.tofr.offer_drawer.payment') }}</dt><dd>{{ offer.payment_type ? $t(`carrier.tofr.pay_types.${offer.payment_type}`) : '—' }}</dd></div>
              <div><dt>{{ $t('carrier.tofr.partial') }}</dt><dd>{{ offer.has_partial_cargo ? '✓' : '—' }}</dd></div>
              <div><dt>{{ $t('carrier.tofr.offer_drawer.created') }}</dt><dd>{{ formatDate(offer.created_at) }}</dd></div>
              <div v-if="offer.additional_info" class="wide"><dt>{{ $t('carrier.tofr.offer_drawer.info') }}</dt><dd class="pre">{{ offer.additional_info }}</dd></div>
            </dl>
          </section>

          <section class="section">
            <h3>{{ $t('carrier.tofr.offer_drawer.requests') }} <span class="count">{{ requests.length }}</span></h3>
            <p v-if="!requests.length" class="muted">{{ $t('carrier.tofr.offer_drawer.no_requests') }}</p>
            <div class="reqs">
              <TransportRequestCard v-for="r in requests" :key="r.id" :request="r" compact @changed="onChanged" />
            </div>
          </section>
        </div>

        <footer v-if="offer.status === 'active'" class="actions">
          <el-button size="large" :icon="EditPen" @click="emit('edit', offer)">{{ $t('carrier.tofr.actions.edit') }}</el-button>
          <span class="spacer" />
          <el-button size="large" class="danger-soft" :icon="Delete" @click="emit('remove', offer)">{{ $t('carrier.tofr.actions.delete') }}</el-button>
        </footer>
      </template>
    </div>
  </el-drawer>
</template>

<style scoped>
/* CRM theme (styles/crm-theme.css): flat sections, soft badges. */
.drawer {
  display: flex;
  flex-direction: column;
  height: 100%;
}
.pad {
  padding: 24px;
}
.head {
  display: flex;
  align-items: flex-start;
  gap: 16px;
  padding: 20px 24px 16px;
  border-bottom: 1px solid var(--border);
}
.head__main {
  flex: 1;
  min-width: 0;
}
.route {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px;
  margin: 10px 0 0;
  font-size: 20px;
  font-weight: 500;
}
.arrow {
  color: var(--accent-text);
}
.sub {
  margin: 6px 0 0;
  color: var(--text-muted);
  font-size: 13px;
}
.price {
  padding-top: 30px;
  white-space: nowrap;
}
.price b {
  font: 700 20px var(--font-sans);
  font-variant-numeric: tabular-nums;
  color: var(--text);
}
html.dark .price b {
  color: #fff;
}
.price span {
  color: var(--text-muted);
  font-size: 13px;
}
.close {
  display: grid;
  place-items: center;
  width: 34px;
  height: 34px;
  border: 1px solid var(--border);
  border-radius: 6px;
  background: var(--surface);
  color: var(--text-muted);
  cursor: pointer;
}
.close:hover {
  color: var(--text);
  background: var(--nested-hover);
}
html.dark .close {
  background: rgba(255, 255, 255, 0.1);
}
html.dark .close:hover {
  color: #fff;
  background: rgba(255, 255, 255, 0.2);
}
.pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 2px 8px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 500;
  line-height: 20px;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
}
.pill i {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: currentColor;
}
.pill--active {
  background: var(--tone-green-bg);
  color: var(--tone-green-fg);
}
.pill--matched {
  background: var(--tone-blue-bg);
  color: var(--tone-blue-fg);
}
.body {
  flex: 1;
  overflow-y: auto;
  padding: 18px 24px 26px;
}
.section + .section {
  margin-top: 24px;
}
.section h3,
html.dark .section h3 {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0 0 10px;
  font: 500 12px var(--font-sans);
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: var(--text-muted);
}
.count {
  padding: 0 7px;
  border-radius: 6px;
  background: var(--tone-neutral-bg);
  color: var(--tone-neutral-fg);
  font-size: 12px;
  font-weight: 600;
  line-height: 18px;
  letter-spacing: normal;
  font-variant-numeric: tabular-nums;
}
.grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 12px 20px;
  margin: 0;
}
.grid dt {
  font-size: 12px;
  color: var(--text-muted);
}
.grid dd {
  margin: 3px 0 0;
  font-size: 14px;
  font-weight: 500;
  color: var(--text);
}
.grid .wide {
  grid-column: 1 / -1;
}
.pre {
  white-space: pre-line;
  font-weight: 400 !important;
}
.muted {
  margin: 0;
  font-size: 13px;
  color: var(--text-soft);
}
.reqs {
  display: flex;
  flex-direction: column;
  gap: 8px;
}
.actions {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 16px 24px;
  border-top: 1px solid var(--border);
}
.actions .el-button {
  margin: 0;
}
.spacer {
  flex: 1;
}
.danger-soft,
html.dark .danger-soft {
  color: var(--neg);
  border-color: color-mix(in srgb, var(--neg) 35%, transparent);
}
.danger-soft:hover,
html.dark .danger-soft:hover {
  color: var(--neg);
  border-color: var(--neg);
}
@media (max-width: 700px) {
  .head {
    flex-wrap: wrap;
  }
  .price {
    order: 3;
    width: 100%;
    padding-top: 0;
  }
  .grid {
    grid-template-columns: 1fr 1fr;
  }
}
</style>

<style>
.tofr-drawer .el-drawer__body {
  padding: 0;
}
@media (max-width: 920px) {
  .tofr-drawer {
    width: 100% !important;
  }
}
</style>
