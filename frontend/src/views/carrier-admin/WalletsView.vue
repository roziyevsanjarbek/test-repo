<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { ElMessage } from 'element-plus'
import { Minus, Plus, Refresh, Wallet } from '@element-plus/icons-vue'
import CarrierPicker from './CarrierPicker.vue'
import { carrierAdminWalletsApi, type CarrierWallet } from '@/api/carrierAdmin'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import { formatDate, formatMoney } from '@/utils/date'

/**
 * Section 7: a carrier's wallet — the balance, its newest movements, and a top
 * up or a correction by hand (until Click comes). The carrier is in the URL.
 */
const { t } = useI18n()
const route = useRoute()
const router = useRouter()

const carrierId = computed(() => Number(route.query.carrier) || null)
function choose(value: number | number[] | null): void {
  const id = Array.isArray(value) ? value[0] : value
  router.replace({ query: { ...route.query, carrier: id ? String(id) : undefined } })
}

const wallet = ref<CarrierWallet | null>(null)
const loading = ref(false)
const error = ref('')

async function load(): Promise<void> {
  wallet.value = null
  error.value = ''
  if (!carrierId.value) return
  loading.value = true
  try {
    wallet.value = await carrierAdminWalletsApi.show(carrierId.value)
  } catch (e) {
    const parsed = parseApiError(e)
    error.value = parsed.status === 404 ? t('carrier_admin.wallets.not_found') : tr(parsed.message, parsed.params)
  } finally {
    loading.value = false
  }
}
watch(carrierId, load, { immediate: true })

/* ---------- top up / debit ---------- */
const dialog = ref<'top-up' | 'debit' | null>(null)
const form = reactive({ amount: null as number | null, reason: '' })
const errors = ref<Record<string, string>>({})
const saving = ref(false)

function openDialog(kind: 'top-up' | 'debit'): void {
  dialog.value = kind
  form.amount = null
  form.reason = ''
  errors.value = {}
}

const canSave = computed(() => !!form.amount && form.amount > 0 && (dialog.value === 'top-up' || form.reason.trim()))

async function save(): Promise<void> {
  if (!carrierId.value || !form.amount) return
  saving.value = true
  errors.value = {}
  try {
    if (dialog.value === 'top-up') await carrierAdminWalletsApi.topUp(carrierId.value, form.amount, form.reason.trim() || null)
    else await carrierAdminWalletsApi.debit(carrierId.value, form.amount, form.reason.trim())
    ElMessage.success(t(dialog.value === 'top-up' ? 'carrier_admin.wallets.topped_up' : 'carrier_admin.wallets.debited'))
    dialog.value = null
    await load()
  } catch (e) {
    const parsed = parseApiError(e)
    errors.value = Object.fromEntries(Object.entries(parsed.fields).map(([k, v]) => [k, tr(v)]))
    if (!Object.keys(parsed.fields).length) ElMessage.error(tr(parsed.message, parsed.params))
  } finally {
    saving.value = false
  }
}

type Tx = CarrierWallet['transactions'][number]
const asTx = (row: unknown) => row as Tx
const byWhom = (tx: Tx) =>
  tx.created_by === null
    ? t('carrier_admin.wallets.by_system')
    : t(tx.created_by_type === 'carrier_admin' ? 'carrier_admin.wallets.by_us' : 'carrier_admin.wallets.by_izidriver', { id: tx.created_by })
</script>

