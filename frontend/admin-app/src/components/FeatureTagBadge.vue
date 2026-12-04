<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, useId, watch } from 'vue'
import type { FeatureTagItem } from '@/types/featureFlag'
import { DEFAULT_TAG_COLOR, getTagColorStyle } from '@/utils/tagColors'
import '../assets/styles/featureTagBadge.css'

const props = defineProps<{ tag: Pick<FeatureTagItem, 'name' | 'color'> }>()

const badgeRef = ref<HTMLElement | null>(null)
const nameRef = ref<HTMLElement | null>(null)
const tooltipRef = ref<HTMLElement | null>(null)
const isTruncated = ref(false)
const isTooltipVisible = ref(false)
const isHovered = ref(false)
const isFocused = ref(false)
const tooltipPosition = ref({ left: 0, top: 0 })
const tooltipId = useId()
const badgeStyle = computed(() => getTagColorStyle(props.tag.color || DEFAULT_TAG_COLOR))
const tooltipStyle = computed(() => ({
  ...badgeStyle.value,
  left: `${tooltipPosition.value.left}px`,
  top: `${tooltipPosition.value.top}px`,
}))

let resizeObserver: ResizeObserver | null = null

function updateTruncation(): void {
  const name = nameRef.value
  isTruncated.value = Boolean(name && name.scrollWidth > name.clientWidth + 1)

  if (!isTruncated.value) {
    isTooltipVisible.value = false
  }
}

function updateTooltipPosition(): void {
  const badge = badgeRef.value
  const tooltip = tooltipRef.value
  if (!badge || !tooltip) {
    return
  }

  const anchor = badge.getBoundingClientRect()
  const tooltipBounds = tooltip.getBoundingClientRect()
  const margin = 12
  const gap = 8
  const left = Math.min(
    Math.max(margin, anchor.left),
    Math.max(margin, window.innerWidth - tooltipBounds.width - margin),
  )
  let top = anchor.bottom + gap

  if (top + tooltipBounds.height > window.innerHeight - margin) {
    top = anchor.top - tooltipBounds.height - gap
  }

  tooltipPosition.value = {
    left,
    top: Math.max(margin, top),
  }
}

async function showTooltipIfNeeded(): Promise<void> {
  updateTruncation()
  if (!isTruncated.value || (!isHovered.value && !isFocused.value)) {
    return
  }

  isTooltipVisible.value = true
  await nextTick()
  updateTooltipPosition()
}

function onPointerEnter(): void {
  isHovered.value = true
  void showTooltipIfNeeded()
}

function onPointerLeave(): void {
  isHovered.value = false
  isTooltipVisible.value = isFocused.value && isTruncated.value
}

function onFocus(): void {
  isFocused.value = true
  void showTooltipIfNeeded()
}

function onBlur(): void {
  isFocused.value = false
  isTooltipVisible.value = isHovered.value && isTruncated.value
}

function onViewportChange(): void {
  updateTruncation()
  if (isTooltipVisible.value) {
    updateTooltipPosition()
  }
}

onMounted(() => {
  updateTruncation()
  if (typeof ResizeObserver !== 'undefined') {
    resizeObserver = new ResizeObserver(onViewportChange)
    if (badgeRef.value) resizeObserver.observe(badgeRef.value)
    if (nameRef.value) resizeObserver.observe(nameRef.value)
  }

  window.addEventListener('resize', onViewportChange)
  window.addEventListener('scroll', onViewportChange, true)
})

onBeforeUnmount(() => {
  resizeObserver?.disconnect()
  window.removeEventListener('resize', onViewportChange)
  window.removeEventListener('scroll', onViewportChange, true)
})

watch(() => props.tag.name, async () => {
  await nextTick()
  updateTruncation()
  if (isHovered.value || isFocused.value) {
    await showTooltipIfNeeded()
  }
})
</script>

<template>
  <span
    ref="badgeRef"
    class="ff-tag-badge"
    :style="badgeStyle"
    :tabindex="isTruncated ? 0 : undefined"
    :aria-describedby="isTooltipVisible ? tooltipId : undefined"
    @mouseenter="onPointerEnter"
    @mouseleave="onPointerLeave"
    @focus="onFocus"
    @blur="onBlur"
  >
    <span ref="nameRef" class="ff-tag-badge__name">{{ tag.name }}</span>
  </span>

  <Teleport to="body">
    <div
      v-if="isTooltipVisible"
      :id="tooltipId"
      ref="tooltipRef"
      class="ff-tag-tooltip"
      :style="tooltipStyle"
      role="tooltip"
    >
      {{ tag.name }}
    </div>
  </Teleport>
</template>
