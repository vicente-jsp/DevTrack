<script setup>
import { computed } from 'vue'

const props = defineProps({
  status: {
    type: String,
    required: true
  }
})

const statusConfig = {
  todo: { label: 'To Do', color: 'neutral' },
  in_progress: { label: 'In Progress', color: 'info' },
  done: { label: 'Done', color: 'success' }
}

const current = computed(
  () => statusConfig[props.status] || { label: props.status, color: 'neutral' }
)
</script>

<template>
  <UBadge :color="current.color" variant="subtle">
    {{ current.label }}
  </UBadge>
</template>
