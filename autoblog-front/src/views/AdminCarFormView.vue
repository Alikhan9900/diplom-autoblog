<template>
  <div class="card form-card">
    <h1 class="page-title">
      {{ isEditMode ? 'Редагувати авто' : 'Додати авто' }}
    </h1>

    <div v-if="pageLoading" class="message">Завантаження...</div>

    <form v-else class="form" @submit.prevent="saveCar">
      <div class="form-grid">
        <input v-model="form.brand" class="input" placeholder="Марка *" />
        <input v-model="form.model" class="input" placeholder="Модель *" />
        <input v-model="form.year" class="input" type="number" placeholder="Рік *" />
        <input v-model="form.vin" class="input" placeholder="VIN" />

        <input v-model="form.mileage" class="input" type="number" placeholder="Пробіг" />
        <input v-model="form.fuelType" class="input" placeholder="Паливо" />
        <input v-model="form.transmission" class="input" placeholder="КПП" />
        <input v-model="form.driveType" class="input" placeholder="Привід" />

        <input v-model="form.engineVolume" class="input" type="number" step="0.1" placeholder="Обʼєм двигуна" />
        <input v-model="form.powerHp" class="input" type="number" placeholder="Потужність к.с." />
        <input v-model="form.bodyType" class="input" placeholder="Тип кузова" />
        <input v-model="form.color" class="input" placeholder="Колір" />

        <input v-model="form.price" class="input" type="number" placeholder="Ціна *" />
        <input v-model="form.currency" class="input" placeholder="Валюта" />

        <input v-model="form.arrivalDate" class="input" type="date" />

        <select v-model="form.status" class="select">
          <option value="available">В наявності</option>
          <option value="under_order">Під замовлення</option>
          <option value="sold">Продано</option>
          <option value="in_transit">В дорозі</option>
          <option value="reserved">Заброньовано</option>
        </select>

        <select v-model="form.carLotId" class="select full">
          <option value="">Оберіть майданчик / філію</option>
          <option
              v-for="lot in carLots"
              :key="lot.id"
              :value="lot.id"
          >
            {{ lot.name }} — {{ lot.city }}
          </option>
        </select>

        <input v-model="form.location" class="input full" placeholder="Додаткова локація / примітка" />
      </div>

      <div v-if="isEditMode" class="status-comment-box">
        <label>Коментар до зміни статусу</label>
        <textarea
            v-model="form.statusComment"
            class="textarea"
            placeholder="Наприклад: авто заброньовано клієнтом, продано, відправлено з аукціону..."
        ></textarea>
        <small>
          Це поле буде збережене в історії статусів, якщо статус авто зміниться.
        </small>
      </div>

      <textarea
          v-model="form.description"
          class="textarea"
          placeholder="Опис автомобіля"
      ></textarea>

      <button type="submit" :disabled="loading" class="btn">
        {{ loading ? 'Збереження...' : 'Зберегти авто' }}
      </button>
    </form>

    <div v-if="error" class="message message-error">
      {{ error }}
    </div>

    <div v-if="successMessage" class="message message-success">
      {{ successMessage }}
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '../api/axios'
import { useNotifications } from '../composables/notifications'

const route = useRoute()
const router = useRouter()
const { notifySuccess, notifyError } = useNotifications()

const loading = ref(false)
const pageLoading = ref(false)
const error = ref('')
const successMessage = ref('')
const carLots = ref([])

const isEditMode = computed(() => !!route.params.id)

const form = reactive({
  brand: '',
  model: '',
  year: new Date().getFullYear(),
  vin: '',
  mileage: '',
  fuelType: '',
  transmission: '',
  driveType: '',
  engineVolume: '',
  powerHp: '',
  bodyType: '',
  color: '',
  price: '',
  currency: 'USD',
  arrivalDate: new Date().toISOString().slice(0, 10),
  status: 'available',
  statusComment: '',
  location: '',
  carLotId: '',
  description: ''
})

function fillForm(car) {
  form.brand = car.brand || ''
  form.model = car.model || ''
  form.year = car.year || ''
  form.vin = car.vin || ''
  form.mileage = car.mileage || ''
  form.fuelType = car.fuelType || ''
  form.transmission = car.transmission || ''
  form.driveType = car.driveType || ''
  form.engineVolume = car.engineVolume || ''
  form.powerHp = car.powerHp || ''
  form.bodyType = car.bodyType || ''
  form.color = car.color || ''
  form.price = car.price || ''
  form.currency = car.currency || 'USD'
  form.arrivalDate = car.arrivalDate || new Date().toISOString().slice(0, 10)
  form.status = car.status || 'available'
  form.statusComment = ''
  form.location = car.location || ''
  form.carLotId = car.carLot?.id || ''
  form.description = car.description || ''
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

async function fetchCarLots() {
  try {
    const response = await api.get('/car-lots')
    carLots.value = response.data
  } catch {
    notifyError('Не вдалося завантажити список майданчиків.')
  }
}

async function fetchCar() {
  if (!isEditMode.value) return

  error.value = ''

  try {
    const response = await api.get(`/cars/${route.params.id}`)
    fillForm(response.data)
  } catch {
    error.value = 'Не вдалося завантажити авто.'
  }
}

async function loadPage() {
  pageLoading.value = true

  try {
    await Promise.all([
      fetchCarLots(),
      fetchCar()
    ])
  } finally {
    pageLoading.value = false
  }
}

async function saveCar() {
  loading.value = true
  error.value = ''
  successMessage.value = ''

  try {
    const payload = {
      ...form,
      carLotId: form.carLotId || null
    }

    let response

    if (isEditMode.value) {
      response = await api.put(`/cars/${route.params.id}`, payload)
    } else {
      response = await api.post('/cars', payload)
    }

    successMessage.value = response.data.message
    notifySuccess(response.data.message)

    const carId = response.data.car.id
    router.push({ name: 'car-details', params: { id: carId } })
  } catch (err) {
    const message = collectErrors(err, 'Не вдалося зберегти авто.')
    error.value = message
    notifyError(message)
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  loadPage()
})
</script>

<style scoped>
.form-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 12px;
}

.full {
  grid-column: 1 / -1;
}

.status-comment-box {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 14px;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  background: #f9fafb;
}

.status-comment-box label {
  font-weight: 700;
}

.status-comment-box small {
  color: #6b7280;
}

@media (max-width: 768px) {
  .form-grid {
    grid-template-columns: 1fr;
  }

  .full {
    grid-column: auto;
  }
}
</style>