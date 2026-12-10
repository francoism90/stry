import { computed, ref, toValue, watch, type MaybeRefOrGetter } from 'vue'

// Tracks which listed items are checked, for bulk actions. Items that leave the list,
// for example after they were deleted, are dropped from the selection.
export function useSelection<T extends { id: string }>(
  items: MaybeRefOrGetter<T[] | undefined>,
  isSelectable: (item: T) => boolean = () => true,
) {
  const selected = ref<string[]>([])

  const selectableIds = computed(() =>
    (toValue(items) ?? []).filter((item) => isSelectable(item)).map((item) => item.id),
  )

  watch(selectableIds, (ids) => {
    selected.value = selected.value.filter((id) => ids.includes(id))
  })

  const allSelected = computed<boolean | 'indeterminate'>({
    get: () => {
      if (!selected.value.length) {
        return false
      }

      return selected.value.length === selectableIds.value.length ? true : 'indeterminate'
    },
    set: (value) => {
      selected.value = value === true ? [...selectableIds.value] : []
    },
  })

  const isSelected = (item: T): boolean => selected.value.includes(item.id)

  const toggle = (item: T, value: boolean | 'indeterminate'): void => {
    selected.value = value === true ? [...selected.value, item.id] : selected.value.filter((id) => id !== item.id)
  }

  const clear = (): void => {
    selected.value = []
  }

  return {
    selected,
    allSelected,
    hasSelectable: computed(() => selectableIds.value.length > 0),
    isSelected,
    toggle,
    clear,
  }
}
