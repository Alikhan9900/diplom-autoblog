<template>
  <div>
    <h1>Усі пости</h1>

    <CategoryFilter
        v-if="categories.length"
        v-model="selectedCategory"
        :categories="categories"
    />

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
import { onMounted, ref, watch } from 'vue'
import api from '../api/axios'
import PostCard from '../components/PostCard.vue'
import CategoryFilter from '../components/CategoryFilter.vue'

const posts = ref([])
const categories = ref([])
const selectedCategory = ref('')
const loading = ref(true)
const error = ref('')

async function fetchPosts() {
  loading.value = true
  error.value = ''

  try {
    const url = selectedCategory.value
        ? `/posts?category_id=${selectedCategory.value}`
        : '/posts'

    const response = await api.get(url)
    posts.value = response.data
  } catch (err) {
    error.value = 'Не вдалося завантажити пости.'
  } finally {
    loading.value = false
  }
}

async function fetchCategories() {
  try {
    const response = await api.get('/categories')
    categories.value = response.data
  } catch (err) {
    console.log('Не вдалося завантажити категорії')
  }
}

watch(selectedCategory, () => {
  fetchPosts()
})

onMounted(async () => {
  await fetchCategories()
  await fetchPosts()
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