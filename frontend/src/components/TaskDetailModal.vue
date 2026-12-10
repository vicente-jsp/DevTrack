<script setup>
import { ref, watch, onMounted } from 'vue'
import api from '@/services/api'
import TaskStatusBadge from '@/components/TaskStatusBadge.vue'

const props = defineProps({
  taskId: {
    type: [Number, String],
    default: null,
  },
})

const isOpen = defineModel('open', { type: Boolean, default: false })
const emit = defineEmits(['updated', 'deleted'])

const task = ref(null)
const loading = ref(false)
const saving = ref(false)
const deleting = ref(false)
const commentBody = ref('')
const postingComment = ref(false)
const commentError = ref('')
const users = ref([])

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
  const { data } = await api.get('/users')
  users.value = data.map((u) => ({ label: u.name, value: u.id }))
})

async function fetchTask() {
  if (!props.taskId) return
  loading.value = true
  try {
    const { data } = await api.get(`/tasks/${props.taskId}`)
    task.value = data.data
  } finally {
    loading.value = false
  }
}

watch(
  () => [isOpen.value, props.taskId],
  ([open, id]) => {
    if (open && id) {
      commentBody.value = ''
      commentError.value = ''
      fetchTask()
    }
  },
)

async function updateField(payload) {
  if (!task.value) return
  saving.value = true
  try {
    const { data } = await api.patch(`/tasks/${task.value.id}`, payload)
    task.value = data.data
    emit('updated', data.data)
  } finally {
    saving.value = false
  }
}

async function addComment() {
  if (!commentBody.value.trim() || !task.value) return
  postingComment.value = true
  commentError.value = ''
  try {
    const { data } = await api.post(`/tasks/${task.value.id}/comments`, {
      body: commentBody.value,
    })
    task.value.comments = [...(task.value.comments || []), data.data]
    commentBody.value = ''
  } catch (err) {
    if (err.response?.status === 422) {
      commentError.value = err.response.data.errors?.body?.[0] || 'Invalid comment.'
    }
  } finally {
    postingComment.value = false
  }
}

async function deleteTask() {
  if (!task.value || !confirm('Are you sure you want to delete this task?')) return
  deleting.value = true
  try {
    await api.delete(`/tasks/${task.value.id}`)
    emit('deleted', task.value.id)
    isOpen.value = false
  } finally {
    deleting.value = false
  }
}

function formatActivityChanges(log) {
  if (log.action === 'created') {
    return 'created this task'
  }
  if (!log.changes) return log.action

  return Object.entries(log.changes)
    .map(([field, diff]) => {
      if (diff && typeof diff === 'object' && 'old' in diff && 'new' in diff) {
        return `changed ${field} from "${diff.old ?? 'none'}" to "${diff.new ?? 'none'}"`
      }
      return `updated ${field}`
    })
    .join(', ')
}
</script>

<template>
  <UModal
    v-model:open="isOpen"
    :title="task?.title || 'Task Details'"
    :ui="{ content: 'sm:max-w-2xl' }"
  >
    <template #body>
      <div v-if="loading" class="py-8 text-center text-sm text-gray-500">
        Loading task details...
      </div>

      <div v-else-if="task" class="space-y-6">
        <!-- Description & Tags -->
        <div class="space-y-2">
          <div class="flex items-center gap-2">
            <TaskStatusBadge :status="task.status" />
            <UBadge
              v-for="tag in task.tags"
              :key="tag.id"
              :color="tag.color"
              variant="subtle"
              size="xs"
            >
              {{ tag.name }}
            </UBadge>
            <span v-if="saving" class="text-xs text-gray-400 ml-auto">Saving...</span>
          </div>

          <p class="text-sm text-gray-600 dark:text-gray-300">
            {{ task.description || 'No description provided.' }}
          </p>
        </div>

        <!-- Quick Update Controls -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-3 rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
          <UFormField label="Status">
            <USelect
              :model-value="task.status"
              :items="statusOptions"
              class="w-full"
              @update:model-value="(val) => updateField({ status: val })"
            />
          </UFormField>

          <UFormField label="Priority">
            <USelect
              :model-value="task.priority"
              :items="priorityOptions"
              class="w-full"
              @update:model-value="(val) => updateField({ priority: val })"
            />
          </UFormField>

          <UFormField label="Assignee">
            <USelect
              :model-value="task.assignee?.id ?? null"
              :items="users"
              placeholder="Unassigned"
              class="w-full"
              @update:model-value="(val) => updateField({ assignee_id: val })"
            />
          </UFormField>
        </div>

        <!-- Comments Section -->
        <div class="space-y-3">
          <h3 class="font-semibold text-sm">Comments ({{ task.comments?.length || 0 }})</h3>

          <div v-if="task.comments?.length" class="space-y-2 max-h-48 overflow-y-auto pr-1">
            <div
              v-for="comment in task.comments"
              :key="comment.id"
              class="p-3 rounded-lg border border-gray-200 dark:border-gray-800 text-sm"
            >
              <div class="flex items-center justify-between text-xs text-gray-500 mb-1">
                <span class="font-medium text-gray-800 dark:text-gray-200">{{ comment.user.name }}</span>
                <span>{{ comment.created_at }}</span>
              </div>
              <p>{{ comment.body }}</p>
            </div>
          </div>
          <p v-else class="text-xs text-gray-500">No comments yet.</p>

          <form class="flex gap-2 items-start" @submit.prevent="addComment">
            <UFormField :error="commentError" class="flex-1">
              <UInput
                v-model="commentBody"
                placeholder="Write a comment..."
                class="w-full"
              />
            </UFormField>
            <UButton type="submit" :loading="postingComment" size="md">
              Post
            </UButton>
          </form>
        </div>

        <!-- PostgreSQL JSONB Activity Audit Timeline -->
        <div class="space-y-2 border-t border-gray-200 dark:border-gray-800 pt-4">
          <h3 class="font-semibold text-sm">Activity Log (PostgreSQL JSONB)</h3>

          <div v-if="task.activity_logs?.length" class="space-y-1.5 max-h-40 overflow-y-auto">
            <div
              v-for="log in task.activity_logs"
              :key="log.id"
              class="text-xs text-gray-500 flex items-baseline justify-between gap-2"
            >
              <span>
                <strong class="text-gray-700 dark:text-gray-300">
                  {{ log.user?.name || 'System' }}
                </strong>
                {{ formatActivityChanges(log) }}
              </span>
              <span class="shrink-0 text-[11px]">{{ log.created_at }}</span>
            </div>
          </div>
          <p v-else class="text-xs text-gray-500">No activity recorded yet.</p>
        </div>

        <!-- Delete Footer -->
        <div class="flex justify-between items-center border-t border-gray-200 dark:border-gray-800 pt-4">
          <UButton
            color="error"
            variant="ghost"
            icon="i-lucide-trash-2"
            :loading="deleting"
            @click="deleteTask"
          >
            Delete Task
          </UButton>
          <UButton color="neutral" variant="outline" @click="isOpen = false">
            Close
          </UButton>
        </div>
      </div>
    </template>
  </UModal>
</template>
