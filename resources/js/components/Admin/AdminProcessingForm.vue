<script setup lang="ts">
import { show, update } from '@/actions/Modules/Web/Settings/Controllers/ProcessingSettingsController'
import type { ProcessingSettings } from '@/types'
import { useForm, useHttp } from '@inertiajs/vue3'
import { onMounted, ref } from 'vue'

const loaded = ref(false)
const http = useHttp<object, ProcessingSettings>({})

const form = useForm(update(), {
  extract_captions: true,
  extract_chapters: true,
  extract_storyboard: true,
  create_previews: true,
  create_renditions: false,
  warm_streams: true,
  import_batch_size: 10,
})

onMounted(() =>
  http.get(show.url(), {
    onSuccess: (data) => {
      form.defaults({
        extract_captions: data.extract_captions,
        extract_chapters: data.extract_chapters,
        extract_storyboard: data.extract_storyboard,
        create_previews: data.create_previews,
        create_renditions: data.create_renditions,
        warm_streams: data.warm_streams,
        import_batch_size: data.import_batch_size,
      })
      form.reset()
      loaded.value = true
    },
  }),
)

const onSubmit = () => {
  if (!loaded.value) return

  form.submit({
    preserveScroll: true,
    preserveState: true,
  })
}

defineExpose({
  submit: onSubmit,
  get processing() {
    return form.processing
  },
  get recentlySuccessful() {
    return form.recentlySuccessful
  },
})

const fieldClass = 'flex max-sm:flex-col justify-between items-start gap-4'
</script>

<template>
  <div
    v-if="!loaded"
    class="flex flex-col gap-3"
  >
    <USkeleton
      v-for="i in 4"
      :key="i"
      class="h-10 w-full rounded-md"
    />
  </div>

  <UForm
    v-else
    :state="form"
    class="flex flex-col gap-4"
    loading-auto
    @submit="onSubmit"
  >
    <UPageCard
      title="Processing"
      description="Automatic extraction that runs when a video is processed. Disabling these can help on low-performance setups."
      variant="naked"
      orientation="vertical"
      :ui="{
        body: 'flex w-full flex-col gap-3',
      }"
    >
      <template #body>
        <UFormField
          label="Extract captions"
          description="Automatically extract captions from a video's clips."
          name="extract_captions"
          :error="form.errors.extract_captions"
          :class="fieldClass"
        >
          <USwitch v-model="form.extract_captions" />
        </UFormField>

        <USeparator />

        <UFormField
          label="Extract chapters"
          description="Automatically detect and create chapters from a video's clips."
          name="extract_chapters"
          :error="form.errors.extract_chapters"
          :class="fieldClass"
        >
          <USwitch v-model="form.extract_chapters" />
        </UFormField>

        <USeparator />

        <UFormField
          label="Extract thumbnails"
          description="Automatically generate seek preview thumbnails for a video."
          name="extract_storyboard"
          :error="form.errors.extract_storyboard"
          :class="fieldClass"
        >
          <USwitch v-model="form.extract_storyboard" />
        </UFormField>

        <USeparator />

        <UFormField
          label="Create previews"
          description="Make a short, silent preview of a video that plays when its card is hovered."
          name="create_previews"
          :error="form.errors.create_previews"
          :class="fieldClass"
        >
          <USwitch v-model="form.create_previews" />
        </UFormField>

        <USeparator />

        <UFormField
          label="Create renditions"
          description="Offer smaller sizes of a video, encoded while it's watched."
          name="create_renditions"
          :error="form.errors.create_renditions"
          :class="fieldClass"
        >
          <USwitch v-model="form.create_renditions" />
        </UFormField>

        <USeparator />

        <UFormField
          label="Warm streams"
          description="Index a video's stream after processing, so the first play starts without waiting."
          name="warm_streams"
          :error="form.errors.warm_streams"
          :class="fieldClass"
        >
          <USwitch v-model="form.warm_streams" />
        </UFormField>

        <USeparator />

        <UFormField
          label="Import batch size"
          description="How many files an import picks up from the import disk at once."
          name="import_batch_size"
          :error="form.errors.import_batch_size"
          :class="fieldClass"
        >
          <UInputNumber
            v-model="form.import_batch_size"
            class="w-32"
            :min="1"
            :max="500"
          />
        </UFormField>
      </template>
    </UPageCard>
  </UForm>
</template>
