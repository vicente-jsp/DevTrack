<script setup>
import { reactive } from 'vue'
import { useRouter, RouterLink } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const router = useRouter()
const auth = useAuthStore()
auth.resetErrors()

const form = reactive({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
})

async function handleRegister() {
  const success = await auth.register(form)
  if (success) {
    router.push('/')
  }
}
</script>

<template>
  <div class="min-h-screen flex items-center justify-center p-4">
    <UCard class="w-full max-w-md">
      <template #header>
        <h1 class="text-xl font-bold">Create a DevTrack Account</h1>
        <p class="text-sm text-gray-500 mt-1">Start tracking your team's tasks</p>
      </template>

      <form class="space-y-4" @submit.prevent="handleRegister">
        <UAlert
          v-if="auth.errorMessage"
          color="error"
          variant="subtle"
          :title="auth.errorMessage"
        />

        <UFormField label="Full Name" :error="auth.errors.name?.[0]" required>
          <UInput v-model="form.name" placeholder="Jane Doe" class="w-full" />
        </UFormField>

        <UFormField label="Email" :error="auth.errors.email?.[0]" required>
          <UInput v-model="form.email" type="email" placeholder="jane@example.com" class="w-full" />
        </UFormField>

        <UFormField label="Password" :error="auth.errors.password?.[0]" required>
          <UInput v-model="form.password" type="password" placeholder="Min. 8 characters" class="w-full" />
        </UFormField>

        <UFormField label="Confirm Password" required>
          <UInput
            v-model="form.password_confirmation"
            type="password"
            placeholder="Repeat password"
            class="w-full"
          />
        </UFormField>

        <UButton type="submit" :loading="auth.loading" block>
          Create Account
        </UButton>
      </form>

      <template #footer>
        <p class="text-sm text-center text-gray-500">
          Already have an account?
          <RouterLink to="/login" class="text-primary font-medium hover:underline">
            Sign in
          </RouterLink>
        </p>
      </template>
    </UCard>
  </div>
</template>
