<script setup lang="ts">
import { useVideo } from '@/composables/video'
import { show } from '@/routes/videos'
import type { Video } from '@/types'
import { watchedFraction } from '@/utils/duration'
import { unrefElement, useEventListener, usePreferredReducedMotion } from '@vueuse/core'
import { computed, ref, useTemplateRef } from 'vue'
import VideoProgressBar from './VideoProgressBar.vue'
import VideoTags from './VideoTags.vue'

const props = defineProps<{
  item: Video
  index?: number
  label?: string
}>()

const isAboveFold = (props.index ?? 0) < 9
const isLcp = props.index === 0

const { toggleSave } = useVideo()

const isSaved = ref(props.item.saved ?? false)

const progressFraction = computed(() => watchedFraction(props.item.progress, props.item.duration))

const card = useTemplateRef('card')
const reducedMotion = usePreferredReducedMotion()
const isPreviewing = ref(false)
const isPreviewLoaded = ref(false)

/**
 * Loops the preview while a mouse hovers the card, and removes it when the mouse leaves, which
 * stops its download. Touch screens and visitors who prefer less motion keep the still thumbnail.
 *
 * The listeners go on the card's root: its header has pointer-events-none, so the link that covers
 * the card receives the clicks, and the thumbnail itself never sees the pointer.
 */
const startPreview = (event: PointerEvent): void => {
  if (!props.item.preview || event.pointerType !== 'mouse' || reducedMotion.value === 'reduce') return

  isPreviewing.value = true
}

const stopPreview = (): void => {
  isPreviewing.value = false
  isPreviewLoaded.value = false
}

useEventListener(() => unrefElement(card), 'pointerenter', startPreview)
useEventListener(() => unrefElement(card), 'pointerleave', stopPreview)

/**
 * Saves the video without reloading the list, so the infinite scroll keeps its pages.
 */
const save = (): void => {
  isSaved.value = !isSaved.value
  toggleSave(props.item, ['collections'])
}
</script>

<template>
  <UBlogPost
    ref="card"
    variant="naked"
    :title="item.title"
    :date="item.released ?? undefined"
    :to="show.url(item.id)"
    :ui="{
      root: 'group/card gap-y-1.5 rounded-none',
      title: 'line-clamp-2 text-sm leading-snug font-medium capitalize',
      date: 'sr-only',
      body: 'p-0 sm:p-0 lg:px-0',
      description: 'mt-0.5 flex flex-col gap-2',
    }"
  >
    <template #header>
      <div class="relative overflow-hidden rounded-lg bg-muted">
        <img
          v-if="item.thumb"
          :src="item.thumb"
          :srcset="item.thumb_srcset ?? undefined"
          :alt="item.title"
          class="aspect-video w-full object-cover"
          :loading="isAboveFold ? 'eager' : 'lazy'"
          :fetchpriority="isLcp ? 'high' : 'auto'"
          decoding="auto"
        />

        <div
          v-else
          class="aspect-video w-full"
        />

        <video
          v-if="isPreviewing && item.preview"
          :src="item.preview"
          aria-hidden="true"
          class="absolute inset-0 size-full object-cover transition-opacity duration-200"
          :class="isPreviewLoaded ? 'opacity-100' : 'opacity-0'"
          autoplay
          muted
          loop
          playsinline
          disablepictureinpicture
          disableremoteplayback
          @playing="isPreviewLoaded = true"
        />

        <div
          class="pointer-events-none absolute inset-0 grid place-items-center bg-linear-to-b from-black/55 via-black/10 via-45% to-black/35 opacity-0 transition-opacity duration-200 group-hover/card:opacity-100"
          aria-hidden="true"
        >
          <span
            class="grid size-13 place-items-center rounded-full border border-white/28 bg-white/16 text-white backdrop-blur-lg backdrop-saturate-160"
          >
            <UIcon
              name="i-lucide-play"
              class="ms-0.5 size-5.5 fill-current"
            />
          </span>
        </div>

        <UToggle
          v-if="item.saved !== null"
          :model-value="isSaved"
          :icon="isSaved ? 'i-lucide-bookmark-check' : 'i-lucide-bookmark-plus'"
          :aria-label="isSaved ? `Unsave ${item.title}` : `Save ${item.title}`"
          color="neutral"
          variant="solid"
          active-color="neutral"
          active-variant="solid"
          class="pointer-events-auto absolute inset-e-2 top-2 z-10 rounded-full border border-white/20 bg-black/45 text-white opacity-0 backdrop-blur-lg backdrop-saturate-160 transition-opacity group-hover/card:opacity-100 hover:bg-black/60 focus-visible:opacity-100"
          :class="{ 'text-primary': isSaved }"
          @click.prevent
          @update:model-value="save"
        />

        <div
          class="absolute inset-x-0 bottom-0 flex items-end justify-between p-2"
          :class="{ 'pb-3': progressFraction > 0 }"
        >
          <UBadge
            v-if="item.captioned"
            label="CC"
            color="neutral"
            variant="solid"
            size="sm"
            class="bg-black/70 text-white backdrop-blur-sm"
            title="Closed captions available"
          />

          <span class="ml-auto" />

          <UBadge
            v-if="item.timestamp"
            :label="item.timestamp"
            color="neutral"
            variant="solid"
            size="sm"
            class="bg-black/70 text-white tabular-nums backdrop-blur-sm"
          />
        </div>

        <VideoProgressBar
          v-if="progressFraction > 0"
          :fraction="progressFraction"
        />
      </div>
    </template>

    <template #description>
      <span
        v-if="label"
        class="text-sm text-primary"
      >
        {{ label }}
      </span>

      <VideoTags :items="item.tags" />
    </template>
  </UBlogPost>
</template>
