<template>
  <div class="card form-card auth-card">
    <div class="auth-head">
      <h1 class="page-title">Логін</h1>
      <p class="auth-subtitle">
        Увійди в акаунт, щоб створювати пости, коментувати та керувати профілем.
      </p>
    </div>

    <form class="form" @submit.prevent="login">
      <input
          v-model="form.email"
          type="email"
          placeholder="Email"
          class="input"
      />

      <input
          v-model="form.password"
          type="password"
          placeholder="Пароль"
          class="input"
      />

      <button type="submit" :disabled="loading" class="btn">
        {{ loading ? 'Вхід...' : 'Увійти' }}
      </button>
    </form>

    <div v-if="error" class="message message-error">
      {{ error }}
    </div>

    <p class="bottom-text">
      Ще немає акаунта?
      <router-link to="/register" class="inline-link">Зареєструватися</router-link>
    </p>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import api from '../api/axios'
import { useAuth } from '../composables/auth'
import { useComparison } from '../composables/comparison'

const router = useRouter()
const { setToken, setUser } = useAuth()

const { refreshComparison } = useComparison()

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
    refreshComparison()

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
.auth-card {
  max-width: 460px;
  margin: 30px auto 0;
}

.auth-head {
  margin-bottom: 18px;
}

.auth-subtitle {
  margin: -6px 0 0;
  color: #6b7280;
  line-height: 1.6;
}

.bottom-text {
  margin-top: 18px;
  color: #6b7280;
  text-align: center;
}

.inline-link {
  color: #2563eb;
  font-weight: 600;
}
</style>