<template>
  <div class="page">
    <section class="head">
      <div class="picker">
        <CarrierPicker :model-value="carrierId" @update:model-value="choose" />
      </div>
      <div v-if="carrierId" class="head__tools">
        <el-tooltip :content="$t('carrier_admin.common.refresh')">
          <el-button :icon="Refresh" circle :loading="loading" @click="load" />
        </el-tooltip>
        <el-button :icon="Minus" :disabled="!wallet" @click="openDialog('debit')">{{ $t('carrier_admin.wallets.debit') }}</el-button>
        <el-button type="primary" :icon="Plus" :disabled="!wallet" @click="openDialog('top-up')">{{ $t('carrier_admin.wallets.top_up') }}</el-button>
      </div>
    </section>

    <div v-if="!carrierId" class="card card--pad empty">
      <el-icon :size="36"><Wallet /></el-icon>
      <b>{{ $t('carrier_admin.wallets.pick_title') }}</b>
      <span class="muted">{{ $t('carrier_admin.wallets.pick_text') }}</span>
    </div>

    <el-alert v-else-if="error" type="error" :title="error" show-icon :closable="false" class="block" />

    <template v-else>
      <section v-loading="loading" class="card card--pad balance">
        <span class="muted">{{ $t('carrier_admin.wallets.balance') }}</span>
        <b>{{ wallet ? formatMoney(wallet.balance) : '—' }}</b>
      </section>

      <section class="card">
        <el-table v-loading="loading" :data="wallet?.transactions ?? []" row-key="id">
          <el-table-column :label="$t('carrier_admin.common.created')" min-width="150">
            <template #default="{ row }"><span class="muted">{{ formatDate(asTx(row).created_at, true) }}</span></template>
          </el-table-column>
          <el-table-column :label="$t('carrier_admin.wallets.amount')" min-width="150">
            <template #default="{ row }">
              <b :class="asTx(row).type === 'credit' ? 'plus' : 'minus'">
                {{ asTx(row).type === 'credit' ? '+' : '−' }}{{ formatMoney(asTx(row).amount) }}
              </b>
            </template>
          </el-table-column>
          <el-table-column :label="$t('carrier_admin.wallets.reason')" min-width="240">
            <template #default="{ row }">{{ asTx(row).reason || '—' }}</template>
          </el-table-column>
          <el-table-column :label="$t('carrier_admin.wallets.source')" min-width="120">
            <template #default="{ row }"><span class="muted">{{ asTx(row).source ?? '—' }}</span></template>
          </el-table-column>
          <el-table-column :label="$t('carrier_admin.wallets.by')" min-width="170">
            <template #default="{ row }"><span class="muted">{{ byWhom(asTx(row)) }}</span></template>
          </el-table-column>
          <template #empty><span class="muted">{{ $t('carrier_admin.wallets.no_transactions') }}</span></template>
        </el-table>
      </section>
    </template>

    <el-dialog
      :model-value="!!dialog"
      :title="dialog === 'debit' ? $t('carrier_admin.wallets.debit') : $t('carrier_admin.wallets.top_up')"
      width="440px"
      align-center
      append-to-body
      @close="dialog = null"
    >
      <p v-if="dialog === 'debit'" class="field-hint">{{ $t('carrier_admin.wallets.debit_hint') }}</p>
      <el-form label-position="top" @submit.prevent="save">
        <el-form-item :label="$t('carrier_admin.wallets.amount')" :error="errors.amount" required>
          <el-input-number v-model="form.amount" :min="0.01" :precision="2" :step="10000" controls-position="right" class="wide" />
        </el-form-item>
        <el-form-item :label="$t('carrier_admin.wallets.reason')" :error="errors.reason" :required="dialog === 'debit'">
          <el-input v-model="form.reason" type="textarea" :rows="3" maxlength="500" show-word-limit />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="dialog = null">{{ $t('common.cancel') }}</el-button>
        <el-button :type="dialog === 'debit' ? 'danger' : 'primary'" :loading="saving" :disabled="!canSave" @click="save">
          {{ $t('carrier_admin.common.confirm') }}
        </el-button>
      </template>
    </el-dialog>
  </div>
</template>

<style scoped src="./panel.css"></style>
<style scoped>
.picker {
  width: min(420px, 100%);
}
.empty {
  display: grid;
  justify-items: center;
  gap: 6px;
  padding: 48px 20px;
  color: var(--text-soft);
  text-align: center;
}
.empty b {
  color: var(--text);
}
.balance {
  display: grid;
  gap: 4px;
}
.balance b {
  font: 800 28px var(--font-display);
}
.plus {
  color: var(--el-color-success);
}
.minus {
  color: var(--el-color-danger);
}
.wide {
  width: 100%;
}
</style>
