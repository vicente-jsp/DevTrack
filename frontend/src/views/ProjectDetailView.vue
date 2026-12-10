<script setup>
import { ref, reactive, watch, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '@/services/api'
import TaskStatusBadge from '@/components/TaskStatusBadge.vue'
import TaskFormModal from '@/components/TaskFormModal.vue'
import TaskDetailModal from '@/components/TaskDetailModal.vue'

const route = useRoute()
const router = useRouter()
const projectId = route.params.id

const project = ref(null)
const tasks = ref([])
const meta = ref({ current_page: 1, last_page: 1, total: 0 })
const loading = ref(true)
const showCreateModal = ref(false)
const showDetailModal = ref(false)
const selectedTaskId = ref(null)

const filters = reactive({
  search: '',
  status: 'all',
  priority: 'all',
  page: 1,
})

const statusFilterItems = [
  { label: 'All Statuses', value: 'all' },
  { label: 'To Do', value: 'todo' },
  { label: 'In Progress', value: 'in_progress' },
  { label: 'Done', value: 'done' },
]

const priorityFilterItems = [
  { label: 'All Priorities', value: 'all' },
  { label: 'Low', value: 'low' },
  { label: 'Medium', value: 'medium' },
  { label: 'High', value: 'high' },
]

const priorityColor = {
  low: 'neutral',
  medium: 'warning',
  high: 'error',
}

async function fetchProject() {
  const { data } = await api.get(`/projects/${projectId}`)
  project.value = data.data
}

async function fetchTasks() {
  loading.value = true
  try {
    const params = { page: filters.page }
    if (filters.search.trim()) params.search = filters.search.trim()
    if (filters.status !== 'all') params.status = filters.status
    if (filters.priority !== 'all') params.priority = filters.priority

    const { data } = await api.get(`/projects/${projectId}/tasks`, { params })
    tasks.value = data.data
    meta.value = data.meta
  } finally {
    loading.value = false
  }
}

let searchTimer = null
watch(
  () => filters.search,
  () => {
    clearTimeout(searchTimer)
    searchTimer = setTimeout(() => {
      filters.page = 1
      fetchTasks()
    }, 300)
  },
)

watch(
  () => [filters.status, filters.priority],
  () => {
    filters.page = 1
    fetchTasks()
  },
)

function changePage(newPage) {
  filters.page = newPage
  fetchTasks()
}

function openTaskDetail(taskId) {
  selectedTaskId.value = taskId
  showDetailModal.value = true
}

function onTaskCreated(newTask) {
  tasks.value.unshift(newTask)
  meta.value.total += 1
}

function onTaskUpdated(updatedTask) {
  const index = tasks.value.findIndex((t) => t.id === updatedTask.id)
  if (index !== -1) {
    tasks.value[index] = updatedTask
  }
}

function onTaskDeleted(deletedId) {
  tasks.value = tasks.value.filter((t) => t.id !== deletedId)
  meta.value.total = Math.max(0, meta.value.total - 1)
}

onMounted(async () => {
  await Promise.all([fetchProject(), fetchTasks()])
})
</script>

<template>
  <UContainer class="py-10 space-y-6">
    <!-- Top Bar -->
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-gray-200 dark:border-gray-800 pb-4">
      <div class="flex items-center gap-3">
        <UButton icon="i-lucide-arrow-left" color="neutral" variant="ghost" @click="router.push('/')" />
        <div>
          <h1 class="text-2xl font-bold">{{ project?.name || 'Loading...' }}</h1>
          <p class="text-sm text-gray-500">{{ project?.description }}</p>
        </div>
      </div>

      <UButton icon="i-lucide-plus" @click="showCreateModal = true">
        New Task
      </UButton>
    </div>

    <!-- Search & Filters -->
    <div class="flex flex-wrap items-center gap-3">
      <UInput
        v-model="filters.search"
        icon="i-lucide-search"
        placeholder="Search tasks (ILIKE)..."
        class="w-full sm:w-64"
      />
      <USelect v-model="filters.status" :items="statusFilterItems" class="w-40" />
      <USelect v-model="filters.priority" :items="priorityFilterItems" class="w-40" />
    </div>

    <!-- Task List -->
    <div v-if="loading" class="text-sm text-gray-500">Loading tasks...</div>

    <UCard v-else-if="tasks.length === 0" class="text-center py-8">
      <p class="text-gray-500">No tasks match your filters.</p>
    </UCard>

    <div v-else class="grid gap-3">
      <UCard
        v-for="task in tasks"
        :key="task.id"
        class="cursor-pointer hover:ring-2 hover:ring-primary/50 transition"
        @click="openTaskDetail(task.id)"
      >
        <div class="flex flex-wrap items-start justify-between gap-4">
          <div class="space-y-2">
            <h3 class="font-semibold text-base">{{ task.title }}</h3>
            <p v-if="task.description" class="text-sm text-gray-500">
              {{ task.description }}
            </p>
            <div class="flex flex-wrap items-center gap-2 text-xs text-gray-500">
              <span v-if="task.assignee">Assignee: {{ task.assignee.name }}</span>
              <span v-if="task.due_date">• Due: {{ task.due_date }}</span>
              <UBadge
                v-for="tag in task.tags"
                :key="tag.id"
                :color="tag.color"
                variant="subtle"
                size="xs"
              >
                {{ tag.name }}
              </UBadge>
            </div>
          </div>

          <div class="flex items-center gap-2">
            <UBadge :color="priorityColor[task.priority]" variant="outline" class="capitalize">
              {{ task.priority }}
            </UBadge>
            <TaskStatusBadge :status="task.status" />
          </div>
        </div>
      </UCard>
    </div>

    <!-- Pagination -->
    <div v-if="meta.last_page > 1" class="flex items-center justify-between pt-2">
      <span class="text-sm text-gray-500">
        Page {{ meta.current_page }} of {{ meta.last_page }} ({{ meta.total }} tasks)
      </span>
      <div class="flex gap-2">
        <UButton
          color="neutral"
          variant="outline"
          size="sm"
          :disabled="meta.current_page <= 1"
          @click="changePage(meta.current_page - 1)"
        >
          Previous
        </UButton>
        <UButton
          color="neutral"
          variant="outline"
          size="sm"
          :disabled="meta.current_page >= meta.last_page"
          @click="changePage(meta.current_page + 1)"
        >
          Next
        </UButton>
      </div>
    </div>

    <!-- Modals -->
    <TaskFormModal
      v-model:open="showCreateModal"
      :project-id="projectId"
      @created="onTaskCreated"
    />

    <TaskDetailModal
      v-model:open="showDetailModal"
      :task-id="selectedTaskId"
      @updated="onTaskUpdated"
      @deleted="onTaskDeleted"
    />
  </UContainer>
</template>
