<template>
  <div class="form-page">
    <h1>Створити пост</h1>

    <form class="form" @submit.prevent="createPost">
      <input v-model="form.title" type="text" placeholder="Заголовок" />

      <textarea
          v-model="form.content"
          placeholder="Текст поста"
      ></textarea>

      <input type="file" @change="handleFileChange" accept="image/*" />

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
        {{ loading ? 'Створення...' : 'Створити пост' }}
      </button>
    </form>

    <p v-if="successMessage" class="success">{{ successMessage }}</p>
    <p v-if="error" class="error">{{ error }}</p>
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
  } catch (err) {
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