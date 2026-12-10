<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import { computed, ref } from 'vue'

const props = defineProps<{
  url: string
  field: string
  selected: string[]
  singular: string
  plural: string
}>()

const emit = defineEmits<{
  done: []
}>()

const isOpen = ref(false)
const isProcessing = ref(false)

const countLabel = computed(
  () => `${props.selected.length} ${props.selected.length === 1 ? props.singular : props.plural}`,
)

const submit = (close: () => void): void => {
  const payload: Record<string, string[]> = { [props.field]: props.selected }

  router.post(props.url, payload, {
    preserveScroll: true,
    onStart: () => {
      isProcessing.value = true
    },
    onFinish: () => {
      isProcessing.value = false
    },
    onSuccess: () => {
      close()
      emit('done')
    },
  })
}
</script>

<template>
  <UModal
    v-model:open="isOpen"
    :title="`Delete ${countLabel}?`"
    :ui="{ footer: 'justify-end' }"
  >
    <UButton
      label="Delete"
      icon="i-lucide-trash-2"
      color="error"
      variant="outline"
      size="sm"
      :disabled="!selected.length"
    />

    <template #body>
      <p class="text-sm text-muted">
        <slot>The selected {{ plural }} will be deleted.</slot>
      </p>
    </template>

    <template #footer="{ close }">
      <UButton
        label="Cancel"
        color="neutral"
        variant="soft"
        @click.prevent="close"
      />

      <UButton
        :label="`Delete ${countLabel}`"
        color="error"
        :loading="isProcessing"
        @click.prevent="submit(close)"
      />
    </template>
  </UModal>
</template>
