<script setup lang="ts">
import VideoBulkController from '@/actions/Modules/Web/Videos/Controllers/VideoBulkController'
import { useTags } from '@/composables/tags'
import type { Tag, TagMenuItem } from '@/types'
import { router } from '@inertiajs/vue3'
import type { DropdownMenuItem } from '@nuxt/ui'
import { computed, ref } from 'vue'

type BulkAction = 'delete' | 'attach-tags' | 'detach-tags' | 'process' | 'transcode'

const props = defineProps<{
  selected: string[]
}>()

const emit = defineEmits<{
  done: []
}>()

const isProcessing = ref(false)
const isDeleteModalOpen = ref(false)
const isTagsModalOpen = ref(false)
const tagsAction = ref<'attach-tags' | 'detach-tags'>('attach-tags')
const tags = ref<Tag[]>([])

const { items: tagItems, filter } = useTags(
  () => tags.value,
  () => isTagsModalOpen.value,
)

const count = computed(() => props.selected.length)
const countLabel = computed(() => `${count.value} ${count.value === 1 ? 'video' : 'videos'}`)

type BulkPayload = {
  action: BulkAction
  videos: string[]
  tags: { id: string }[]
}

const submit = (action: BulkAction, onSuccess?: () => void) => {
  const payload: BulkPayload = {
    action,
    videos: props.selected,
    tags: tags.value.map((tag) => ({ id: tag.id })),
  }

  router.post(VideoBulkController.url(), payload, {
    preserveScroll: true,
    onStart: () => {
      isProcessing.value = true
    },
    onFinish: () => {
      isProcessing.value = false
    },
    onSuccess: () => {
      onSuccess?.()
      emit('done')
    },
  })
}

const openTagsModal = (action: 'attach-tags' | 'detach-tags'): void => {
  tagsAction.value = action
  tags.value = []
  isTagsModalOpen.value = true
}

const actions = computed<DropdownMenuItem[][]>(() => [
  [
    { label: 'Attach tags', icon: 'i-lucide-tag', onSelect: () => openTagsModal('attach-tags') },
    { label: 'Detach tags', icon: 'i-lucide-tag-x', onSelect: () => openTagsModal('detach-tags') },
  ],
  [
    {
      label: 'Process',
      icon: 'i-lucide-cog',
      children: [
        {
          label: 'Reprocess',
          description: 'Captions, chapters, thumbnails and previews',
          icon: 'i-lucide-refresh-cw',
          onSelect: () => submit('process'),
        },
        {
          label: 'Transcode',
          description: 'Only videos without a transcode',
          icon: 'i-lucide-film',
          onSelect: () => submit('transcode'),
        },
      ],
    },
  ],
  [
    {
      label: 'Delete',
      icon: 'i-lucide-trash-2',
      color: 'error',
      onSelect: () => {
        isDeleteModalOpen.value = true
      },
    },
  ],
])
</script>

<template>
  <div>
    <UDropdownMenu
      :items="actions"
      :content="{ align: 'end' }"
      :disabled="!count"
    >
      <UButton
        label="Actions"
        trailing-icon="i-lucide-chevron-down"
        color="neutral"
        variant="outline"
        size="sm"
        :loading="isProcessing"
        :disabled="!count"
      />
    </UDropdownMenu>

    <UModal
      v-model:open="isDeleteModalOpen"
      :title="`Delete ${countLabel}?`"
      :ui="{ footer: 'justify-end' }"
    >
      <template #body>
        <p class="text-sm text-muted">
          The selected videos and all their data will be permanently removed. This can't be undone.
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
          @click.prevent="submit('delete', close)"
        />
      </template>
    </UModal>

    <UModal
      v-model:open="isTagsModalOpen"
      :title="tagsAction === 'attach-tags' ? `Attach tags to ${countLabel}` : `Detach tags from ${countLabel}`"
      :ui="{ footer: 'justify-end' }"
    >
      <template #body>
        <USelectMenu
          v-model="tags as TagMenuItem[]"
          :items="tagItems as TagMenuItem[]"
          :ignore-filter="true"
          label-key="name"
          multiple
          class="w-full"
          placeholder="Choose tags"
          @update:search-term="(value: string) => filter({ query: { query: value } })"
        >
          <template #item-label="{ item }">
            {{ item.name }}

            <span class="text-muted">
              {{ item.category }}
            </span>
          </template>
        </USelectMenu>
      </template>

      <template #footer="{ close }">
        <UButton
          label="Cancel"
          color="neutral"
          variant="soft"
          @click.prevent="close"
        />

        <UButton
          :label="tagsAction === 'attach-tags' ? 'Attach' : 'Detach'"
          :loading="isProcessing"
          :disabled="!tags.length"
          @click.prevent="submit(tagsAction, close)"
        />
      </template>
    </UModal>
  </div>
</template>
