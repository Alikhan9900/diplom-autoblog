<template>
  <div class="card form-card">
    <h1 class="page-title">Створити пост</h1>

    <form class="form" @submit.prevent="createPost">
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

      <div class="file-box">
        <label class="label">Зображення поста</label>
        <input type="file" @change="handleFileChange" accept="image/*" class="input" />
        <small v-if="selectedFile" class="hint">
          Обрано файл: {{ selectedFile.name }}
        </small>
        <small v-else class="hint">
          Дозволені формати: JPG, PNG, WEBP, GIF. Максимум 5 MB.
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
        {{ loading ? 'Створення...' : 'Створити пост' }}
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
import { useRouter } from 'vue-router'
import api from '../api/axios'

const router = useRouter()

const loading = ref(false)
const error = ref('')
const successMessage = ref('')
const categories = ref([])
const selectedFile = ref(null)

const form = reactive({
  title: '',
  content: '',
  category_id: ''
})

async function fetchCategories() {
  try {
    const response = await api.get('/categories')
    categories.value = response.data
  } catch {
    console.log('Не вдалося завантажити категорії')
  }
}

function handleFileChange(event) {
  selectedFile.value = event.target.files[0] || null
}

async function createPost() {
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

    const response = await api.post('/posts', formData, {
      headers: {
        'Content-Type': 'multipart/form-data'
      }
    })

    successMessage.value = response.data.message
    router.push(`/posts/${response.data.post.id}`)
  } catch (err) {
    if (err.response?.data?.errors) {
      const errors = err.response.data.errors
      let messages = []

      Object.values(errors).forEach((fieldErrors) => {
        messages = messages.concat(fieldErrors)
      })

      error.value = messages.join(' ')
    } else {
      error.value = err.response?.data?.message || 'Не вдалося створити пост.'
    }
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  fetchCategories()
})
</script>

<style scoped>
.file-box {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.label {
  font-weight: 600;
}

.hint {
  color: #6b7280;
  font-size: 13px;
}
</style>