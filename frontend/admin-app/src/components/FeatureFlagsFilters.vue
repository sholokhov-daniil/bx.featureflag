<script setup lang="ts">
import type {
  FeatureFlagsDisplayMode,
  FeatureFlagsDisplayOption,
  FeatureFlagsFilterCode,
  FeatureFlagsFilterItem,
  FeatureTagItem,
} from '@/types/featureFlag'
import FeatureFlagsDisplaySwitcher from './FeatureFlagsDisplaySwitcher.vue'
import '../assets/styles/featureFlagsFilters.css'

defineProps<{
  activeFilter: FeatureFlagsFilterCode
  displayMode: FeatureFlagsDisplayMode
  displayOptions: FeatureFlagsDisplayOption[]
  filters: FeatureFlagsFilterItem[]
  searchQuery: string
  selectedTag: string
  tags: FeatureTagItem[]
}>()

const emit = defineEmits<{
  displayModeChange: [mode: FeatureFlagsDisplayMode]
  filterChange: [filter: FeatureFlagsFilterCode]
  searchChange: [query: string]
  tagChange: [tag: string]
}>()

function handleSearchInput(event: Event): void {
  const target = event.target as HTMLInputElement | null
  if (target !== null) {
    emit('searchChange', target.value)
  }
}

function handleTagChange(event: Event): void {
  const target = event.target as HTMLSelectElement | null
  if (target !== null) {
    emit('tagChange', target.value)
  }
}
</script>

<template>
  <div class="ff-filter-bar">
    <div class="ff-filter-tabs" role="tablist" aria-label="Фильтр фича-флагов">
      <button
        v-for="filter in filters"
        :key="filter.code"
        type="button"
        :class="[
          'ff-filter-tab',
          `ff-filter-tab--${filter.tone}`,
          { 'is-active': activeFilter === filter.code },
        ]"
        :aria-selected="activeFilter === filter.code"
        role="tab"
        @click="emit('filterChange', filter.code)"
      >
        <span v-if="filter.code !== 'all'" class="ff-filter-tab__dot"></span>
        <span class="ff-filter-tab__label">{{ filter.label }}</span>
        <span class="ff-filter-tab__count">{{ filter.count }}</span>
      </button>
    </div>

    <div class="ff-filter-toolbar">
      <div class="ff-filter-tools">
        <label class="ff-filter-search">
          <span class="ff-filter-search__icon" aria-hidden="true"></span>
          <input
            class="ff-filter-search__input"
            type="search"
            :value="searchQuery"
            placeholder="Поиск по названию или коду"
            @input="handleSearchInput"
          />
        </label>
        <label class="ff-filter-tag-wrap">
          <svg class="ff-filter-tag-icon" aria-hidden="true" viewBox="0 0 16 16">
            <path d="M2 2.5h5.3L14 9.2 9.2 14 2 6.8z" />
            <circle cx="5.1" cy="5.1" r=".8" />
          </svg>
          <select class="ff-filter-tag" aria-label="Фильтр по тегу" :value="selectedTag" @change="handleTagChange">
            <option value="">Все теги</option>
            <option v-for="tag in tags" :key="tag.id" :value="String(tag.id)">
              {{ tag.name }}
            </option>
          </select>
        </label>
      </div>
      <div class="ff-filter-view">
        <span>Вид</span>
        <FeatureFlagsDisplaySwitcher
          :mode="displayMode"
          :options="displayOptions"
          @change="emit('displayModeChange', $event)"
        />
      </div>
    </div>
  </div>
</template>
