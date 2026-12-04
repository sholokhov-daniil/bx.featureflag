<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import type {
  FeatureFlagItem,
  FeatureFlagStrategyFormItem,
  StrategyField,
  StrategyTypeItem,
} from '@/types/featureFlag'
import { getFlagRemovalState } from '@/utils/featureFlagDates'
import FeatureStrategiesReadonly from './FeatureStrategiesReadonly.vue'
import ToggleSwitch from './ToggleSwitch.vue'
import FeatureTagBadge from './FeatureTagBadge.vue'
import '../assets/styles/featureFlagsSplit.css'

const props = defineProps<{
  canWrite: boolean
  flags: FeatureFlagItem[]
  processingCodes: string[]
  strategyTypes: StrategyTypeItem[]
}>()

const emit = defineEmits<{
  edit: [code: string]
  toggle: [flag: FeatureFlagItem, value: boolean]
}>()

const selectedCode = ref('')
const visibleCount = ref(20)
const selected = computed(() => props.flags.find(flag => flag.code === selectedCode.value) ?? props.flags[0])
const selectedStrategies = computed<FeatureFlagStrategyFormItem[]>(() => (selected.value?.strategies ?? []).map((strategy, index) => ({
  uid: `${selected.value?.code}-${index}`,
  type: strategy.type,
  config: Object.fromEntries(
    Object.entries(strategy.config).map(([key, value]) => [key, formatStrategyValue(value)]),
  ),
})))

watch(() => props.flags, flags => {
  if (!flags.some(flag => flag.code === selectedCode.value)) {
    selectedCode.value = flags[0]?.code ?? ''
  }
  visibleCount.value = 20
})

function loadMore(event: Event): void {
  const list = event.target as HTMLElement
  if (list.scrollHeight - list.scrollTop - list.clientHeight < 100) {
    visibleCount.value += 20
  }
}

function getStrategyFields(code: string): StrategyField[] {
  return props.strategyTypes.find(type => type.code === code)?.fields ?? []
}

function formatStrategyValue(value: unknown): string {
  if (Array.isArray(value)) {
    return value.join('\n')
  }
  if (value && typeof value === 'object') {
    return JSON.stringify(value)
  }
  return String(value ?? '')
}
</script>

<template>
  <div class="ff-split">
    <div class="ff-split__pane">
      <div class="ff-split__list" tabindex="0" aria-label="Список фича-флагов" @scroll="loadMore">
        <button
          v-for="flag in flags.slice(0, visibleCount)"
          :key="flag.code"
          type="button"
          class="ff-split__row"
          :class="{ 'is-selected': selected?.code === flag.code }"
          :aria-pressed="selected?.code === flag.code"
          @click="selectedCode = flag.code"
        >
          <span class="ff-split__row-content">
            <strong>{{ flag.name }}</strong>
            <code>{{ flag.code }}</code>
            <span v-if="flag.tag || getFlagRemovalState(flag.removePlannedAt)" class="ff-split__row-meta">
              <FeatureTagBadge v-if="flag.tag" :tag="flag.tag" />
              <span
                v-if="getFlagRemovalState(flag.removePlannedAt)"
                :class="{ 'ff-split__overdue': getFlagRemovalState(flag.removePlannedAt) === 'expired' }"
              >
                {{ getFlagRemovalState(flag.removePlannedAt) === 'expired' ? 'Просрочен' : 'Удалить сегодня' }}
                · {{ flag.removePlannedAt }}
              </span>
            </span>
          </span>
          <span
            class="ff-split__dot"
            :class="{ 'is-on': flag.enabled }"
            :title="flag.enabled ? 'Включён' : 'Выключен'"
            :aria-label="flag.enabled ? 'Включён' : 'Выключен'"
          ></span>
        </button>
      </div>
      <div class="ff-split__list-footer">
        Показано {{ Math.min(visibleCount, flags.length) }} из {{ flags.length }}
      </div>
    </div>

    <article v-if="selected" class="ff-split__detail">
      <div class="ff-split__detail-head">
        <div>
          <h2>{{ selected.name }}</h2>
          <code>{{ selected.code }}</code>
          <ToggleSwitch
            :checked="selected.enabled"
            :disabled="!canWrite || processingCodes.includes(selected.code)"
            label-on="Включён"
            label-off="Выключен"
            @change="emit('toggle', selected, $event)"
          />
        </div>
        <button type="button" class="ff-button ff-button--ghost" @click="emit('edit', selected.code)">
          {{ canWrite ? 'Изменить настройки' : 'Подробнее' }}
        </button>
      </div>

      <p class="ff-split__description">{{ selected.description || 'Описание не указано' }}</p>
      <div class="ff-split__meta">
        <div>
          <span>Тег</span>
          <FeatureTagBadge v-if="selected.tag" :tag="selected.tag" />
          <strong v-else class="ff-split__tag">Без тега</strong>
        </div>
        <div>
          <span>Плановая дата удаления</span>
          <strong :class="{ 'ff-split__overdue': getFlagRemovalState(selected.removePlannedAt) === 'expired' }">
            {{ selected.removePlannedAt || 'Не указана' }}
          </strong>
        </div>
      </div>

      <section class="ff-split__section">
        <h3>Стратегии доступа</h3>
        <div v-if="!selected.strategies?.length" class="ff-split__access">
          Для всех пользователей — ограничения не заданы
        </div>
        <FeatureStrategiesReadonly
          v-else
          :get-strategy-fields="getStrategyFields"
          :strategies="selectedStrategies"
          :strategy-types="strategyTypes"
          :show-label="false"
        />
        <a
          href="https://github.com/sholokhov-daniil/bx.featureflag/wiki/UI-Strategies"
          target="_blank"
          rel="noopener noreferrer"
        >
          Как работают стратегии доступа? ↗
        </a>
      </section>

      <section class="ff-split__section">
        <h3>Служебная информация</h3>
        <div class="ff-split__meta ff-split__meta--three">
          <div><span>Создал</span><strong>{{ selected.createdBy?.title || '—' }}</strong></div>
          <div><span>Создан</span><strong>{{ selected.createdAt || '—' }}</strong></div>
          <div><span>Обновлён</span><strong>{{ selected.updatedAt || '—' }}</strong></div>
        </div>
      </section>
    </article>
  </div>
</template>
