<template>
  <div class="profile-page">
    <h1 class="page-title">Мій профіль</h1>

    <div v-if="loading" class="message">Завантаження...</div>
    <div v-else-if="error" class="message message-error">{{ error }}</div>

    <div v-else-if="profile" class="grid">
      <section class="card profile-card stats-card">
        <h2>Інформація</h2>

        <div class="stats-grid">
          <div class="stat-box">
            <span class="stat-label">Ім’я</span>
            <strong>{{ profile.name }}</strong>
          </div>

          <div class="stat-box">
            <span class="stat-label">Email</span>
            <strong>{{ profile.email }}</strong>
          </div>

          <div class="stat-box">
            <span class="stat-label">Ролі</span>
            <strong>{{ profile.roles.join(', ') }}</strong>
          </div>

          <div class="stat-box">
            <span class="stat-label">Постів</span>
            <strong>{{ profile.postsCount }}</strong>
          </div>

          <div class="stat-box">
            <span class="stat-label">Коментарів</span>
            <strong>{{ profile.commentsCount }}</strong>
          </div>

          <div class="stat-box">
            <span class="stat-label">Лайків</span>
            <strong>{{ profile.likesCount }}</strong>
          </div>
        </div>
      </section>

      <section class="card form-card profile-form-card">
        <h2>Редагувати профіль</h2>

        <form class="form" @submit.prevent="updateProfile">
          <input v-model="profileForm.name" type="text" placeholder="Ім’я" class="input" />
          <input v-model="profileForm.email" type="email" placeholder="Email" class="input" />

          <button type="submit" :disabled="updateLoading" class="btn">
            {{ updateLoading ? 'Оновлення...' : 'Оновити профіль' }}
          </button>
        </form>

        <div v-if="successMessage" class="message message-success">
          {{ successMessage }}
        </div>

        <div v-if="updateError" class="message message-error">
          {{ updateError }}
        </div>
      </section>

      <section class="card form-card profile-form-card">
        <h2>Змінити пароль</h2>

        <form class="form" @submit.prevent="changePassword">
          <input
              v-model="passwordForm.current_password"
              type="password"
              placeholder="Поточний пароль"
              class="input"
          />

          <input
              v-model="passwordForm.new_password"
              type="password"
              placeholder="Новий пароль"
              class="input"
          />

          <input
              v-model="passwordForm.confirm_password"
              type="password"
              placeholder="Підтверди новий пароль"
              class="input"
          />

          <button type="submit" :disabled="passwordLoading" class="btn">
            {{ passwordLoading ? 'Збереження...' : 'Змінити пароль' }}
          </button>
        </form>

        <div v-if="passwordSuccessMessage" class="message message-success">
          {{ passwordSuccessMessage }}
        </div>

        <div v-if="passwordError" class="message message-error">
          {{ passwordError }}
        </div>
      </section>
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
  max-width: 980px;
  margin: 0 auto;
}

.stats-card,
.profile-form-card {
  padding: 24px;
}

.stats-card h2,
.profile-form-card h2 {
  margin-top: 0;
  margin-bottom: 16px;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 14px;
}

.stat-box {
  background: #f9fafb;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  padding: 16px;
}

.stat-label {
  display: block;
  color: #6b7280;
  font-size: 13px;
  margin-bottom: 8px;
}
</style>