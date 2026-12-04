<script setup lang="ts">
import type { FeatureFlagsDisplayMode, FeatureFlagsDisplayOption } from '@/types/featureFlag'
import '../assets/styles/featureFlagsDisplaySwitcher.css'

defineProps<{
  mode: FeatureFlagsDisplayMode
  options: FeatureFlagsDisplayOption[]
}>()

const emit = defineEmits<{
  change: [mode: FeatureFlagsDisplayMode]
}>()
</script>

<template>
  <div class="ff-view-switch" role="group" aria-label="Способ отображения">
    <button
      v-for="option in options"
      :key="option.code"
      type="button"
      :class="['ff-view-switch__button', { 'is-active': option.code === mode }]"
      :aria-pressed="option.code === mode"
      @click="emit('change', option.code)"
    >
      <svg
        class="ff-view-switch__icon"
        :class="`ff-view-switch__icon--${option.code}`"
        viewBox="0 0 16 16"
        aria-hidden="true"
      >
        <template v-if="option.code === 'split'">
          <path d="M2.5 3.5h11M2.5 8h11M2.5 12.5h11" />
          <circle cx="4" cy="3.5" r=".65" />
          <circle cx="4" cy="8" r=".65" />
          <circle cx="4" cy="12.5" r=".65" />
        </template>
        <template v-else-if="option.code === 'table'">
          <rect x="1.5" y="2" width="13" height="12" rx="1.5" />
          <path d="M1.5 6h13M1.5 10h13M6 2v12" />
        </template>
        <template v-else>
          <rect x="2" y="2" width="5" height="5" rx="1" />
          <rect x="9" y="2" width="5" height="5" rx="1" />
          <rect x="2" y="9" width="5" height="5" rx="1" />
          <rect x="9" y="9" width="5" height="5" rx="1" />
        </template>
      </svg>
      <span>{{ option.label }}</span>
    </button>
  </div>
</template>
