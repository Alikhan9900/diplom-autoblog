<template>
  <div class="profile-page">
    <h1>Мій профіль</h1>

    <div v-if="loading">Завантаження...</div>
    <div v-else-if="error" class="error">{{ error }}</div>

    <div v-else-if="user" class="profile-card">
      <p><strong>Ім’я:</strong> {{ user.name }}</p>
      <p><strong>Email:</strong> {{ user.email }}</p>
      <p><strong>Ролі:</strong> {{ user.roles.join(', ') }}</p>
      <p><strong>Кількість постів:</strong> {{ user.postsCount }}</p>
      <p><strong>Кількість коментарів:</strong> {{ user.commentsCount }}</p>
      <p><strong>Кількість лайків:</strong> {{ user.likesCount }}</p>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import api from '../api/axios'

const user = ref(null)
const loading = ref(true)
const error = ref('')

async function fetchProfile() {
  try {
    const response = await api.get('/me')
    user.value = response.data
  } catch (err) {
    error.value = err.response?.data?.message || 'Не вдалося завантажити профіль.'
  } finally {
    loading.value = false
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
}

.profile-card {
  background: white;
  padding: 24px;
  border-radius: 10px;
}

.error {
  color: red;
}
</style>