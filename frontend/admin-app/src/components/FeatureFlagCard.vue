<script setup lang="ts">
import { computed } from 'vue'
import type { FeatureFlagItem, RemovalState } from '@/types/featureFlag'
import { getFlagRemovalState } from '@/utils/featureFlagDates'
import { formatStrategyCount } from '@/utils/featureFlagPresentation'
import { Loc } from '@/utils/localization'
import FeatureFlagStatusBadge from './FeatureFlagStatusBadge.vue'
import ToggleSwitch from './ToggleSwitch.vue'
import FeatureTagBadge from './FeatureTagBadge.vue'
import '../assets/styles/featureFlagsCards.css'
import '../assets/styles/textUtilities.css'

const props = defineProps<{
  canWrite: boolean
  flag: FeatureFlagItem
  processingCodes: string[]
}>()

const emit = defineEmits<{
  edit: [code: string]
  toggle: [flag: FeatureFlagItem, value: boolean]
}>()

const removalState = computed(() => getFlagRemovalState(props.flag.removePlannedAt))
const strategyCount = computed(() => (props.flag.strategies ?? []).length)
const strategySummary = computed(() => {
  if (strategyCount.value === 0) {
    return Loc('SHOLOKHOV_FEATUREFLAG_STRATEGIES_ALL')
  }

  return formatStrategyCount(strategyCount.value)
})

function isProcessing(): boolean {
  return props.processingCodes.includes(props.flag.code)
}
</script>

<template>
  <article class="ff-flag-card">
    <div class="ff-flag-card__top">
      <div class="ff-flag-card__title-group">
        <button
          type="button"
          class="ff-flag-card__title"
          :aria-label="`${Loc('SHOLOKHOV_FEATUREFLAG_TAGS_OPEN_DETAIL')}: ${flag.name}`"
          @click="emit('edit', flag.code)"
        >
          {{ flag.name }}
        </button>
        <div class="ff-flag-card__code">
          {{ flag.code }}
        </div>
      </div>

      <ToggleSwitch
        v-if="canWrite"
        :checked="flag.enabled"
        :disabled="isProcessing()"
        :label-on="Loc('SHOLOKHOV_FEATUREFLAG_STATUS_ON')"
        :label-off="Loc('SHOLOKHOV_FEATUREFLAG_STATUS_OFF')"
        @change="emit('toggle', flag, $event)"
      />
      <FeatureFlagStatusBadge v-else :enabled="flag.enabled" />
    </div>

    <p class="ff-flag-card__description">
      {{ flag.description || 'Описание не указано' }}
    </p>

    <div class="ff-flag-card__meta">
      <FeatureTagBadge v-if="flag.tag?.name" :tag="flag.tag" />
      <span v-else class="ff-muted">—</span>

      <span class="ff-flag-card__access">
        <svg viewBox="0 0 16 16" aria-hidden="true">
          <circle cx="6" cy="5" r="2.5" />
          <path d="M1.8 13v-1a4.2 4.2 0 0 1 8.4 0v1M11 3a2.1 2.1 0 0 1 0 4.1M12 9a3.3 3.3 0 0 1 2.2 3.1v.9" />
        </svg>
        {{ strategySummary }}
      </span>
    </div>

    <div class="ff-flag-card__footer">
      <div class="ff-flag-card__removal">
        <span class="ff-flag-card__label">Плановая дата удаления</span>
        <span :class="['ff-flag-card__value', { 'is-expired': removalState === 'expired', 'is-today': removalState === 'today' }]">
          {{ flag.removePlannedAt || '—' }}
        </span>
      </div>

      <button
        type="button"
        class="ff-flag-card__edit"
        :aria-label="`${Loc('SHOLOKHOV_FEATUREFLAG_TAGS_OPEN_DETAIL')}: ${flag.name}`"
        @click="emit('edit', flag.code)"
      >
        <svg viewBox="0 0 20 20" aria-hidden="true">
          <path d="m13.8 3.2 3 3M4 16l3.5-.7L16 6.8a2.1 2.1 0 0 0-3-3l-8.5 8.5L4 16Z" />
        </svg>
      </button>
    </div>
  </article>
</template>
