<template>
  <div>
    <div class="page-head">
      <h1 class="page-title">Керування автомобілями</h1>

      <router-link to="/admin" class="admin-back-link">
        ← Назад в адмін-панель
      </router-link>

      <router-link :to="{ name: 'admin-car-create' }" class="btn">
        Додати авто
      </router-link>
    </div>

    <div v-if="loading" class="message">Завантаження...</div>
    <div v-else-if="error" class="message message-error">{{ error }}</div>
    <div v-else-if="cars.length === 0" class="message">
      Автомобілі ще не додані.
    </div>

    <div v-else class="admin-list">
      <div v-for="car in cars" :key="car.id" class="card admin-car">
        <div>
          <h2>{{ car.brand }} {{ car.model }} {{ car.year }}</h2>
          <p class="meta-text">
            {{ car.statusLabel }} · {{ formatPrice(car.price, car.currency) }} · На майданчику {{ car.daysOnLot }} дн.
          </p>

          <p class="meta-text" v-if="car.carLot">
            Філія: {{ car.carLot.name }}, {{ car.carLot.city }}
          </p>
        </div>

        <div class="actions">
          <router-link
              :to="{ name: 'car-details', params: { id: car.id } }"
              class="btn"
          >
            Перегляд
          </router-link>

          <router-link
              :to="{ name: 'admin-car-images', params: { id: car.id } }"
              class="btn"
          >
            Фото
          </router-link>

          <router-link
              :to="{ name: 'admin-car-history', params: { id: car.id } }"
              class="btn"
          >
            Історія
          </router-link>

          <router-link
              :to="{ name: 'admin-car-edit', params: { id: car.id } }"
              class="btn"
          >
            Редагувати
          </router-link>

          <button @click="deleteCar(car.id)" class="btn btn-danger">
            Видалити
          </button>
        </div>
      </div>
    </div>

    <Pagination
        :page="pagination.page"
        :pages="pagination.pages"
        @change="changePage"
    />
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import api from '../api/axios.js'
import Pagination from '../components/Pagination.vue'
import { useNotifications } from '../composables/notifications.js'

const cars = ref([])
const loading = ref(true)
const error = ref('')
const pagination = ref({
  total: 0,
  page: 1,
  limit: 20,
  pages: 1
})

const { notifySuccess, notifyError } = useNotifications()

function formatPrice(price, currency) {
  return `${Number(price).toLocaleString('uk-UA')} ${currency || 'USD'}`
}

async function fetchCars() {
  loading.value = true
  error.value = ''

  try {
    const response = await api.get(`/cars?page=${pagination.value.page}&limit=${pagination.value.limit}`)
    cars.value = response.data.items
    pagination.value = response.data.pagination
  } catch {
    error.value = 'Не вдалося завантажити автомобілі.'
  } finally {
    loading.value = false
  }
}

function changePage(page) {
  pagination.value.page = page
  fetchCars()
}

async function deleteCar(id) {
  const confirmed = window.confirm('Видалити цей автомобіль?')
  if (!confirmed) return

  try {
    await api.delete(`/cars/${id}`)
    notifySuccess('Автомобіль видалено.')
    await fetchCars()
  } catch (err) {
    notifyError(err.response?.data?.message || 'Не вдалося видалити автомобіль.')
  }
}

onMounted(() => {
  fetchCars()
})
</script>

<style scoped>
.page-head {
  display: flex;
  justify-content: space-between;
  gap: 16px;
  align-items: center;
  margin-bottom: 20px;
}

.admin-list {
  display: grid;
  gap: 14px;
}

.admin-car {
  padding: 18px;
  display: flex;
  justify-content: space-between;
  gap: 20px;
  align-items: center;
}

.admin-car h2 {
  margin: 0 0 8px;
}

.actions {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

@media (max-width: 768px) {
  .page-head,
  .admin-car {
    flex-direction: column;
    align-items: stretch;
  }
}
.admin-back-link {
  color: #2563eb;
  font-weight: 600;
}
</style>