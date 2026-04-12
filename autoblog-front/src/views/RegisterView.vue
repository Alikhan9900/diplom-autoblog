<template>
  <div class="form-page">
    <h1>Реєстрація</h1>

    <form class="form" @submit.prevent="register">
      <input v-model="form.name" type="text" placeholder="Ім’я" />
      <input v-model="form.email" type="email" placeholder="Email" />
      <input v-model="form.password" type="password" placeholder="Пароль" />

      <button type="submit" :disabled="loading">
        {{ loading ? 'Реєстрація...' : 'Зареєструватися' }}
      </button>
    </form>

    <p v-if="successMessage" class="success">{{ successMessage }}</p>
    <p v-if="error" class="error">{{ error }}</p>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue'
import api from '../api/axios'

const loading = ref(false)
const error = ref('')
const successMessage = ref('')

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
  background: #16a34a;
  color: white;
  border: none;
  padding: 12px;
  border-radius: 6px;
}

.error {
  color: red;
  margin-top: 12px;
}

.success {
  color: green;
  margin-top: 12px;
}
</style>