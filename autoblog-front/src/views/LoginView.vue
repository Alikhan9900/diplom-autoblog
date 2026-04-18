<template>
  <div class="form-page">
    <h1>Логін</h1>

    <form class="form" @submit.prevent="login">
      <input v-model="form.email" type="email" placeholder="Email" />
      <input v-model="form.password" type="password" placeholder="Пароль" />

      <button type="submit" :disabled="loading">
        {{ loading ? 'Вхід...' : 'Увійти' }}
      </button>
    </form>

    <p v-if="error" class="error">{{ error }}</p>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import api from '../api/axios'
import { useAuth } from '../composables/auth'

const router = useRouter()
const { setToken, setUser } = useAuth()

const loading = ref(false)
const error = ref('')

const form = reactive({
  email: '',
  password: ''
})

async function login() {
  error.value = ''
  loading.value = true

  try {
    const response = await api.post('/login_check', {
      email: form.email,
      password: form.password
    })

    setToken(response.data.token)

    const meResponse = await api.get('/me')
    setUser(meResponse.data)

    router.push('/')
  } catch (err) {
    error.value = err.response?.data?.message || 'Невірний email або пароль.'
  } finally {
    loading.value = false
  }
}
</script>

<style scoped>
.form-page {
  max-width: 400px;
  margin: 0 auto;
  background: white;
  padding: 24px;
  border-radius: 10px;
}

.form {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

input {
  padding: 12px;
  border: 1px solid #ccc;
  border-radius: 6px;
}

button {
  background: #2563eb;
  color: white;
  border: none;
  padding: 12px;
  border-radius: 6px;
}

.error {
  color: red;
  margin-top: 12px;
}
</style>