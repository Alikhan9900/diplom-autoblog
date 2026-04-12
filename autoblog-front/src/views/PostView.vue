<template>
  <div v-if="loading">Завантаження...</div>
  <div v-else-if="error" class="error">{{ error }}</div>
  <div v-else-if="post" class="post-page">
    <h1>{{ post.title }}</h1>

    <p class="meta">
      Автор: {{ post.author?.name }} |
      Категорія: {{ post.category?.name }} |
      Лайки: {{ post.likesCount }}
    </p>

    <p class="content">{{ post.content }}</p>

    <div class="actions" v-if="isLoggedIn">
      <button v-if="!post.likedByCurrentUser" @click="likePost">
        Лайкнути
      </button>

      <button v-else @click="unlikePost" class="danger">
        Прибрати лайк
      </button>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import api from '../api/axios'

const route = useRoute()

const post = ref(null)
const loading = ref(true)
const error = ref('')

const isLoggedIn = computed(() => !!localStorage.getItem('token'))

async function fetchPost() {
  try {
    const response = await api.get(`/posts/${route.params.id}`)
    post.value = response.data
  } catch (err) {
    error.value = 'Не вдалося завантажити пост.'
  } finally {
    loading.value = false
  }
}

async function likePost() {
  try {
    await api.post(`/posts/${route.params.id}/like`)
    await fetchPost()
  } catch (err) {
    alert(err.response?.data?.message || 'Не вдалося лайкнути пост.')
  }
}

async function unlikePost() {
  try {
    await api.delete(`/posts/${route.params.id}/like`)
    await fetchPost()
  } catch (err) {
    alert(err.response?.data?.message || 'Не вдалося прибрати лайк.')
  }
}

onMounted(() => {
  fetchPost()
})
</script>

<style scoped>
.post-page {
  background: white;
  padding: 24px;
  border-radius: 10px;
}

.meta {
  color: #666;
  margin-bottom: 16px;
}

.content {
  line-height: 1.7;
  margin-bottom: 20px;
}

.actions {
  display: flex;
  gap: 12px;
}

button {
  background: #2563eb;
  color: white;
  border: none;
  padding: 10px 14px;
  border-radius: 6px;
}

.danger {
  background: #dc2626;
}

.error {
  color: red;
}
</style>