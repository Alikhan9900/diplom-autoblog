<template>
  <div>
    <div class="page-head">
      <div>
        <h1 class="page-title">Керування постами</h1>

        <router-link to="/admin" class="admin-back-link">
          ← Назад в адмін-панель
        </router-link>
      </div>

      <router-link to="/create-post" class="btn">
        Створити пост
      </router-link>
    </div>

    <section class="card filters-card">
      <div class="filters-grid">
        <input
            v-model="search"
            class="input"
            placeholder="Пошук за назвою або текстом..."
        />

        <select v-model="selectedCategory" class="select">
          <option value="">Усі категорії</option>
          <option
              v-for="category in categories"
              :key="category.id"
              :value="category.id"
          >
            {{ category.name }}
          </option>
        </select>

        <select v-model="sort" class="select">
          <option value="newest">Спочатку нові</option>
          <option value="oldest">Спочатку старі</option>
        </select>

        <button class="btn reset-btn" @click="resetFilters">
          Очистити
        </button>
      </div>
    </section>

    <div v-if="loading" class="message">Завантаження...</div>

    <div v-else-if="error" class="message message-error">
      {{ error }}
    </div>

    <EmptyState
        v-else-if="posts.length === 0"
        icon="📰"
        title="Пости не знайдено"
        description="Спробуйте змінити пошук, обрати іншу категорію або створити новий пост."
        to="/create-post"
        button-text="Створити пост"
    />

    <div v-else class="posts-admin-list">
      <article
          v-for="post in posts"
          :key="post.id"
          class="card post-admin-card"
      >
        <div class="post-info">
          <h2>{{ post.title }}</h2>

          <p class="meta-text">
            Категорія: {{ post.category?.name || 'Без категорії' }}
            · Автор: {{ post.author?.name || post.author?.email || 'Невідомо' }}
          </p>

          <p class="meta-text">
            Створено: {{ formatDate(post.createdAt) }}
          </p>

          <p class="excerpt">
            {{ makeExcerpt(post.content) }}
          </p>
        </div>

        <div class="actions">
          <router-link
              :to="{ name: 'post', params: { id: post.id } }"
              class="btn"
          >
            Перегляд
          </router-link>

          <router-link
              :to="{ name: 'edit-post', params: { id: post.id } }"
              class="btn"
          >
            Редагувати
          </router-link>

          <button
              class="btn btn-danger"
              @click="deletePost(post.id)"
          >
            Видалити
          </button>
        </div>
      </article>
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
import Pagination from '../components/Pagination.vue'
import { useNotifications } from '../composables/notifications'
import EmptyState from '../components/EmptyState.vue'

const { notifySuccess, notifyError } = useNotifications()

const posts = ref([])
const categories = ref([])
const loading = ref(true)
const error = ref('')

const search = ref('')
const selectedCategory = ref('')
const sort = ref('newest')

const pagination = ref({
  total: 0,
  page: 1,
  limit: 8,
  pages: 1
})

let searchTimeout = null

function buildParams() {
  const params = new URLSearchParams()

  if (search.value.trim()) {
    params.append('search', search.value.trim())
  }

  if (selectedCategory.value) {
    params.append('category_id', selectedCategory.value)
  }

  if (sort.value) {
    params.append('sort', sort.value)
  }

  params.append('page', pagination.value.page)
  params.append('limit', pagination.value.limit)

  return params
}

async function fetchPosts() {
  loading.value = true
  error.value = ''

  try {
    const response = await api.get(`/posts?${buildParams().toString()}`)
    posts.value = response.data.items
    pagination.value = response.data.pagination
  } catch {
    error.value = 'Не вдалося завантажити пости.'
  } finally {
    loading.value = false
  }
}

async function fetchCategories() {
  try {
    const response = await api.get('/categories')
    categories.value = response.data
  } catch {
    notifyError('Не вдалося завантажити категорії.')
  }
}

function changePage(page) {
  pagination.value.page = page
  fetchPosts()
}

function resetFilters() {
  search.value = ''
  selectedCategory.value = ''
  sort.value = 'newest'
  pagination.value.page = 1
  fetchPosts()
}

async function deletePost(id) {
  const confirmed = window.confirm('Видалити цей пост?')

  if (!confirmed) {
    return
  }

  try {
    await api.delete(`/posts/${id}`)
    notifySuccess('Пост видалено.')
    await fetchPosts()
  } catch (err) {
    notifyError(err.response?.data?.message || 'Не вдалося видалити пост.')
  }
}

function makeExcerpt(text) {
  if (!text) return ''
  return text.length > 180 ? text.slice(0, 180) + '...' : text
}

function formatDate(date) {
  if (!date) return '—'
  return new Date(date).toLocaleString('uk-UA')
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
.page-head {
  display: flex;
  justify-content: space-between;
  gap: 18px;
  align-items: flex-start;
  margin-bottom: 20px;
}

.admin-back-link {
  color: #2563eb;
  font-weight: 600;
}

.filters-card {
  padding: 18px;
  margin-bottom: 22px;
}

.filters-grid {
  display: grid;
  grid-template-columns: 1.5fr 1fr 1fr auto;
  gap: 12px;
  align-items: center;
}

.reset-btn {
  background: #6b7280;
}

.posts-admin-list {
  display: grid;
  gap: 16px;
}

.post-admin-card {
  padding: 20px;
  display: grid;
  grid-template-columns: 1fr auto;
  gap: 20px;
  align-items: flex-start;
}

.post-info h2 {
  margin: 0 0 8px;
  font-size: 22px;
}

.excerpt {
  margin: 10px 0 0;
  color: #4b5563;
  line-height: 1.6;
}

.actions {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

@media (max-width: 900px) {
  .filters-grid {
    grid-template-columns: 1fr;
  }

  .post-admin-card {
    grid-template-columns: 1fr;
  }

  .page-head {
    flex-direction: column;
  }
}
</style>