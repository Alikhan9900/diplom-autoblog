<template>
  <div class="profile-page">
    <h1>Мій профіль</h1>

    <div v-if="loading">Завантаження...</div>
    <div v-else-if="error" class="error">{{ error }}</div>

    <div v-else-if="profile" class="profile-card">
      <p><strong>Ім’я:</strong> {{ profile.name }}</p>
      <p><strong>Email:</strong> {{ profile.email }}</p>
      <p><strong>Ролі:</strong> {{ profile.roles.join(', ') }}</p>
      <p><strong>Кількість постів:</strong> {{ profile.postsCount }}</p>
      <p><strong>Кількість коментарів:</strong> {{ profile.commentsCount }}</p>
      <p><strong>Кількість лайків:</strong> {{ profile.likesCount }}</p>
    </div>

    <div v-if="profile" class="profile-card">
      <h2>Редагувати профіль</h2>

      <form class="form" @submit.prevent="updateProfile">
        <input v-model="profileForm.name" type="text" placeholder="Ім’я" />
        <input v-model="profileForm.email" type="email" placeholder="Email" />

        <button type="submit" :disabled="updateLoading">
          {{ updateLoading ? 'Оновлення...' : 'Оновити профіль' }}
        </button>
      </form>

      <p v-if="successMessage" class="success">{{ successMessage }}</p>
      <p v-if="updateError" class="error">{{ updateError }}</p>
    </div>

    <div v-if="profile" class="profile-card">
      <h2>Змінити пароль</h2>

      <form class="form" @submit.prevent="changePassword">
        <input
            v-model="passwordForm.current_password"
            type="password"
            placeholder="Поточний пароль"
        />

        <input
            v-model="passwordForm.new_password"
            type="password"
            placeholder="Новий пароль"
        />

        <input
            v-model="passwordForm.confirm_password"
            type="password"
            placeholder="Підтверди новий пароль"
        />

        <button type="submit" :disabled="passwordLoading">
          {{ passwordLoading ? 'Збереження...' : 'Змінити пароль' }}
        </button>
      </form>

      <p v-if="passwordSuccessMessage" class="success">{{ passwordSuccessMessage }}</p>
      <p v-if="passwordError" class="error">{{ passwordError }}</p>
    </div>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import api from '../api/axios'
import { useAuth } from '../composables/auth'

const profile = ref(null)
const loading = ref(true)
const error = ref('')

const updateError = ref('')
const successMessage = ref('')
const updateLoading = ref(false)

const passwordError = ref('')
const passwordSuccessMessage = ref('')
const passwordLoading = ref(false)

const profileForm = reactive({
  name: '',
  email: ''
})

const passwordForm = reactive({
  current_password: '',
  new_password: '',
  confirm_password: ''
})

const { setUser } = useAuth()

async function fetchProfile() {
  try {
    const response = await api.get('/me')
    profile.value = response.data
    setUser(response.data)

    profileForm.name = response.data.name
    profileForm.email = response.data.email
  } catch (err) {
    error.value = err.response?.data?.message || 'Не вдалося завантажити профіль.'
  } finally {
    loading.value = false
  }
}

async function updateProfile() {
  updateError.value = ''
  successMessage.value = ''
  updateLoading.value = true

  try {
    const response = await api.put('/me', {
      name: profileForm.name,
      email: profileForm.email
    })

    profile.value = response.data.user
    setUser(response.data.user)
    successMessage.value = response.data.message
  } catch (err) {
    if (err.response?.data?.errors) {
      const errors = err.response.data.errors
      let messages = []

      Object.values(errors).forEach((fieldErrors) => {
        messages = messages.concat(fieldErrors)
      })

      updateError.value = messages.join(' ')
    } else {
      updateError.value = err.response?.data?.message || 'Не вдалося оновити профіль.'
    }
  } finally {
    updateLoading.value = false
  }
}

async function changePassword() {
  passwordError.value = ''
  passwordSuccessMessage.value = ''
  passwordLoading.value = true

  try {
    const response = await api.put('/me/password', {
      current_password: passwordForm.current_password,
      new_password: passwordForm.new_password,
      confirm_password: passwordForm.confirm_password
    })

    passwordSuccessMessage.value = response.data.message
    passwordForm.current_password = ''
    passwordForm.new_password = ''
    passwordForm.confirm_password = ''
  } catch (err) {
    if (err.response?.data?.errors) {
      const errors = err.response.data.errors
      let messages = []

      Object.values(errors).forEach((fieldErrors) => {
        messages = messages.concat(fieldErrors)
      })

      passwordError.value = messages.join(' ')
    } else {
      passwordError.value = err.response?.data?.message || 'Не вдалося змінити пароль.'
    }
  } finally {
    passwordLoading.value = false
  }
}

onMounted(() => {
  fetchProfile()
})
</script>

<style scoped>
.profile-page {
  max-width: 700px;
  margin: 0 auto;
  display: grid;
  gap: 20px;
}

.profile-card {
  background: white;
  padding: 24px;
  border-radius: 10px;
}

.form {
  display: flex;
  flex-direction: column;
  gap: 12px;
  margin-top: 16px;
}

input {
  padding: 12px;
  border-radius: 6px;
  border: 1px solid #ccc;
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
}

.success {
  color: green;
}
</style>