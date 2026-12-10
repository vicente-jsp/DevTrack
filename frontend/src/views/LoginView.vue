<script setup>
import { reactive } from 'vue'
import { useRouter, RouterLink } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const router = useRouter()
const auth = useAuthStore()
auth.resetErrors()

const form = reactive({
  email: '',
  password: '',
})

async function handleLogin() {
  const success = await auth.login(form)
  if (success) {
    router.push('/')
  }
}

async function loginAsDemo() {
  form.email = 'demo@devtrack.test'
  form.password = 'password'
  await handleLogin()
}
</script>

<template>
  <div class="min-h-screen flex items-center justify-center p-4">
    <UCard class="w-full max-w-md">
      <template #header>
        <h1 class="text-xl font-bold">Sign in to DevTrack</h1>
        <p class="text-sm text-gray-500 mt-1">Manage your projects and issues</p>
      </template>

      <form class="space-y-4" @submit.prevent="handleLogin">
        <UAlert
          v-if="auth.errorMessage"
          color="error"
          variant="subtle"
          :title="auth.errorMessage"
        />

        <UFormField label="Email" :error="auth.errors.email?.[0]" required>
          <UInput
            v-model="form.email"
            type="email"
            placeholder="demo@devtrack.test"
            class="w-full"
          />
        </UFormField>

        <UFormField label="Password" :error="auth.errors.password?.[0]" required>
          <UInput
            v-model="form.password"
            type="password"
            placeholder="••••••••"
            class="w-full"
          />
        </UFormField>

        <UButton type="submit" :loading="auth.loading" block>
          Sign In
        </UButton>

        <UButton
          type="button"
          color="neutral"
          variant="outline"
          :loading="auth.loading"
          block
          @click="loginAsDemo"
        >
          Quick Login as Demo Developer
        </UButton>
      </form>

      <template #footer>
        <p class="text-sm text-center text-gray-500">
          Don't have an account?
          <RouterLink to="/register" class="text-primary font-medium hover:underline">
            Create one
          </RouterLink>
        </p>
      </template>
    </UCard>
  </div>
</template>
