<template>
  <div class="page">
    <h1 class="page-title">Керування категоріями</h1>

    <router-link to="/admin" class="admin-back-link">
      ← Назад в адмін-панель
    </router-link>

    <section class="card form-card admin-card">
      <h2>Створити категорію</h2>

      <form class="form" @submit.prevent="createCategory">
        <input
            v-model="createForm.name"
            type="text"
            placeholder="Назва категорії"
            class="input"
        />

        <button type="submit" :disabled="createLoading" class="btn">
          {{ createLoading ? 'Створення...' : 'Створити категорію' }}
        </button>
      </form>

      <div v-if="createSuccess" class="message message-success">
        {{ createSuccess }}
      </div>

      <div v-if="createError" class="message message-error">
        {{ createError }}
      </div>
    </section>

    <section class="card admin-card list-card">
      <h2>Список категорій</h2>

      <div v-if="loading" class="message">Завантаження...</div>
      <div v-else-if="error" class="message message-error">{{ error }}</div>
      <div v-else-if="categories.length === 0" class="message">
        Категорій поки немає.
      </div>

      <div v-else class="categories-list">
        <div
            v-for="category in categories"
            :key="category.id"
            class="category-item"
        >
          <div v-if="editingCategoryId !== category.id" class="category-view">
            <div>
              <strong class="category-name">{{ category.name }}</strong>
              <p class="meta-text">Кількість постів: {{ category.postsCount }}</p>
            </div>

            <div class="actions">
              <button @click="startEdit(category)" class="btn">
                Редагувати
              </button>

              <button @click="deleteCategory(category)" class="btn btn-danger">
                Видалити
              </button>
            </div>
          </div>

          <div v-else class="category-edit">
            <input
                v-model="editForm.name"
                type="text"
                placeholder="Нова назва категорії"
                class="input"
            />

            <div class="actions">
              <button @click="updateCategory(category.id)" :disabled="editLoading" class="btn">
                {{ editLoading ? 'Збереження...' : 'Зберегти' }}
              </button>

              <button @click="cancelEdit" class="btn cancel-btn">
                Скасувати
              </button>
            </div>

            <div v-if="editError" class="message message-error">
              {{ editError }}
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import api from '../api/axios'
import { useNotifications } from '../composables/notifications'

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

const { notifyError, notifySuccess } = useNotifications()

async function fetchCategories() {
  loading.value = true
  error.value = ''

  try {
    const response = await api.get('/categories')
    categories.value = response.data
  } catch {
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
    notifySuccess('Категорію створено.')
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
    notifySuccess('Категорію оновлено.')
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
    notifySuccess('Категорію видалено.')
  } catch (err) {
    notifyError(collectErrors(err, 'Не вдалося видалити категорію.'))
  }
}

onMounted(() => {
  fetchCategories()
})
</script>

<style scoped>
.page {
  display: grid;
  gap: 22px;
}

.admin-card {
  padding: 24px;
}

.admin-card h2 {
  margin-top: 0;
  margin-bottom: 16px;
}

.list-card {
  padding-bottom: 16px;
}

.categories-list {
  display: grid;
  gap: 14px;
}

.category-item {
  border: 1px solid #e5e7eb;
  border-radius: 14px;
  padding: 16px;
  background: #fafafa;
}

.category-view,
.category-edit {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
}

.category-name {
  font-size: 18px;
}

.actions {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

.cancel-btn {
  background: #6b7280;
}

@media (max-width: 768px) {
  .category-view,
  .category-edit {
    flex-direction: column;
    align-items: stretch;
  }
}
.admin-back-link {
  display: inline-block;
  margin-bottom: 18px;
  color: #2563eb;
  font-weight: 600;
}
</style>