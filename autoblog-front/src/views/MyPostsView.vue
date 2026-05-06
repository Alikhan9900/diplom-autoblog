<template>
  <div>
    <h1 class="page-title">Мої пости</h1>

    <div v-if="loading" class="message">Завантаження...</div>
    <div v-else-if="error" class="message message-error">{{ error }}</div>
    <div v-else-if="posts.length === 0" class="message">
      У тебе поки немає постів.
    </div>

    <div v-else class="posts-grid">
      <div v-for="post in posts" :key="post.id" class="post-box">
        <PostCard :post="post" />

        <div class="actions">
          <router-link
              :to="{ name: 'edit-post', params: { id: post.id } }"
              class="btn action-link"
          >
            Редагувати
          </router-link>

          <button @click="deletePost(post.id)" class="btn btn-danger">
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
import { useNotifications } from '../composables/notifications'

const posts = ref([])
const loading = ref(true)
const error = ref('')
const { notifyError, notifySuccess } = useNotifications()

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
  } catch {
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
    notifySuccess('Пост видалено.')
  } catch (err) {
    notifyError(err.response?.data?.message || 'Не вдалося видалити пост.')
  }
}

onMounted(() => {
  fetchMyPosts()
})
</script>

<style scoped>
.posts-grid {
  display: grid;
  gap: 22px;
}

.post-box {
  display: grid;
  gap: 12px;
}

.actions {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
}

.action-link {
  display: inline-flex;
  align-items: center;
  justify-content: center;
}
</style>