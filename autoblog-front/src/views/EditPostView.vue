<template>
  <div class="card form-card">
    <h1 class="page-title">Редагувати пост</h1>

    <div v-if="pageLoading" class="message">Завантаження...</div>

    <div v-else-if="accessDenied" class="message message-error">
      У тебе немає прав для редагування цього поста.
    </div>

    <form v-else class="form" @submit.prevent="updatePost">
      <input
          v-model="form.title"
          type="text"
          placeholder="Заголовок"
          class="input"
      />

      <textarea
          v-model="form.content"
          placeholder="Текст поста"
          class="textarea"
      ></textarea>

      <div v-if="currentPost?.imageUrl" class="preview-box">
        <p class="preview-label">Поточне зображення:</p>
        <img
            :src="fullImageUrl(currentPost.imageUrl)"
            alt="post image"
            class="preview-image"
        />
      </div>

      <div class="file-box">
        <label class="preview-label">Нове зображення поста</label>
        <input type="file" @change="handleFileChange" accept="image/*" class="input" />
        <small v-if="selectedFile" class="hint">
          Обрано файл: {{ selectedFile.name }}
        </small>
        <small v-else class="hint">
          Якщо файл не вибрати, залишиться поточне зображення. Дозволені формати: JPG, PNG, WEBP, GIF. Максимум 5 MB.
        </small>
      </div>

      <select v-model="form.category_id" class="select">
        <option value="">Оберіть категорію</option>
        <option
            v-for="category in categories"
            :key="category.id"
            :value="category.id"
        >
          {{ category.name }}
        </option>
      </select>

      <button type="submit" :disabled="loading" class="btn">
        {{ loading ? 'Оновлення...' : 'Оновити пост' }}
      </button>
    </form>

    <div v-if="successMessage" class="message message-success">
      {{ successMessage }}
    </div>

    <div v-if="error" class="message message-error">
      {{ error }}
    </div>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '../api/axios'
import { useAuth } from '../composables/auth'

const route = useRoute()
const router = useRouter()

const loading = ref(false)
const pageLoading = ref(true)
const accessDenied = ref(false)
const error = ref('')
const successMessage = ref('')
const categories = ref([])
const currentPost = ref(null)
const selectedFile = ref(null)

const form = reactive({
  title: '',
  content: '',
  category_id: ''
})

const { user, setUser } = useAuth()

async function fetchCurrentUser() {
  if (user.value) return

  const response = await api.get('/me')
  setUser(response.data)
}

async function fetchCategories() {
  const response = await api.get('/categories')
  categories.value = response.data
}

async function fetchPost() {
  const response = await api.get(`/posts/${route.params.id}`)
  const post = response.data

  currentPost.value = post

  form.title = post.title || ''
  form.content = post.content || ''
  form.category_id = post.category?.id || ''
}

function checkAccess() {
  if (!user.value || !currentPost.value) {
    accessDenied.value = true
    return
  }

  const isAuthor = user.value.id === currentPost.value.author?.id
  const isAdmin = user.value.roles?.includes('ROLE_ADMIN')

  accessDenied.value = !(isAuthor || isAdmin)
}

function handleFileChange(event) {
  selectedFile.value = event.target.files[0] || null
}

function fullImageUrl(imageUrl) {
  return `http://127.0.0.1:8000${imageUrl}`
}

async function loadPage() {
  try {
    await Promise.all([
      fetchCurrentUser(),
      fetchCategories(),
      fetchPost()
    ])

    checkAccess()
  } catch {
    error.value = 'Не вдалося завантажити дані поста.'
  } finally {
    pageLoading.value = false
  }
}

async function updatePost() {
  if (accessDenied.value) return

  error.value = ''
  successMessage.value = ''
  loading.value = true

  try {
    const formData = new FormData()
    formData.append('title', form.title)
    formData.append('content', form.content)
    formData.append('category_id', form.category_id)

    if (selectedFile.value) {
      formData.append('image', selectedFile.value)
    }

    const response = await api.post(`/posts/${route.params.id}`, formData, {
      headers: {
        'Content-Type': 'multipart/form-data'
      }
    })

    successMessage.value = response.data.message
    router.push(`/posts/${route.params.id}`)
  } catch (err) {
    if (err.response?.data?.errors) {
      const errors = err.response.data.errors
      let messages = []

      Object.values(errors).forEach((fieldErrors) => {
        messages = messages.concat(fieldErrors)
      })

      error.value = messages.join(' ')
    } else {
      error.value = err.response?.data?.message || 'Не вдалося оновити пост.'
    }
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  loadPage()
})
</script>

<style scoped>
.preview-box {
  padding: 14px;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  background: #f9fafb;
}

.preview-label {
  margin: 0 0 10px;
  font-weight: 600;
}

.preview-image {
  width: 100%;
  max-width: 340px;
  border-radius: 10px;
  display: block;
}

.file-box {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.hint {
  color: #6b7280;
  font-size: 13px;
}
</style>