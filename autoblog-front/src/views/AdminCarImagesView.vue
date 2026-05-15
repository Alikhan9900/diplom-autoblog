<template>
  <div>
    <h1 class="page-title">Фото автомобіля</h1>

    <div v-if="loading" class="message">Завантаження...</div>
    <div v-else-if="error" class="message message-error">{{ error }}</div>

    <div v-else-if="car" class="grid">
      <section class="card upload-card">
        <h2>{{ car.brand }} {{ car.model }} {{ car.year }}</h2>

        <form class="form" @submit.prevent="uploadImages">
          <input
              type="file"
              multiple
              accept="image/*"
              class="input"
              @change="handleFileChange"
          />

          <small class="hint">
            Можна обрати декілька фото. JPG, PNG, WEBP, GIF. До 5 MB кожне.
          </small>

          <button type="submit" class="btn" :disabled="uploadLoading">
            {{ uploadLoading ? 'Завантаження...' : 'Завантажити фото' }}
          </button>
        </form>
      </section>

      <section class="card images-card">
        <h2>Галерея</h2>

        <div v-if="!car.images?.length" class="message">
          Фото ще не завантажені.
        </div>

        <div v-else class="images-grid">
          <div
              v-for="image in car.images"
              :key="image.id"
              class="image-item"
          >
            <img :src="fullImageUrl(image.url)" alt="car image" />

            <div class="image-actions">
              <span v-if="image.isMain" class="main-label">Головне</span>

              <button
                  v-else
                  class="btn"
                  @click="setMainImage(image.id)"
              >
                Зробити головним
              </button>

              <button
                  class="btn btn-danger"
                  @click="deleteImage(image.id)"
              >
                Видалити
              </button>
            </div>
          </div>
        </div>

        <router-link
            :to="{ name: 'admin-cars' }"
            class="btn back-btn"
        >
          Назад до авто
        </router-link>
      </section>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import api from '../api/axios'
import { useNotifications } from '../composables/notifications'

const route = useRoute()
const { notifySuccess, notifyError } = useNotifications()

const car = ref(null)
const loading = ref(true)
const uploadLoading = ref(false)
const error = ref('')
const selectedFiles = ref([])

function fullImageUrl(url) {
  return `http://127.0.0.1:8000${url}`
}

function handleFileChange(event) {
  selectedFiles.value = Array.from(event.target.files || [])
}

async function fetchCar() {
  loading.value = true
  error.value = ''

  try {
    const response = await api.get(`/cars/${route.params.id}`)
    car.value = response.data
  } catch {
    error.value = 'Не вдалося завантажити автомобіль.'
  } finally {
    loading.value = false
  }
}

async function uploadImages() {
  if (!selectedFiles.value.length) {
    notifyError('Оберіть хоча б одне фото.')
    return
  }

  uploadLoading.value = true

  try {
    const formData = new FormData()

    selectedFiles.value.forEach((file) => {
      formData.append('images[]', file)
    })

    await api.post(`/cars/${route.params.id}/images`, formData, {
      headers: {
        'Content-Type': 'multipart/form-data'
      }
    })

    notifySuccess('Фото завантажено.')
    selectedFiles.value = []
    await fetchCar()
  } catch (err) {
    notifyError(err.response?.data?.errors?.images?.join(' ') || 'Не вдалося завантажити фото.')
  } finally {
    uploadLoading.value = false
  }
}

async function setMainImage(imageId) {
  try {
    await api.patch(`/cars/${route.params.id}/images/${imageId}/main`)
    notifySuccess('Головне фото оновлено.')
    await fetchCar()
  } catch (err) {
    notifyError(err.response?.data?.message || 'Не вдалося оновити головне фото.')
  }
}

async function deleteImage(imageId) {
  const confirmed = window.confirm('Видалити це фото?')
  if (!confirmed) return

  try {
    await api.delete(`/cars/${route.params.id}/images/${imageId}`)
    notifySuccess('Фото видалено.')
    await fetchCar()
  } catch (err) {
    notifyError(err.response?.data?.message || 'Не вдалося видалити фото.')
  }
}

onMounted(() => {
  fetchCar()
})
</script>

<style scoped>
.upload-card,
.images-card {
  padding: 24px;
}

.hint {
  color: #6b7280;
}

.images-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 16px;
}

.image-item {
  border: 1px solid #e5e7eb;
  border-radius: 14px;
  overflow: hidden;
  background: #f9fafb;
}

.image-item img {
  width: 100%;
  height: 180px;
  object-fit: cover;
}

.image-actions {
  padding: 12px;
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

.main-label {
  display: inline-flex;
  align-items: center;
  background: #dcfce7;
  color: #166534;
  padding: 8px 10px;
  border-radius: 10px;
  font-weight: 700;
}

.back-btn {
  margin-top: 20px;
  display: inline-flex;
}
</style>