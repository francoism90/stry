<script setup lang="ts">
import VideoBulkActions from '@/components/Videos/VideoBulkActions.vue'
import VideoDeleteModal from '@/components/Videos/VideoDeleteModal.vue'
import VideoEditModal from '@/components/Videos/VideoEditModal.vue'
import VideoRow from '@/components/Videos/VideoRow.vue'
import { FilterToolbarActionsTarget } from '@/composables/query'
import { show } from '@/routes/videos'
import type { OptionItem, Video } from '@/types'
import { useMounted } from '@vueuse/core'
import { computed, ref, watch } from 'vue'

const props = defineProps<{
  items?: Video[] | undefined
  chapters?: OptionItem[] | undefined
}>()

const editingItem = ref<Video>()
const isEditModalOpen = ref(false)

const selected = ref<string[]>([])

// Teleporting into the layout isn't rendered by SSR, so the controls join the filter bar once mounted
const isMounted = useMounted()

// Drop selected videos that are no longer listed, for example after they were deleted
watch(
  () => props.items,
  (items) => {
    const ids = new Set(items?.map((item) => item.id))

    selected.value = selected.value.filter((id) => ids.has(id))
  },
)

const allSelected = computed<boolean | 'indeterminate'>({
  get: () => {
    if (!selected.value.length) {
      return false
    }

    return selected.value.length === props.items?.length ? true : 'indeterminate'
  },
  set: (value) => {
    selected.value = value === true ? (props.items?.map((item) => item.id) ?? []) : []
  },
})

const isSelected = (item: Video): boolean => selected.value.includes(item.id)

const toggle = (item: Video, value: boolean | 'indeterminate'): void => {
  selected.value = value === true ? [...selected.value, item.id] : selected.value.filter((id) => id !== item.id)
}

const edit = (item: Video): void => {
  editingItem.value = item
  isEditModalOpen.value = true
}
</script>

<template>
  <div class="flex flex-col gap-3">
    <div
      v-if="items === undefined"
      class="flex flex-col gap-1"
      aria-hidden="true"
    >
      <div
        v-for="i in 3"
        :key="i"
        class="flex items-center gap-3 p-2"
      >
        <USkeleton class="aspect-video w-24 shrink-0 rounded-lg bg-(--glass) sm:w-32" />
        <div class="flex flex-1 flex-col gap-2">
          <USkeleton class="h-3.5 w-1/2 rounded-sm bg-(--glass)" />
          <USkeleton class="h-3 w-1/3 rounded-sm bg-(--glass)" />
        </div>
      </div>
    </div>

    <template v-else-if="items.length">
      <Teleport
        v-if="isMounted"
        :to="FilterToolbarActionsTarget"
      >
        <UCheckbox
          v-model="allSelected"
          aria-label="Select all videos"
        />

        <span class="text-sm text-muted tabular-nums">
          {{ selected.length ? `${selected.length} selected` : 'Select all' }}
        </span>

        <VideoBulkActions
          :selected="selected"
          @done="selected = []"
        />
      </Teleport>

      <ul class="flex flex-col gap-1">
        <VideoRow
          v-for="item in items"
          :key="item.id"
          :item="item"
        >
          <template #leading>
            <UCheckbox
              :model-value="isSelected(item)"
              :aria-label="`Select ${item.title}`"
              @update:model-value="(value) => toggle(item, value)"
            />
          </template>

          <template #meta>
            <span class="dot-separated flex flex-wrap">
              <span
                v-for="detail in [item.filesize, item.disk, item.codec, item.resolution, item.bitrate].filter(Boolean)"
                :key="detail"
              >
                {{ detail }}
              </span>
            </span>
          </template>

          <template #actions>
            <div class="flex shrink-0 items-center gap-1">
              <UButton
                :to="show.url(item.id)"
                icon="i-lucide-eye"
                :aria-label="`Watch ${item.title}`"
                color="neutral"
                variant="ghost"
                size="sm"
                class="rounded-full text-muted hover:bg-(--glass-strong) hover:text-highlighted"
              />

              <UButton
                v-if="item.manage"
                icon="i-lucide-pencil"
                :aria-label="`Edit ${item.title}`"
                color="neutral"
                variant="ghost"
                size="sm"
                class="rounded-full text-muted hover:bg-(--glass-strong) hover:text-highlighted"
                @click="edit(item)"
              />

              <VideoDeleteModal :item="item">
                <UButton
                  icon="i-lucide-trash-2"
                  :aria-label="`Delete ${item.title}`"
                  color="error"
                  variant="ghost"
                  size="sm"
                  class="rounded-full"
                />
              </VideoDeleteModal>
            </div>
          </template>
        </VideoRow>
      </ul>
    </template>

    <UEmpty
      v-else
      icon="i-lucide-library-big"
      title="No videos"
      description="Import a video to get started."
      variant="naked"
      class="py-24"
    />

    <VideoEditModal
      v-if="editingItem"
      v-model:open="isEditModalOpen"
      :video="editingItem"
      :chapters="chapters"
      :media="editingItem.media"
      :transcodes="editingItem.transcodes"
    />
  </div>
</template>
