import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '@/services/api'

export const useAuthStore = defineStore('auth', () => {
  const user = ref(JSON.parse(localStorage.getItem('user') || 'null'))
  const token = ref(localStorage.getItem('token') || null)
  const loading = ref(false)
  const errors = ref({})
  const errorMessage = ref('')

  const isAuthenticated = computed(() => Boolean(token.value))

  function setAuth(userData, authToken) {
    user.value = userData
    token.value = authToken
    localStorage.setItem('user', JSON.stringify(userData))
    localStorage.setItem('token', authToken)
  }

  function clearAuth() {
    user.value = null
    token.value = null
    localStorage.removeItem('user')
    localStorage.removeItem('token')
  }

  function resetErrors() {
    errors.value = {}
    errorMessage.value = ''
  }

  async function login(credentials) {
    loading.value = true
    resetErrors()
    try {
      const { data } = await api.post('/login', credentials)
      setAuth(data.user, data.token)
      return true
    } catch (err) {
      if (err.response?.status === 422) {
        errors.value = err.response.data.errors || {}
        errorMessage.value = err.response.data.message || 'Validation failed.'
      } else {
        errorMessage.value = 'Unable to connect to the server.'
      }
      return false
    } finally {
      loading.value = false
    }
  }

  async function register(payload) {
    loading.value = true
    resetErrors()
    try {
      const { data } = await api.post('/register', payload)
      setAuth(data.user, data.token)
      return true
    } catch (err) {
      if (err.response?.status === 422) {
        errors.value = err.response.data.errors || {}
        errorMessage.value = err.response.data.message || 'Please check your input.'
      } else {
        errorMessage.value = 'Registration failed. Please try again.'
      }
      return false
    } finally {
      loading.value = false
    }
  }

  async function logout() {
    try {
      if (token.value) {
        await api.post('/logout')
      }
    } finally {
      clearAuth()
    }
  }

  return {
    user,
    token,
    loading,
    errors,
    errorMessage,
    isAuthenticated,
    login,
    register,
    logout,
    resetErrors,
  }
})
