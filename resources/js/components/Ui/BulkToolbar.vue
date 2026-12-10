<script setup lang="ts">
import { FilterToolbarActionsTarget } from '@/composables/query'
import { useMounted } from '@vueuse/core'

defineProps<{
  count: number
  label: string
}>()

const allSelected = defineModel<boolean | 'indeterminate'>('allSelected', { required: true })

// Teleporting into the layout isn't rendered by SSR, so the controls join the filter bar once mounted
const isMounted = useMounted()
</script>

<template>
  <Teleport
    v-if="isMounted"
    :to="FilterToolbarActionsTarget"
  >
    <UCheckbox
      v-model="allSelected"
      :aria-label="`Select all ${label}`"
    />

    <span class="text-sm text-muted tabular-nums">
      {{ count ? `${count} selected` : 'Select all' }}
    </span>

    <slot />
  </Teleport>
</template>
