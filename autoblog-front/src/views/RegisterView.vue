<template>
  <div class="card form-card auth-card">
    <div class="auth-head">
      <h1 class="page-title">Реєстрація</h1>
      <p class="auth-subtitle">
        Створи акаунт, щоб публікувати власні огляди авто та взаємодіяти з контентом.
      </p>
    </div>

    <form class="form" @submit.prevent="register">
      <input
          v-model="form.name"
          type="text"
          placeholder="Ім’я"
          class="input"
      />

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

      <button type="submit" :disabled="loading" class="btn btn-success">
        {{ loading ? 'Реєстрація...' : 'Зареєструватися' }}
      </button>
    </form>

    <div v-if="successMessage" class="message message-success">
      {{ successMessage }}
    </div>

    <div v-if="error" class="message message-error">
      {{ error }}
    </div>

    <p class="bottom-text">
      Уже є акаунт?
      <router-link to="/login" class="inline-link">Увійти</router-link>
    </p>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue'
import api from '../api/axios'
import { useComparison } from '../composables/comparison'

const loading = ref(false)
const error = ref('')
const successMessage = ref('')
const { refreshComparison } = useComparison()

const form = reactive({
  name: '',
  email: '',
  password: ''
})

async function register() {
  error.value = ''
  successMessage.value = ''
  loading.value = true

  try {
    const response = await api.post('/register', {
      name: form.name,
      email: form.email,
      password: form.password
    })

    successMessage.value = response.data.message
    form.name = ''
    form.email = ''
    form.password = ''
  } catch (err) {
    if (err.response?.data?.errors) {
      const errors = err.response.data.errors
      let messages = []

      Object.values(errors).forEach((fieldErrors) => {
        messages = messages.concat(fieldErrors)
      })

      error.value = messages.join(' ')
    } else {
      error.value = err.response?.data?.message || 'Помилка реєстрації.'
    }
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