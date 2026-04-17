<template>
  <div v-if="loading">Завантаження...</div>
  <div v-else-if="error" class="error">{{ error }}</div>
  <div v-else-if="post" class="post-page">
    <img
        v-if="post.imageUrl"
        :src="fullImageUrl(post.imageUrl)"
        alt="post image"
        class="post-image"
    />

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

      <template v-if="canManagePost">
        <router-link
            :to="{ name: 'edit-post', params: { id: post.id } }"
            class="edit-link"
        >
          Редагувати
        </router-link>

        <button @click="deletePost" class="danger">
          Видалити
        </button>
      </template>
    </div>

    <div v-if="isLoggedIn" class="comment-form-box">
      <h2>Додати коментар</h2>

      <form @submit.prevent="createComment" class="comment-form">
        <textarea
            v-model="commentText"
            placeholder="Напиши свій коментар..."
        ></textarea>

        <button type="submit" :disabled="commentLoading">
          {{ commentLoading ? 'Додавання...' : 'Додати коментар' }}
        </button>
      </form>

      <p v-if="commentError" class="error">{{ commentError }}</p>
    </div>

    <CommentList :comments="comments" />
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '../api/axios'
import CommentList from '../components/CommentList.vue'

const route = useRoute()
const router = useRouter()

const post = ref(null)
const currentUser = ref(null)
const comments = ref([])
const commentText = ref('')
const loading = ref(true)
const error = ref('')
const commentError = ref('')
const commentLoading = ref(false)
const isLoggedIn = ref(false)

const canManagePost = computed(() => {
  if (!post.value || !currentUser.value) return false

  const isAuthor = currentUser.value.id === post.value.author?.id
  const isAdmin = currentUser.value.roles?.includes('ROLE_ADMIN')

  return isAuthor || isAdmin
})

function fullImageUrl(imageUrl) {
  return `http://127.0.0.1:8000${imageUrl}`
}

async function fetchCurrentUser() {
  if (!isLoggedIn.value) {
    currentUser.value = null
    return
  }

  try {
    const response = await api.get('/me')
    currentUser.value = response.data
  } catch (err) {
    currentUser.value = null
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

async function createComment() {
  commentError.value = ''
  commentLoading.value = true

  try {
    await api.post(`/posts/${route.params.id}/comments`, {
      content: commentText.value
    })

    commentText.value = ''
    await fetchComments()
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
    router.push('/my-posts')
  } catch (err) {
    alert(err.response?.data?.message || 'Не вдалося видалити пост.')
  }
}

onMounted(() => {
  isLoggedIn.value = !!localStorage.getItem('token')
  loadPage()
})
</script>

<style scoped>
.post-page {
  background: white;
  padding: 24px;
  border-radius: 10px;
}

.post-image {
  width: 100%;
  max-height: 420px;
  object-fit: cover;
  border-radius: 10px;
  margin-bottom: 18px;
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
  margin-bottom: 24px;
  flex-wrap: wrap;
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

.edit-link {
  display: inline-block;
  background: #2563eb;
  color: white;
  padding: 10px 14px;
  border-radius: 6px;
}

.comment-form-box {
  margin-top: 30px;
}

.comment-form {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

textarea {
  min-height: 100px;
  padding: 12px;
  border-radius: 6px;
  border: 1px solid #ccc;
}

.error {
  color: red;
}
</style>