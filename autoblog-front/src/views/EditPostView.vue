<template>
  <div class="form-page">
    <h1>Редагувати пост</h1>

    <div v-if="pageLoading">Завантаження...</div>
    <div v-else-if="accessDenied" class="error">
      У тебе немає прав для редагування цього поста.
    </div>

    <form v-else class="form" @submit.prevent="updatePost">
      <input v-model="form.title" type="text" placeholder="Заголовок" />

      <textarea
          v-model="form.content"
          placeholder="Текст поста"
      ></textarea>

      <div v-if="currentPost?.imageUrl" class="preview-box">
        <p>Поточне зображення:</p>
        <img
            :src="fullImageUrl(currentPost.imageUrl)"
            alt="post image"
            class="preview-image"
        />
      </div>

      <div class="file-box">
        <label>Нове зображення поста</label>
        <input type="file" @change="handleFileChange" accept="image/*" />
        <small v-if="selectedFile">
          Обрано файл: {{ selectedFile.name }}
        </small>
        <small v-else>
          Якщо файл не вибрати, залишиться поточне зображення. Дозволені формати: JPG, PNG, WEBP, GIF. Максимум 5 MB.
        </small>
      </div>

      <select v-model="form.category_id">
        <option value="">Оберіть категорію</option>
        <option
            v-for="category in categories"
            :key="category.id"
            :value="category.id"
        >
          {{ category.name }}
        </option>
      </select>

      <button type="submit" :disabled="loading">
        {{ loading ? 'Оновлення...' : 'Оновити пост' }}
      </button>
    </form>

    <p v-if="successMessage" class="success">{{ successMessage }}</p>
    <p v-if="error" class="error">{{ error }}</p>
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
  } catch (err) {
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
.form-page {
  max-width: 700px;
  margin: 0 auto;
  background: white;
  padding: 24px;
  border-radius: 10px;
}

.form {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

input,
textarea,
select {
  padding: 12px;
  border: 1px solid #ccc;
  border-radius: 6px;
}

textarea {
  min-height: 180px;
}

.preview-box {
  margin: 10px 0;
}

.preview-image {
  width: 100%;
  max-width: 300px;
  border-radius: 8px;
  display: block;
}

.file-box {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

small {
  color: #666;
}

button {
  background: #2563eb;
  color: white;
  border: none;
  padding: 12px;
  border-radius: 6px;
}

.error {
  color: red;
  margin-top: 12px;
}

.success {
  color: green;
  margin-top: 12px;
}
</style>