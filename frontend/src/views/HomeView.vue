<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import api from '@/services/api'

const router = useRouter()
const auth = useAuthStore()

const projects = ref([])
const loading = ref(true)
const showCreateModal = ref(false)
const creating = ref(false)
const formErrors = ref({})

const form = reactive({
  name: '',
  description: '',
})

async function fetchProjects() {
  loading.value = true
  try {
    const { data } = await api.get('/projects')
    projects.value = data.data
  } finally {
    loading.value = false
  }
}

async function createProject() {
  creating.value = true
  formErrors.value = {}
  try {
    const { data } = await api.post('/projects', form)
    projects.value.unshift(data.data)
    form.name = ''
    form.description = ''
    showCreateModal.value = false
  } catch (err) {
    if (err.response?.status === 422) {
      formErrors.value = err.response.data.errors || {}
    }
  } finally {
    creating.value = false
  }
}

async function deleteProject(projectId) {
  if (!confirm('Delete this project and all its tasks?')) return
  await api.delete(`/projects/${projectId}`)
  projects.value = projects.value.filter((p) => p.id !== projectId)
}

async function handleLogout() {
  await auth.logout()
  router.push('/login')
}

onMounted(fetchProjects)
</script>

<template>
  <UContainer class="py-10 space-y-6">
    <!-- Top Header -->
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-gray-200 dark:border-gray-800 pb-4">
      <div>
        <h1 class="text-2xl font-bold">DevTrack — Projects</h1>
        <p class="text-sm text-gray-500">Signed in as {{ auth.user?.name }}</p>
      </div>
      <div class="flex items-center gap-2">
        <UButton icon="i-lucide-plus" @click="showCreateModal = true">
          New Project
        </UButton>
        <UButton color="neutral" variant="outline" icon="i-lucide-log-out" @click="handleLogout">
          Logout
        </UButton>
      </div>
    </div>

    <!-- Loading -->
    <div v-if="loading" class="text-sm text-gray-500">
      Loading projects...
    </div>

    <!-- Empty State -->
    <UCard v-else-if="projects.length === 0" class="text-center py-8">
      <p class="text-gray-500 mb-3">No projects yet. Create your first project to get started.</p>
      <UButton icon="i-lucide-plus" @click="showCreateModal = true">Create Project</UButton>
    </UCard>

    <!-- Projects Grid -->
    <div v-else class="grid gap-4 md:grid-cols-2">
      <UCard
        v-for="project in projects"
        :key="project.id"
        class="cursor-pointer hover:ring-2 hover:ring-primary/50 transition"
        @click="router.push(`/projects/${project.id}`)"
      >
        <div class="flex items-start justify-between gap-3">
          <div>
            <h2 class="font-semibold text-lg">{{ project.name }}</h2>
            <p class="text-sm text-gray-500 mt-1">
              {{ project.description || 'No description provided.' }}
            </p>
          </div>
          <div class="flex items-center gap-2 shrink-0">
            <UBadge color="primary" variant="subtle">
              {{ project.tasks_count ?? 0 }} tasks
            </UBadge>
            <UButton
              icon="i-lucide-trash-2"
              color="error"
              variant="ghost"
              size="xs"
              @click.stop="deleteProject(project.id)"
            />
          </div>
        </div>
      </UCard>
    </div>

    <!-- Create Project Modal -->
    <UModal v-model:open="showCreateModal" title="Create New Project">
      <template #body>
        <form class="space-y-4" @submit.prevent="createProject">
          <UFormField label="Project Name" :error="formErrors.name?.[0]" required>
            <UInput v-model="form.name" placeholder="e.g., E-Commerce API" class="w-full" />
          </UFormField>

          <UFormField label="Description" :error="formErrors.description?.[0]">
            <UTextarea v-model="form.description" placeholder="What is this project about?" class="w-full" />
          </UFormField>

          <div class="flex justify-end gap-2 pt-2">
            <UButton color="neutral" variant="ghost" @click="showCreateModal = false">
              Cancel
            </UButton>
            <UButton type="submit" :loading="creating">
              Create Project
            </UButton>
          </div>
        </form>
      </template>
    </UModal>
  </UContainer>
</template>
