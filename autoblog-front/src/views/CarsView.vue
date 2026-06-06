<template>
  <div>
    <h1 class="page-title">Каталог автомобілів</h1>

    <CarFilters
        :filters="filters"
        :car-lots="carLots"
        @update:filters="onFilterChange"
        @reset="resetFilters"
        @save-search="openSaveSearchModal"
    />

    <div v-if="showSaveModal" class="modal-backdrop" @click.self="closeSaveSearchModal">
      <div class="modal-card">
        <h2>Зберегти пошук</h2>

        <p class="meta-text">
          Збережіть поточні фільтри, щоб швидко повертатися до них у профілі.
        </p>

        <form class="form" @submit.prevent="saveSearch">
          <input
              v-model="saveForm.name"
              class="input"
              placeholder="Назва пошуку, наприклад BMW SUV до 60000"
          />

          <label class="checkbox-row">
            <input
                v-model="saveForm.emailNotificationsEnabled"
                type="checkbox"
            />

            <span>
              Отримувати email-повідомлення, коли з’явиться авто за цими фільтрами
            </span>
          </label>

          <div class="modal-actions">
            <button type="submit" class="btn" :disabled="savingSearch">
              {{ savingSearch ? 'Збереження...' : 'Зберегти' }}
            </button>

            <button type="button" class="btn cancel-btn" @click="closeSaveSearchModal">
              Скасувати
            </button>
          </div>
        </form>

        <div v-if="saveError" class="message message-error">
          {{ saveError }}
        </div>
      </div>
    </div>

    <div v-if="loading" class="message">Завантаження...</div>
    <div v-else-if="error" class="message message-error">{{ error }}</div>
    <EmptyState
        v-else-if="cars.length === 0"
        icon="🚘"
        title="Автомобілі не знайдено"
        description="Спробуйте змінити параметри пошуку або очистити фільтри."
        button-text="Очистити фільтри"
        @action="resetFilters"
    />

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
import { useRoute, useRouter } from 'vue-router'
import api from '../api/axios'
import CarCard from '../components/CarCard.vue'
import CarFilters from '../components/CarFilters.vue'
import Pagination from '../components/Pagination.vue'
import { useNotifications } from '../composables/notifications'
import EmptyState from '../components/EmptyState.vue'

const route = useRoute()
const router = useRouter()

const { notifySuccess, notifyError } = useNotifications()

const cars = ref([])
const carLots = ref([])
const loading = ref(true)
const error = ref('')

const showSaveModal = ref(false)
const savingSearch = ref(false)
const saveError = ref('')

const saveForm = reactive({
  name: '',
  emailNotificationsEnabled: false
})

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
  bodyType: '',
  fuelType: '',
  transmission: '',
  driveType: '',
  color: '',
  yearFrom: '',
  yearTo: '',
  priceFrom: '',
  priceTo: '',
  mileageFrom: '',
  mileageTo: '',
  engineVolumeFrom: '',
  engineVolumeTo: '',
  powerHpFrom: '',
  powerHpTo: '',
  sort: 'newest'
})

let filterTimeout = null

function applyQueryFilters() {
  Object.keys(filters).forEach((key) => {
    if (route.query[key] !== undefined) {
      filters[key] = String(route.query[key])
    }
  })
}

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

function syncUrlQuery() {
  const query = {}

  Object.entries(filters).forEach(([key, value]) => {
    if (value !== '') {
      query[key] = value
    }
  })

  router.replace({
    path: '/cars',
    query
  })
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
  filters.bodyType = ''
  filters.fuelType = ''
  filters.transmission = ''
  filters.driveType = ''
  filters.color = ''
  filters.yearFrom = ''
  filters.yearTo = ''
  filters.priceFrom = ''
  filters.priceTo = ''
  filters.mileageFrom = ''
  filters.mileageTo = ''
  filters.engineVolumeFrom = ''
  filters.engineVolumeTo = ''
  filters.powerHpFrom = ''
  filters.powerHpTo = ''
  filters.sort = 'newest'

  pagination.value.page = 1

  syncUrlQuery()
  fetchCars()
}

function changePage(page) {
  pagination.value.page = page
  fetchCars()
}

function openSaveSearchModal() {
  saveError.value = ''
  saveForm.name = buildDefaultSearchName()
  saveForm.emailNotificationsEnabled = false
  showSaveModal.value = true
}

function closeSaveSearchModal() {
  showSaveModal.value = false
  saveError.value = ''
}

function buildDefaultSearchName() {
  const parts = []

  if (filters.brand) parts.push(filters.brand)
  if (filters.model) parts.push(filters.model)
  if (filters.bodyType) parts.push(filters.bodyType)
  if (filters.priceTo) parts.push(`до ${filters.priceTo}$`)
  if (filters.yearFrom) parts.push(`від ${filters.yearFrom}`)

  return parts.length ? parts.join(' ') : 'Мій пошук авто'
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

async function saveSearch() {
  savingSearch.value = true
  saveError.value = ''

  try {
    const payload = {
      name: saveForm.name,
      brand: filters.brand,
      model: filters.model,
      status: filters.status,
      fuelType: filters.fuelType,
      transmission: filters.transmission,
      driveType: filters.driveType,
      bodyType: filters.bodyType,
      color: filters.color,
      yearFrom: filters.yearFrom || null,
      yearTo: filters.yearTo || null,
      priceFrom: filters.priceFrom || null,
      priceTo: filters.priceTo || null,
      mileageFrom: filters.mileageFrom || null,
      mileageTo: filters.mileageTo || null,
      engineVolumeFrom: filters.engineVolumeFrom || null,
      engineVolumeTo: filters.engineVolumeTo || null,
      powerHpFrom: filters.powerHpFrom || null,
      powerHpTo: filters.powerHpTo || null,
      carLotId: filters.carLotId || null,
      emailNotificationsEnabled: saveForm.emailNotificationsEnabled
    }

    const response = await api.post('/saved-car-searches', payload)

    notifySuccess(response.data.message)
    closeSaveSearchModal()
  } catch (err) {
    const message = collectErrors(err, 'Не вдалося зберегти пошук.')
    saveError.value = message
    notifyError(message)
  } finally {
    savingSearch.value = false
  }
}

watch(filters, () => {
  pagination.value.page = 1

  if (filterTimeout) {
    clearTimeout(filterTimeout)
  }

  filterTimeout = setTimeout(() => {
    syncUrlQuery()
    fetchCars()
  }, 400)
})

onMounted(async () => {
  applyQueryFilters()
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

.modal-backdrop {
  position: fixed;
  inset: 0;
  z-index: 2000;
  display: grid;
  place-items: center;
  padding: 18px;
  background: rgba(17, 24, 39, 0.62);
}

.modal-card {
  width: min(520px, 100%);
  padding: 24px;
  border-radius: 18px;
  background: white;
  box-shadow: 0 24px 50px rgba(0, 0, 0, 0.25);
}

.modal-card h2 {
  margin: 0 0 8px;
}

.checkbox-row {
  display: flex;
  gap: 10px;
  align-items: flex-start;
  line-height: 1.5;
  color: #374151;
}

.checkbox-row input {
  margin-top: 4px;
}

.modal-actions {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

.cancel-btn {
  background: #6b7280;
}
</style>