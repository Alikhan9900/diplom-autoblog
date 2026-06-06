<template>
  <div>
    <div class="page-head">
      <div>
        <h1 class="page-title">Керування коментарями</h1>

        <router-link to="/admin" class="admin-back-link">
          ← Назад в адмін-панель
        </router-link>
      </div>
    </div>

    <section class="card filters-card">
      <div class="filters-grid">
        <input
            v-model="search"
            class="input"
            placeholder="Пошук по тексту, посту або email автора..."
        />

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
        v-else-if="comments.length === 0"
        icon="💬"
        title="Коментарі не знайдено"
        description="Коментарів поки немає або вони не відповідають параметрам пошуку."
    />

    <div v-else class="comments-list">
      <article
          v-for="comment in comments"
          :key="comment.id"
          class="card comment-card"
      >
        <div class="comment-main">
          <div class="comment-top">
            <strong>
              {{ comment.author?.name || comment.author?.email || 'Невідомий користувач' }}
            </strong>

            <span class="meta-text">
              {{ formatDate(comment.createdAt) }}
            </span>
          </div>

          <p class="comment-content">
            {{ comment.content }}
          </p>

          <p class="meta-text">
            Пост:
            <router-link
                v-if="comment.post"
                :to="{ name: 'post', params: { id: comment.post.id } }"
                class="post-link"
            >
              {{ comment.post.title }}
            </router-link>

            <span v-else>
              Пост видалено
            </span>
          </p>
        </div>

        <div class="actions">
          <router-link
              v-if="comment.post"
              :to="{ name: 'post', params: { id: comment.post.id } }"
              class="btn"
          >
            Перегляд поста
          </router-link>

          <button
              class="btn btn-danger"
              @click="deleteComment(comment)"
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
import EmptyState from '../components/EmptyState.vue'
import { useNotifications } from '../composables/notifications'

const { notifySuccess, notifyError } = useNotifications()

const comments = ref([])
const loading = ref(true)
const error = ref('')
const search = ref('')

const pagination = ref({
  total: 0,
  page: 1,
  limit: 10,
  pages: 1
})

let searchTimeout = null

function buildParams() {
  const params = new URLSearchParams()

  if (search.value.trim()) {
    params.append('search', search.value.trim())
  }

  params.append('page', pagination.value.page)
  params.append('limit', pagination.value.limit)

  return params
}

async function fetchComments() {
  loading.value = true
  error.value = ''

  try {
    const response = await api.get(`/admin/comments?${buildParams().toString()}`)
    comments.value = response.data.items
    pagination.value = response.data.pagination
  } catch {
    error.value = 'Не вдалося завантажити коментарі.'
  } finally {
    loading.value = false
  }
}

function changePage(page) {
  pagination.value.page = page
  fetchComments()
}

function resetFilters() {
  search.value = ''
  pagination.value.page = 1
  fetchComments()
}

async function deleteComment(comment) {
  const confirmed = window.confirm('Видалити цей коментар?')

  if (!confirmed) {
    return
  }

  try {
    await api.delete(`/comments/${comment.id}`)
    notifySuccess('Коментар видалено.')
    await fetchComments()
  } catch (err) {
    notifyError(err.response?.data?.message || 'Не вдалося видалити коментар.')
  }
}

function formatDate(date) {
  if (!date) return '—'
  return new Date(date).toLocaleString('uk-UA')
}

watch(search, () => {
  pagination.value.page = 1

  if (searchTimeout) {
    clearTimeout(searchTimeout)
  }

  searchTimeout = setTimeout(() => {
    fetchComments()
  }, 400)
})

onMounted(() => {
  fetchComments()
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
  grid-template-columns: 1fr auto;
  gap: 12px;
  align-items: center;
}

.reset-btn {
  background: #6b7280;
}

.comments-list {
  display: grid;
  gap: 16px;
}

.comment-card {
  padding: 20px;
  display: grid;
  grid-template-columns: 1fr auto;
  gap: 20px;
  align-items: flex-start;
}

.comment-top {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
  margin-bottom: 10px;
}

.comment-content {
  padding: 14px;
  background: #f9fafb;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  line-height: 1.6;
  margin: 0 0 12px;
}

.post-link {
  color: #2563eb;
  font-weight: 700;
}

.actions {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

@media (max-width: 850px) {
  .filters-grid,
  .comment-card {
    grid-template-columns: 1fr;
  }
}
</style>