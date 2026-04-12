<template>
  <div v-if="loading">Завантаження...</div>
  <div v-else-if="error" class="error">{{ error }}</div>
  <div v-else-if="post" class="post-page">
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
import { useRoute } from 'vue-router'
import api from '../api/axios'
import CommentList from '../components/CommentList.vue'

const route = useRoute()

const post = ref(null)
const comments = ref([])
const commentText = ref('')
const loading = ref(true)
const error = ref('')
const commentError = ref('')
const commentLoading = ref(false)

const isLoggedIn = computed(() => !!localStorage.getItem('token'))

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
    await fetchPost()
    await fetchComments()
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

onMounted(() => {
  loadPage()
})
</script>

<style scoped>
.post-page {
  background: white;
  padding: 24px;
  border-radius: 10px;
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