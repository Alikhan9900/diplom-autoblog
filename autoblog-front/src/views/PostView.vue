<template>
  <div v-if="loading" class="message">Завантаження...</div>
  <div v-else-if="error" class="message message-error">{{ error }}</div>
  <div v-else-if="post" class="card post-page">
    <img
        v-if="post.imageUrl"
        :src="fullImageUrl(post.imageUrl)"
        alt="post image"
        class="post-image"
    />

    <div class="post-content-wrap">
      <div class="post-head">
        <span class="category-badge">
          {{ post.category?.name || 'Без категорії' }}
        </span>
        <span class="meta-text">❤️ {{ post.likesCount }}</span>
      </div>

      <h1 class="page-title post-title">{{ post.title }}</h1>

      <p class="meta-line">
        Автор: <strong>{{ post.author?.name }}</strong>
        <span>·</span>
        <span>{{ formatDate(post.createdAt) }}</span>
      </p>

      <div class="content">
        {{ post.content }}
      </div>

      <div class="actions" v-if="isAuthenticated">
        <button v-if="!post.likedByCurrentUser" @click="likePost" class="btn">
          Лайкнути
        </button>

        <button v-else @click="unlikePost" class="btn btn-danger">
          Прибрати лайк
        </button>

        <template v-if="canManagePost">
          <router-link
              :to="{ name: 'edit-post', params: { id: post.id } }"
              class="btn link-btn"
          >
            Редагувати
          </router-link>

          <button @click="deletePost" class="btn btn-danger">
            Видалити
          </button>
        </template>
      </div>

      <div v-if="isAuthenticated" class="comment-box">
        <h2>Додати коментар</h2>

        <form @submit.prevent="createComment" class="form">
          <textarea
              v-model="commentText"
              placeholder="Напиши свій коментар..."
              class="textarea"
          ></textarea>

          <button type="submit" :disabled="commentLoading" class="btn">
            {{ commentLoading ? 'Додавання...' : 'Додати коментар' }}
          </button>
        </form>

        <div v-if="commentError" class="message message-error">
          {{ commentError }}
        </div>
      </div>

      <CommentList :comments="comments" />
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '../api/axios'
import CommentList from '../components/CommentList.vue'
import { useAuth } from '../composables/auth'
import { useNotifications } from '../composables/notifications'

const route = useRoute()
const router = useRouter()

const post = ref(null)
const comments = ref([])
const commentText = ref('')
const loading = ref(true)
const error = ref('')
const commentError = ref('')
const commentLoading = ref(false)

const { isAuthenticated, user, setUser } = useAuth()
const { notifyError, notifySuccess } = useNotifications()

const canManagePost = computed(() => {
  if (!post.value || !user.value) return false

  const isAuthor = user.value.id === post.value.author?.id
  const admin = user.value.roles?.includes('ROLE_ADMIN')

  return isAuthor || admin
})

function fullImageUrl(imageUrl) {
  return `http://127.0.0.1:8000${imageUrl}`
}

function formatDate(date) {
  if (!date) return ''
  return new Date(date).toLocaleDateString('uk-UA')
}

async function fetchCurrentUser() {
  if (!isAuthenticated.value) {
    setUser(null)
    return
  }

  try {
    const response = await api.get('/me')
    setUser(response.data)
  } catch {
    setUser(null)
  }
}

async function fetchPost() {
  const response = await api.get(`/posts/${route.params.id}`)
  post.value = response.data
}

async function fetchComments() {
  const response = await api.get(`/posts/${route.params.id}/comments`)
  comments.value = response.data
}

async function loadPage() {
  loading.value = true
  error.value = ''

  try {
    await Promise.all([
      fetchPost(),
      fetchComments(),
      fetchCurrentUser()
    ])
  } catch {
    error.value = 'Не вдалося завантажити пост.'
  } finally {
    loading.value = false
  }
}

async function likePost() {
  try {
    await api.post(`/posts/${route.params.id}/like`)
    await fetchPost()
    notifySuccess('Пост лайкнуто.')
  } catch (err) {
    notifyError(err.response?.data?.message || 'Не вдалося лайкнути пост.')
  }
}

async function unlikePost() {
  try {
    await api.delete(`/posts/${route.params.id}/like`)
    await fetchPost()
    notifySuccess('Лайк прибрано.')
  } catch (err) {
    notifyError(err.response?.data?.message || 'Не вдалося прибрати лайк.')
  }
}

async function createComment() {
  commentError.value = ''
  commentLoading.value = true

  try {
    await api.post(`/posts/${route.params.id}/comments`, {
      content: commentText.value
    })

    commentText.value = ''
    await fetchComments()
    notifySuccess('Коментар додано.')
  } catch (err) {
    if (err.response?.data?.errors) {
      const errors = err.response.data.errors
      let messages = []

      Object.values(errors).forEach((fieldErrors) => {
        messages = messages.concat(fieldErrors)
      })

      commentError.value = messages.join(' ')
    } else {
      commentError.value = err.response?.data?.message || 'Не вдалося додати коментар.'
    }
  } finally {
    commentLoading.value = false
  }
}

async function deletePost() {
  const confirmed = window.confirm('Ти впевнений, що хочеш видалити цей пост?')
  if (!confirmed) return

  try {
    await api.delete(`/posts/${route.params.id}`)
    notifySuccess('Пост видалено.')
    router.push('/my-posts')
  } catch (err) {
    notifyError(err.response?.data?.message || 'Не вдалося видалити пост.')
  }
}

onMounted(() => {
  loadPage()
})
</script>

<style scoped>
.post-page {
  overflow: hidden;
}

.post-image {
  width: 100%;
  max-height: 460px;
  object-fit: cover;
  display: block;
}

.post-content-wrap {
  padding: 24px;
}

.post-head {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  align-items: center;
  margin-bottom: 14px;
}

.category-badge {
  display: inline-block;
  background: #eff6ff;
  color: #1d4ed8;
  border-radius: 999px;
  padding: 6px 10px;
  font-size: 13px;
  font-weight: 600;
}

.post-title {
  margin-bottom: 10px;
}

.meta-line {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  color: #6b7280;
  margin-bottom: 18px;
}

.content {
  line-height: 1.8;
  white-space: pre-line;
  margin-bottom: 24px;
}

.actions {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
  margin-bottom: 28px;
}

.link-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.comment-box {
  padding-top: 8px;
  margin-bottom: 24px;
}

@media (max-width: 768px) {
  .post-content-wrap {
    padding: 18px;
  }
}
</style>