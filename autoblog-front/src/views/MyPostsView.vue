<template>
  <div>
    <h1>Мої пости</h1>

    <div v-if="loading">Завантаження...</div>
    <div v-else-if="error" class="error">{{ error }}</div>
    <div v-else-if="posts.length === 0">У тебе поки немає постів.</div>

    <div v-else class="posts-grid">
      <div v-for="post in posts" :key="post.id" class="post-box">
        <PostCard :post="post" />

        <div class="actions">
          <router-link
              :to="{ name: 'edit-post', params: { id: post.id } }"
              class="edit-btn"
          >
            Редагувати
          </router-link>

          <button @click="deletePost(post.id)" class="delete-btn">
            Видалити
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import api from '../api/axios'
import PostCard from '../components/PostCard.vue'

const posts = ref([])
const loading = ref(true)
const error = ref('')

async function fetchMyPosts() {
  loading.value = true
  error.value = ''

  try {
    const [profileResponse, postsResponse] = await Promise.all([
      api.get('/me'),
      api.get('/posts?limit=100')
    ])

    const myUserId = profileResponse.data.id

    posts.value = postsResponse.data.items.filter((post) => post.author?.id === myUserId)
  } catch (err) {
    error.value = 'Не вдалося завантажити твої пости.'
  } finally {
    loading.value = false
  }
}

async function deletePost(postId) {
  const confirmed = window.confirm('Ти впевнений, що хочеш видалити цей пост?')

  if (!confirmed) return

  try {
    await api.delete(`/posts/${postId}`)
    posts.value = posts.value.filter((post) => post.id !== postId)
  } catch (err) {
    alert(err.response?.data?.message || 'Не вдалося видалити пост.')
  }
}

onMounted(() => {
  fetchMyPosts()
})
</script>

<style scoped>
.posts-grid {
  display: grid;
  gap: 20px;
}

.post-box {
  display: grid;
  gap: 12px;
}

.actions {
  display: flex;
  gap: 12px;
}

.edit-btn {
  display: inline-block;
  background: #2563eb;
  color: white;
  padding: 10px 14px;
  border-radius: 6px;
}

.delete-btn {
  border: none;
  background: #dc2626;
  color: white;
  padding: 10px 14px;
  border-radius: 6px;
}

.error {
  color: red;
}
</style>