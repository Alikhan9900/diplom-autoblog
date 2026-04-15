<template>
  <div>
    <h1>Усі пости</h1>

    <PostFilters
        :search="search"
        :sort="sort"
        @update:search="onSearchChange"
        @update:sort="onSortChange"
    />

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

    <Pagination
        :page="pagination.page"
        :pages="pagination.pages"
        @change="changePage"
    />
  </div>
</template>

<script setup>
import { onMounted, ref, watch } from 'vue'
import api from '../api/axios'
import PostCard from '../components/PostCard.vue'
import CategoryFilter from '../components/CategoryFilter.vue'
import PostFilters from '../components/PostFilters.vue'
import Pagination from '../components/Pagination.vue'

const posts = ref([])
const categories = ref([])
const selectedCategory = ref('')
const search = ref('')
const sort = ref('newest')
const loading = ref(true)
const error = ref('')
const pagination = ref({
  total: 0,
  page: 1,
  limit: 6,
  pages: 1
})

let searchTimeout = null

async function fetchPosts() {
  loading.value = true
  error.value = ''

  try {
    const params = new URLSearchParams()

    if (selectedCategory.value) {
      params.append('category_id', selectedCategory.value)
    }

    if (search.value.trim()) {
      params.append('search', search.value.trim())
    }

    if (sort.value) {
      params.append('sort', sort.value)
    }

    params.append('page', pagination.value.page)
    params.append('limit', pagination.value.limit)

    const response = await api.get(`/posts?${params.toString()}`)

    posts.value = response.data.items
    pagination.value = response.data.pagination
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

function changePage(newPage) {
  pagination.value.page = newPage
  fetchPosts()
}

function onSearchChange(value) {
  search.value = value
}

function onSortChange(value) {
  sort.value = value
}

watch(selectedCategory, () => {
  pagination.value.page = 1
  fetchPosts()
})

watch(sort, () => {
  pagination.value.page = 1
  fetchPosts()
})

watch(search, () => {
  pagination.value.page = 1

  if (searchTimeout) {
    clearTimeout(searchTimeout)
  }

  searchTimeout = setTimeout(() => {
    fetchPosts()
  }, 400)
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