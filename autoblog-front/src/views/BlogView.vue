<template>
  <div>
    <div class="blog-head">
      <div>
        <h1 class="page-title">Автоблог</h1>
        <p class="meta-text">
          Новини, огляди, поради та автомобільний контент для користувачів платформи.
        </p>
      </div>

      <router-link
          v-if="isAuthenticated"
          to="/create-post"
          class="btn"
      >
        Створити пост
      </router-link>
    </div>

    <div class="top-panel card">
      <div class="top-panel-inner">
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
      </div>
    </div>

    <div v-if="loading" class="message">Завантаження...</div>

    <div v-else-if="error" class="message message-error">
      {{ error }}
    </div>

    <EmptyState
        v-else-if="posts.length === 0"
        icon="📝"
        title="Пости не знайдено"
        description="Спробуйте змінити пошуковий запит, очистити фільтри або обрати іншу категорію."
        button-text="Очистити фільтри"
        @action="resetBlogFilters"
    />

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
import { useAuth } from '../composables/auth'
import EmptyState from '../components/EmptyState.vue'

const { isAuthenticated } = useAuth()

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
  } catch {
    error.value = 'Не вдалося завантажити пости.'
  } finally {
    loading.value = false
  }
}

function resetBlogFilters() {
  search.value = ''
  selectedCategory.value = ''
  sort.value = 'newest'
  pagination.value.page = 1
  fetchPosts()
}

async function fetchCategories() {
  try {
    const response = await api.get('/categories')
    categories.value = response.data
  } catch {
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
.blog-head {
  display: flex;
  justify-content: space-between;
  gap: 18px;
  align-items: flex-start;
  margin-bottom: 22px;
}

.blog-head p {
  margin-top: -10px;
}

.top-panel {
  margin-bottom: 22px;
}

.top-panel-inner {
  padding: 18px;
}

.posts-grid {
  display: grid;
  gap: 22px;
  grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
}

@media (max-width: 768px) {
  .blog-head {
    flex-direction: column;
  }
}
</style>