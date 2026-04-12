<template>
  <div>
    <h1>Усі пости</h1>

    <div v-if="loading">Завантаження...</div>
    <div v-else-if="error" class="error">{{ error }}</div>
    <div v-else-if="posts.length === 0">Постів поки немає.</div>

    <div v-else class="posts-grid">
      <PostCard
          v-for="post in posts"
          :key="post.id"
          :post="post"
      />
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

async function fetchPosts() {
  try {
    const response = await api.get('/posts')
    posts.value = response.data
  } catch (err) {
    error.value = 'Не вдалося завантажити пости.'
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  fetchPosts()
})
</script>

<style scoped>
.posts-grid {
  display: grid;
  gap: 20px;
}

.error {
  color: red;
}
</style>