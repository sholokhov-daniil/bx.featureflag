<script setup lang="ts">
import type { FeatureFlagItem } from '@/types/featureFlag'
import { getFlagRemovalState } from '@/utils/featureFlagDates'
import { formatDateOnly, formatStrategyCount } from '@/utils/featureFlagPresentation'
import { Loc } from '@/utils/localization'
import FeatureFlagStatusBadge from './FeatureFlagStatusBadge.vue'
import ToggleSwitch from './ToggleSwitch.vue'
import FeatureTagBadge from './FeatureTagBadge.vue'
import '../assets/styles/featureFlagsTable.css'
import '../assets/styles/table.css'
import '../assets/styles/textUtilities.css'

const props = defineProps<{
  canWrite: boolean
  flags: FeatureFlagItem[]
  processingCodes: string[]
}>()

const emit = defineEmits<{
  edit: [code: string]
  toggle: [flag: FeatureFlagItem, value: boolean]
}>()

function getStrategySummary(flag: FeatureFlagItem): string {
  const count = (flag.strategies ?? []).length

  return count > 0
    ? formatStrategyCount(count)
    : Loc('SHOLOKHOV_FEATUREFLAG_STRATEGIES_ALL')
}

function getRemovalState(flag: FeatureFlagItem) {
  return getFlagRemovalState(flag.removePlannedAt)
}

function isProcessing(code: string): boolean {
  return props.processingCodes.includes(code)
}
</script>

<template>
  <div class="ff-table-wrap">
    <table class="ff-table">
      <thead>
        <tr>
          <th class="ff-table__name-heading">Название / код</th>
          <th>Тег</th>
          <th>Доступ</th>
          <th>Состояние</th>
          <th>Удалить до</th>
          <th class="ff-table__updated">Обновлён</th>
          <th aria-label="Действия"></th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="flag in flags" :key="flag.code">
          <td class="ff-table__name-cell">
            <div class="ff-flag-cell">
              <button
                type="button"
                class="ff-flag-cell__title"
                :aria-label="`${Loc('SHOLOKHOV_FEATUREFLAG_TAGS_OPEN_DETAIL')}: ${flag.name}`"
                @click="emit('edit', flag.code)"
              >
                {{ flag.name }}
              </button>
              <span
                v-if="flag.description"
                class="ff-tooltip"
                :data-tooltip="flag.description"
                :aria-label="Loc('SHOLOKHOV_FEATUREFLAG_HINT_LABEL')"
                :title="flag.description"
                tabindex="0"
              >
                ?
              </span>
              <span class="ff-flag-cell__code">{{ flag.code }}</span>
            </div>
          </td>
          <td>
            <FeatureTagBadge v-if="flag.tag?.name" :tag="flag.tag" />
            <span v-else class="ff-muted">—</span>
          </td>
          <td class="ff-table__access">
            {{ getStrategySummary(flag) }}
          </td>
          <td class="ff-table__state">
            <ToggleSwitch
              v-if="canWrite"
              :checked="flag.enabled"
              :disabled="isProcessing(flag.code)"
              :label-on="Loc('SHOLOKHOV_FEATUREFLAG_STATUS_ON')"
              :label-off="Loc('SHOLOKHOV_FEATUREFLAG_STATUS_OFF')"
              @change="emit('toggle', flag, $event)"
            />
            <FeatureFlagStatusBadge v-else :enabled="flag.enabled" />
          </td>
          <td>
            <span
              :class="[
                'ff-table__expiry',
                {
                  'is-expired': getRemovalState(flag) === 'expired',
                  'is-today': getRemovalState(flag) === 'today',
                  'ff-muted': !flag.removePlannedAt,
                },
              ]"
            >
              {{ flag.removePlannedAt || '—' }}
            </span>
            <span v-if="getRemovalState(flag) === 'expired'" class="ff-table__expiry-detail">
              <svg viewBox="0 0 16 16" aria-hidden="true">
                <circle cx="8" cy="8" r="5.5" />
                <path d="M8 4.8V8l2.2 1.4" />
              </svg>
              Просрочен
            </span>
            <span v-else-if="getRemovalState(flag) === 'today'" class="ff-table__expiry-detail">
              <svg viewBox="0 0 16 16" aria-hidden="true">
                <circle cx="8" cy="8" r="5.5" />
                <path d="M8 4.8V8l2.2 1.4" />
              </svg>
              Удалить сегодня
            </span>
          </td>
          <td class="ff-nowrap ff-table__updated">{{ formatDateOnly(flag.updatedAt) }}</td>
          <td class="ff-table__actions">
            <button
              type="button"
              class="ff-table__edit"
              :aria-label="`Редактировать: ${flag.name}`"
              title="Редактировать"
              @click="emit('edit', flag.code)"
            >
              <svg viewBox="0 0 20 20" aria-hidden="true">
                <path d="m13.8 3.2 3 3M4 16l3.5-.7L16 6.8a2.1 2.1 0 0 0-3-3l-8.5 8.5L4 16Z" />
              </svg>
            </button>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
