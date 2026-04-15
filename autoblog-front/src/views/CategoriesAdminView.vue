<template>
  <div class="page">
    <h1>Керування категоріями</h1>

    <div class="card">
      <h2>Створити категорію</h2>

      <form class="form" @submit.prevent="createCategory">
        <input
            v-model="createForm.name"
            type="text"
            placeholder="Назва категорії"
        />

        <button type="submit" :disabled="createLoading">
          {{ createLoading ? 'Створення...' : 'Створити категорію' }}
        </button>
      </form>

      <p v-if="createSuccess" class="success">{{ createSuccess }}</p>
      <p v-if="createError" class="error">{{ createError }}</p>
    </div>

    <div class="card">
      <h2>Список категорій</h2>

      <div v-if="loading">Завантаження...</div>
      <div v-else-if="error" class="error">{{ error }}</div>
      <div v-else-if="categories.length === 0">Категорій поки немає.</div>

      <div v-else class="categories-list">
        <div
            v-for="category in categories"
            :key="category.id"
            class="category-item"
        >
          <div v-if="editingCategoryId !== category.id" class="category-view">
            <div>
              <strong>{{ category.name }}</strong>
              <p>Кількість постів: {{ category.postsCount }}</p>
            </div>

            <div class="actions">
              <button @click="startEdit(category)" class="edit-btn">
                Редагувати
              </button>

              <button @click="deleteCategory(category)" class="delete-btn">
                Видалити
              </button>
            </div>
          </div>

          <div v-else class="category-edit">
            <input
                v-model="editForm.name"
                type="text"
                placeholder="Нова назва категорії"
            />

            <div class="actions">
              <button @click="updateCategory(category.id)" :disabled="editLoading">
                {{ editLoading ? 'Збереження...' : 'Зберегти' }}
              </button>

              <button @click="cancelEdit" class="cancel-btn">
                Скасувати
              </button>
            </div>

            <p v-if="editError" class="error">{{ editError }}</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import api from '../api/axios'

const categories = ref([])
const loading = ref(true)
const error = ref('')

const createLoading = ref(false)
const createError = ref('')
const createSuccess = ref('')

const editLoading = ref(false)
const editError = ref('')
const editingCategoryId = ref(null)

const createForm = reactive({
  name: ''
})

const editForm = reactive({
  name: ''
})

async function fetchCategories() {
  loading.value = true
  error.value = ''

  try {
    const response = await api.get('/categories')
    categories.value = response.data
  } catch (err) {
    error.value = 'Не вдалося завантажити категорії.'
  } finally {
    loading.value = false
  }
}

function collectErrors(err, defaultMessage) {
  if (err.response?.data?.errors) {
    const errors = err.response.data.errors
    let messages = []

    Object.values(errors).forEach((fieldErrors) => {
      messages = messages.concat(fieldErrors)
    })

    return messages.join(' ')
  }

  return err.response?.data?.message || defaultMessage
}

async function createCategory() {
  createLoading.value = true
  createError.value = ''
  createSuccess.value = ''

  try {
    const response = await api.post('/categories', {
      name: createForm.name
    })

    createSuccess.value = response.data.message
    createForm.name = ''
    await fetchCategories()
  } catch (err) {
    createError.value = collectErrors(err, 'Не вдалося створити категорію.')
  } finally {
    createLoading.value = false
  }
}

function startEdit(category) {
  editingCategoryId.value = category.id
  editForm.name = category.name
  editError.value = ''
}

function cancelEdit() {
  editingCategoryId.value = null
  editForm.name = ''
  editError.value = ''
}

async function updateCategory(categoryId) {
  editLoading.value = true
  editError.value = ''

  try {
    await api.put(`/categories/${categoryId}`, {
      name: editForm.name
    })

    editingCategoryId.value = null
    editForm.name = ''
    await fetchCategories()
  } catch (err) {
    editError.value = collectErrors(err, 'Не вдалося оновити категорію.')
  } finally {
    editLoading.value = false
  }
}

async function deleteCategory(category) {
  const confirmed = window.confirm(
      `Ти впевнений, що хочеш видалити категорію "${category.name}"?`
  )

  if (!confirmed) return

  try {
    await api.delete(`/categories/${category.id}`)
    await fetchCategories()
  } catch (err) {
    alert(collectErrors(err, 'Не вдалося видалити категорію.'))
  }
}

onMounted(() => {
  fetchCategories()
})
</script>

<style scoped>
.page {
  display: grid;
  gap: 20px;
}

.card {
  background: white;
  padding: 24px;
  border-radius: 10px;
}

.form {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

input {
  padding: 12px;
  border: 1px solid #ccc;
  border-radius: 6px;
}

button {
  background: #2563eb;
  color: white;
  border: none;
  padding: 10px 14px;
  border-radius: 6px;
}

.categories-list {
  display: grid;
  gap: 14px;
}

.category-item {
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 16px;
}

.category-view,
.category-edit {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
}

.actions {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

.edit-btn {
  background: #2563eb;
}

.delete-btn {
  background: #dc2626;
}

.cancel-btn {
  background: #6b7280;
}

.error {
  color: red;
  margin-top: 10px;
}

.success {
  color: green;
  margin-top: 10px;
}
</style>