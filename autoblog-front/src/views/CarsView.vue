<template>
  <div>
    <h1 class="page-title">Каталог автомобілів</h1>

    <CarFilters
        :filters="filters"
        :car-lots="carLots"
        @update:filters="onFilterChange"
        @reset="resetFilters"
    />

    <div v-if="loading" class="message">Завантаження...</div>
    <div v-else-if="error" class="message message-error">{{ error }}</div>
    <div v-else-if="cars.length === 0" class="message">
      Автомобілі за цими параметрами не знайдено.
    </div>

    <div v-else class="cars-grid">
      <CarCard
          v-for="car in cars"
          :key="car.id"
          :car="car"
      />
    </div>

    <Pagination
        :page="pagination.page"
        :pages="pagination.pages"
        @change="changePage"
    />
  </div>
</template>

<script setup>
import { onMounted, reactive, ref, watch } from 'vue'
import api from '../api/axios'
import CarCard from '../components/CarCard.vue'
import CarFilters from '../components/CarFilters.vue'
import Pagination from '../components/Pagination.vue'

const cars = ref([])
const carLots = ref([])
const loading = ref(true)
const error = ref('')

const pagination = ref({
  total: 0,
  page: 1,
  limit: 9,
  pages: 1
})

const filters = reactive({
  search: '',
  brand: '',
  model: '',
  carLotId: '',
  status: '',
  yearFrom: '',
  yearTo: '',
  priceFrom: '',
  priceTo: '',
  sort: 'newest'
})

let filterTimeout = null

function buildParams() {
  const params = new URLSearchParams()

  Object.entries(filters).forEach(([key, value]) => {
    if (value !== '') {
      params.append(key, value)
    }
  })

  params.append('page', pagination.value.page)
  params.append('limit', pagination.value.limit)

  return params
}

async function fetchCars() {
  loading.value = true
  error.value = ''

  try {
    const response = await api.get(`/cars?${buildParams().toString()}`)
    cars.value = response.data.items
    pagination.value = response.data.pagination
  } catch {
    error.value = 'Не вдалося завантажити автомобілі.'
  } finally {
    loading.value = false
  }
}

async function fetchCarLots() {
  try {
    const response = await api.get('/car-lots')
    carLots.value = response.data
  } catch {
    console.log('Не вдалося завантажити майданчики')
  }
}

function onFilterChange({ key, value }) {
  filters[key] = value
}

function resetFilters() {
  filters.search = ''
  filters.brand = ''
  filters.model = ''
  filters.carLotId = ''
  filters.status = ''
  filters.yearFrom = ''
  filters.yearTo = ''
  filters.priceFrom = ''
  filters.priceTo = ''
  filters.sort = 'newest'
  pagination.value.page = 1
  fetchCars()
}

function changePage(page) {
  pagination.value.page = page
  fetchCars()
}

watch(filters, () => {
  pagination.value.page = 1

  if (filterTimeout) {
    clearTimeout(filterTimeout)
  }

  filterTimeout = setTimeout(() => {
    fetchCars()
  }, 400)
})

onMounted(async () => {
  await fetchCarLots()
  await fetchCars()
})
</script>

<style scoped>
.cars-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(290px, 1fr));
  gap: 22px;
}
</style>