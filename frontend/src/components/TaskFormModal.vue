<script setup>
import { reactive, ref, onMounted } from 'vue'
import api from '@/services/api'

const props = defineProps({
  projectId: {
    type: [Number, String],
    required: true,
  },
})

const isOpen = defineModel('open', { type: Boolean, default: false })
const emit = defineEmits(['created'])

const saving = ref(false)
const errors = ref({})
const users = ref([])
const tags = ref([])

const form = reactive({
  title: '',
  description: '',
  status: 'todo',
  priority: 'medium',
  due_date: '',
  assignee_id: null,
  tag_ids: [],
})

const statusOptions = [
  { label: 'To Do', value: 'todo' },
  { label: 'In Progress', value: 'in_progress' },
  { label: 'Done', value: 'done' },
]

const priorityOptions = [
  { label: 'Low', value: 'low' },
  { label: 'Medium', value: 'medium' },
  { label: 'High', value: 'high' },
]

onMounted(async () => {
  const [usersRes, tagsRes] = await Promise.all([api.get('/users'), api.get('/tags')])
  users.value = usersRes.data.map((u) => ({ label: u.name, value: u.id }))
  tags.value = tagsRes.data
})

function toggleTag(tagId) {
  const idx = form.tag_ids.indexOf(tagId)
  if (idx === -1) {
    form.tag_ids.push(tagId)
  } else {
    form.tag_ids.splice(idx, 1)
  }
}

async function handleSubmit() {
  saving.value = true
  errors.value = {}
  try {
    const payload = {
      ...form,
      due_date: form.due_date || null,
    }
    const { data } = await api.post(`/projects/${props.projectId}/tasks`, payload)
    emit('created', data.data)

    form.title = ''
    form.description = ''
    form.status = 'todo'
    form.priority = 'medium'
    form.due_date = ''
    form.assignee_id = null
    form.tag_ids = []
    isOpen.value = false
  } catch (err) {
    if (err.response?.status === 422) {
      errors.value = err.response.data.errors || {}
    }
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <UModal v-model:open="isOpen" title="Create New Task" description="Saved directly to PostgreSQL.">
    <template #body>
      <form class="space-y-4" @submit.prevent="handleSubmit">
        <UFormField label="Task Title" :error="errors.title?.[0]" required>
          <UInput v-model="form.title" placeholder="e.g., Add unit tests" class="w-full" />
        </UFormField>

        <UFormField label="Description" :error="errors.description?.[0]">
          <UTextarea v-model="form.description" placeholder="Details about this task..." class="w-full" />
        </UFormField>

        <div class="grid grid-cols-2 gap-4">
          <UFormField label="Status" :error="errors.status?.[0]">
            <USelect v-model="form.status" :items="statusOptions" class="w-full" />
          </UFormField>

          <UFormField label="Priority" :error="errors.priority?.[0]">
            <USelect v-model="form.priority" :items="priorityOptions" class="w-full" />
          </UFormField>
        </div>

        <div class="grid grid-cols-2 gap-4">
          <UFormField label="Due Date" :error="errors.due_date?.[0]">
            <UInput v-model="form.due_date" type="date" class="w-full" />
          </UFormField>

          <UFormField label="Assignee" :error="errors.assignee_id?.[0]">
            <USelect
              v-model="form.assignee_id"
              :items="users"
              placeholder="Select teammate"
              class="w-full"
            />
          </UFormField>
        </div>

        <UFormField v-if="tags.length" label="Tags">
          <div class="flex flex-wrap gap-2">
            <UButton
              v-for="tag in tags"
              :key="tag.id"
              type="button"
              size="xs"
              :color="form.tag_ids.includes(tag.id) ? 'primary' : 'neutral'"
              :variant="form.tag_ids.includes(tag.id) ? 'solid' : 'outline'"
              @click="toggleTag(tag.id)"
            >
              {{ tag.name }}
            </UButton>
          </div>
        </UFormField>

        <div class="flex justify-end gap-2 pt-2">
          <UButton color="neutral" variant="ghost" @click="isOpen = false">
            Cancel
          </UButton>
          <UButton type="submit" :loading="saving">
            Save Task
          </UButton>
        </div>
      </form>
    </template>
  </UModal>
</template>
