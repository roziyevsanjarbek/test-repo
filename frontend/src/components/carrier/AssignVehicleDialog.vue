<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage } from 'element-plus'
import PlateBadge from '@/components/carrier/PlateBadge.vue'
import { employeesApi, rentalsApi, vehiclesApi } from '@/api/carrier'
import { parseApiError } from '@/api/errors'
import { tr } from '@/i18n'
import type { ActiveEmployee, AssignTarget, Vehicle, VehicleRental } from '@/types/carrier'
import { initials, today, transportName } from '@/utils/carrier'

/**
 * Puts a driver on a vehicle. Opened either from a vehicle (choose the driver)
 * or from an employee (choose the vehicle).
 */
const props = defineProps<{ target: AssignTarget | null }>()
const emit = defineEmits<{ close: []; done: [] }>()

const { t } = useI18n()

const drivers = ref<ActiveEmployee[]>([])
const busy = ref<Map<number, VehicleRental>>(new Map())
const vehicles = ref<Vehicle[]>([])
const loading = ref(false)

const driverId = ref<number | null>(null)
const vehicleId = ref<number | null>(null)
const startedAt = ref<string>(today())
const notes = ref('')
const error = ref('')
const saving = ref(false)

const forVehicle = computed(() => (props.target && 'vehicle' in props.target ? props.target.vehicle : null))
const forDriver = computed(() => (props.target && 'driver' in props.target ? props.target.driver : null))

watch(
  () => props.target,
  async (target) => {
    if (!target) return
    driverId.value = forDriver.value?.id ?? null
    vehicleId.value = forVehicle.value?.id ?? null
    startedAt.value = today()
    notes.value = ''
    error.value = ''
    loading.value = true
    try {
      if (forVehicle.value) {
        const [list, rentals] = await Promise.all([employeesApi.active(), rentalsApi.list({ status: 'active', per_page: 100 })])
        drivers.value = list
        busy.value = new Map(rentals.items.map((r) => [r.driver_id, r]))
      } else {
        vehicles.value = (await vehiclesApi.list({ assigned: 0, status: 'active', per_page: 100 })).items
      }
    } catch (e) {
      const parsed = parseApiError(e)
      error.value = tr(parsed.message, parsed.params)
    } finally {
      loading.value = false
    }
  },
)

async function submit(): Promise<void> {
  if (!driverId.value || !vehicleId.value) {
    error.value = t('vehicle_rental.validation.driver_id_required')
    return
  }
  saving.value = true
  error.value = ''
  try {
    await rentalsApi.assign({ vehicle_id: vehicleId.value, driver_id: driverId.value, started_at: startedAt.value, notes: notes.value.trim() || null })
    ElMessage.success(t('carrier.vehicles.done.assigned'))
    emit('done')
  } catch (e) {
    const parsed = parseApiError(e)
    error.value = Object.values(parsed.fields).map((m) => tr(m))[0] ?? tr(parsed.message, parsed.params)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <el-dialog :model-value="target !== null" :title="$t('carrier.vehicles.assign_dialog.title')" width="520px" align-center append-to-body @close="emit('close')">
    <p class="lead">{{ $t('carrier.vehicles.assign_dialog.text') }}</p>

    <div v-if="forVehicle" class="fixed">
      <PlateBadge :plate="forVehicle.plate_number" />
      <span>{{ [forVehicle.brand, forVehicle.model].filter(Boolean).join(' ') || transportName(forVehicle.transport_type) }}</span>
    </div>
    <div v-else-if="forDriver" class="fixed">
      <span class="avatar">{{ initials(forDriver.fio) }}</span>
      <b>{{ forDriver.fio }}</b>
    </div>

    <el-form label-position="top" @submit.prevent="submit">
      <el-form-item v-if="forVehicle" :label="$t('carrier.vehicles.assign_dialog.driver')" required>
        <el-select v-model="driverId" filterable :loading="loading" :placeholder="$t('carrier.vehicles.assign_dialog.driver_ph')" :no-data-text="$t('carrier.vehicles.assign_dialog.no_drivers')" class="full">
          <el-option
            v-for="d in drivers"
            :key="d.driver_id"
            :value="d.driver_id"
            :label="d.name ?? `#${d.driver_id}`"
            :disabled="busy.has(d.driver_id)"
          >
            <span class="opt">
              <span class="opt__avatar">
                <img v-if="d.avatar?.url" :src="d.avatar.url" alt="" />
                <template v-else>{{ initials(d.name) }}</template>
              </span>
              <span class="opt__name">{{ d.name }}</span>
              <span v-if="busy.has(d.driver_id)" class="opt__busy">
                {{ $t('carrier.vehicles.assign_dialog.busy', { plate: busy.get(d.driver_id)?.vehicle?.plate_number ?? '' }) }}
              </span>
            </span>
          </el-option>
        </el-select>
      </el-form-item>

      <el-form-item v-else :label="$t('carrier.vehicles.assign_dialog.for_driver')" required>
        <el-select v-model="vehicleId" filterable :loading="loading" :placeholder="$t('carrier.vehicles.assign_dialog.vehicle_ph')" :no-data-text="$t('carrier.vehicles.assign_dialog.no_vehicles')" class="full">
          <el-option v-for="v in vehicles" :key="v.id" :value="v.id" :label="v.plate_number">
            <span class="opt">
              <PlateBadge :plate="v.plate_number" size="sm" />
              <span class="opt__name">{{ [v.brand, v.model].filter(Boolean).join(' ') }}</span>
              <span class="opt__busy">{{ transportName(v.transport_type) }}</span>
            </span>
          </el-option>
        </el-select>
      </el-form-item>

      <el-form-item :label="$t('carrier.vehicles.assign_dialog.started_at')">
        <el-date-picker v-model="startedAt" type="date" value-format="YYYY-MM-DD" format="DD.MM.YYYY" :clearable="false" class="full" />
      </el-form-item>
      <el-form-item :label="$t('carrier.vehicles.assign_dialog.notes')">
        <el-input v-model="notes" type="textarea" :rows="2" />
      </el-form-item>
    </el-form>

    <el-alert v-if="error" type="error" :title="error" show-icon :closable="false" />

    <template #footer>
      <el-button @click="emit('close')">{{ $t('common.cancel') }}</el-button>
      <el-button type="primary" :loading="saving" @click="submit">{{ $t('carrier.vehicles.assign_dialog.submit') }}</el-button>
    </template>
  </el-dialog>
</template>

<style scoped>
.lead {
  margin: 0 0 14px;
  color: var(--text-muted);
}
.fixed {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 16px;
  padding: 10px 12px;
  border-radius: 8px;
  background: var(--nested-bg);
  border: 1px solid var(--nested-border);
}
.fixed b {
  font-weight: 500;
}
.avatar,
.opt__avatar {
  display: grid;
  place-items: center;
  flex: none;
  width: 32px;
  height: 32px;
  overflow: hidden;
  border-radius: 50%;
  background: var(--avatar-bg);
  color: #fff;
  font: 500 12px var(--font-sans);
}
.opt__avatar {
  width: 24px;
  height: 24px;
  font-size: 10px;
}
.opt__avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.opt {
  display: flex;
  align-items: center;
  gap: 10px;
}
.opt__name {
  flex: 1;
  overflow: hidden;
  text-overflow: ellipsis;
}
.opt__busy {
  color: var(--text-soft);
  font-size: 12px;
}
.full {
  width: 100% !important;
}
</style>
