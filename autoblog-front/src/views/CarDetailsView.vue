<template>
  <div v-if="loading" class="message">Завантаження...</div>
  <div v-else-if="error" class="message message-error">{{ error }}</div>

  <div v-else-if="car" class="card car-page">
    <div class="car-hero">
      <div class="gallery">
        <img
            v-if="selectedImageUrl"
            :src="fullImageUrl(selectedImageUrl)"
            alt="car image"
            class="main-image"
        />

        <div v-else class="car-placeholder">🚗</div>

        <div v-if="car.images?.length" class="thumbs">
          <button
              v-for="image in car.images"
              :key="image.id"
              class="thumb"
              :class="{ active: selectedImageUrl === image.url }"
              @click="selectedImageUrl = image.url"
          >
            <img :src="fullImageUrl(image.url)" alt="car thumb" />
          </button>
        </div>
      </div>

      <div class="car-main">
        <span class="status-badge" :class="`status-${car.status}`">
          {{ car.statusLabel }}
        </span>

        <h1>{{ car.brand }} {{ car.model }}</h1>

        <p class="price">
          {{ formatPrice(car.price, car.currency) }}
        </p>

        <div v-if="isAuthenticated" class="favorite-actions">
          <button
              v-if="!car.isFavorite"
              class="btn"
              @click="addToFavorites"
          >
            Додати в обране
          </button>

          <button
              v-else
              class="btn btn-danger"
              @click="removeFromFavorites"
          >
            Прибрати з обраного
          </button>
        </div>
        <div class="compare-actions">
          <button
              v-if="car && !isInComparison(car.id)"
              class="btn compare-main-btn"
              @click="handleAddToComparison"
          >
            Додати до порівняння
          </button>

          <button
              v-else
              class="btn btn-danger"
              @click="handleRemoveFromComparison"
          >
            Прибрати з порівняння
          </button>
        </div>

        <p class="meta-text">
          {{ car.year }} рік · {{ car.mileage || 0 }} км · {{ car.location || 'Локація не вказана' }}
        </p>

        <div v-if="isAuthenticated" class="order-box">
          <h2>Залишити заявку</h2>

          <form class="form" @submit.prevent="createOrder">
            <input
                v-model="orderForm.customerPhone"
                class="input"
                placeholder="Ваш номер телефону *"
            />

            <textarea
                v-model="orderForm.customerComment"
                class="textarea"
                placeholder="Коментар до заявки"
            ></textarea>

            <button type="submit" class="btn" :disabled="orderLoading">
              {{ orderLoading ? 'Надсилання...' : 'Залишити заявку' }}
            </button>
          </form>

          <div v-if="orderError" class="message message-error">
            {{ orderError }}
          </div>
        </div>

        <div v-else class="message">
          Щоб залишити заявку на авто, увійдіть у свій акаунт.
        </div>
      </div>
    </div>

    <div class="content">
      <section>
        <h2>Технічні параметри</h2>

        <div class="details-grid">
          <div><span>VIN</span><strong>{{ car.vin || '—' }}</strong></div>
          <div><span>Паливо</span><strong>{{ car.fuelType || '—' }}</strong></div>
          <div><span>КПП</span><strong>{{ car.transmission || '—' }}</strong></div>
          <div><span>Привід</span><strong>{{ car.driveType || '—' }}</strong></div>
          <div><span>Двигун</span><strong>{{ car.engineVolume || '—' }} л</strong></div>
          <div><span>Потужність</span><strong>{{ car.powerHp || '—' }} к.с.</strong></div>
          <div><span>Кузов</span><strong>{{ car.bodyType || '—' }}</strong></div>
          <div><span>Колір</span><strong>{{ car.color || '—' }}</strong></div>
        </div>
      </section>

      <section>
        <h2>Комерційна інформація</h2>

        <div class="details-grid">
          <div><span>Дата надходження</span><strong>{{ car.arrivalDate }}</strong></div>
          <div><span>На майданчику</span><strong>{{ car.daysOnLot }} дн.</strong></div>
          <div><span>Статус</span><strong>{{ car.statusLabel }}</strong></div>
          <div><span>Валюта</span><strong>{{ car.currency }}</strong></div>
          <div>
            <span>Майданчик</span>
            <strong>{{ car.carLot?.name || '—' }}</strong>
          </div>
          <div>
            <span>Місто</span>
            <strong>{{ car.carLot?.city || '—' }}</strong>
          </div>
        </div>
      </section>

      <section v-if="car.carLot">
        <h2>Інформація про майданчик</h2>

        <div class="details-grid">
          <div>
            <span>Назва</span>
            <strong>{{ car.carLot.name }}</strong>
          </div>

          <div>
            <span>Місто</span>
            <strong>{{ car.carLot.city }}</strong>
          </div>

          <div>
            <span>Адреса</span>
            <strong>{{ car.carLot.address }}</strong>
          </div>

          <div>
            <span>Телефон</span>
            <strong>{{ car.carLot.phone || '—' }}</strong>
          </div>

          <div>
            <span>Графік роботи</span>
            <strong>{{ car.carLot.workingHours || '—' }}</strong>
          </div>
        </div>
      </section>

      <section v-if="car.description">
        <h2>Опис</h2>
        <p class="description">{{ car.description }}</p>
      </section>

      <router-link to="/cars" class="btn back-btn">
        Назад до каталогу
      </router-link>
    </div>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { useRoute } from 'vue-router'
import api from '../api/axios'
import { useAuth } from '../composables/auth'
import { useNotifications } from '../composables/notifications'
import { useComparison } from '../composables/comparison'


const route = useRoute()
const { isAuthenticated } = useAuth()
const { notifySuccess, notifyError } = useNotifications()
const { isInComparison, addToComparison, removeFromComparison } = useComparison()

const car = ref(null)
const loading = ref(true)
const error = ref('')
const selectedImageUrl = ref(null)

const orderLoading = ref(false)
const orderError = ref('')

const orderForm = reactive({
  customerPhone: '',
  customerComment: ''
})

function fullImageUrl(url) {
  return `http://127.0.0.1:8000${url}`
}

function formatPrice(price, currency) {
  if (!price) return 'Ціна не вказана'
  return `${Number(price).toLocaleString('uk-UA')} ${currency || 'USD'}`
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

async function fetchCar() {
  loading.value = true
  error.value = ''

  try {
    const response = await api.get(`/cars/${route.params.id}`)
    car.value = response.data
    selectedImageUrl.value = response.data.mainImageUrl || response.data.images?.[0]?.url || null
  } catch {
    error.value = 'Не вдалося завантажити автомобіль.'
  } finally {
    loading.value = false
  }
}

async function createOrder() {
  orderError.value = ''
  orderLoading.value = true

  try {
    await api.post(`/cars/${route.params.id}/orders`, {
      customerPhone: orderForm.customerPhone,
      customerComment: orderForm.customerComment
    })

    orderForm.customerPhone = ''
    orderForm.customerComment = ''
    notifySuccess('Заявку успішно створено.')
  } catch (err) {
    const message = collectErrors(err, 'Не вдалося створити заявку.')
    orderError.value = message
    notifyError(message)
  } finally {
    orderLoading.value = false
  }
}
async function addToFavorites() {
  try {
    const response = await api.post(`/cars/${route.params.id}/favorite`)
    car.value.isFavorite = response.data.isFavorite
    notifySuccess(response.data.message)
  } catch (err) {
    notifyError(err.response?.data?.message || 'Не вдалося додати авто в обране.')
  }
}

async function removeFromFavorites() {
  try {
    const response = await api.delete(`/cars/${route.params.id}/favorite`)
    car.value.isFavorite = response.data.isFavorite
    notifySuccess(response.data.message)
  } catch (err) {
    notifyError(err.response?.data?.message || 'Не вдалося прибрати авто з обраного.')
  }
}
function handleAddToComparison() {
  const result = addToComparison(car.value)

  if (result.success) {
    notifySuccess(result.message)
  } else {
    notifyError(result.message)
  }
}

function handleRemoveFromComparison() {
  const result = removeFromComparison(car.value.id)
  notifySuccess(result.message)
}

onMounted(() => {
  fetchCar()
})
</script>

<style scoped>
.car-page {
  overflow: hidden;
}

.car-hero {
  display: grid;
  grid-template-columns: 420px 1fr;
  gap: 24px;
  padding: 24px;
  background: linear-gradient(135deg, #eff6ff, #ffffff);
}

.gallery {
  display: grid;
  gap: 12px;
}

.main-image,
.car-placeholder {
  width: 100%;
  height: 300px;
  border-radius: 16px;
  background: #dbeafe;
}

.main-image {
  object-fit: cover;
}

.car-placeholder {
  display: grid;
  place-items: center;
  font-size: 90px;
}

.thumbs {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

.thumb {
  width: 72px;
  height: 58px;
  border: 2px solid transparent;
  padding: 0;
  border-radius: 10px;
  overflow: hidden;
  background: white;
}

.thumb.active {
  border-color: #2563eb;
}

.thumb img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.car-main h1 {
  font-size: 38px;
  margin: 18px 0 10px;
}

.price {
  font-size: 28px;
  font-weight: 800;
  margin: 0 0 12px;
}

.status-badge {
  display: inline-block;
  border-radius: 999px;
  padding: 8px 12px;
  font-weight: 700;
  background: #e5e7eb;
}

.status-available {
  background: #dcfce7;
  color: #166534;
}

.status-under_order {
  background: #fef3c7;
  color: #92400e;
}

.status-sold {
  background: #fee2e2;
  color: #991b1b;
}

.status-in_transit {
  background: #dbeafe;
  color: #1d4ed8;
}

.status-reserved {
  background: #ede9fe;
  color: #5b21b6;
}

.order-box {
  margin-top: 24px;
  padding: 16px;
  background: white;
  border: 1px solid #e5e7eb;
  border-radius: 14px;
}

.order-box h2 {
  margin-top: 0;
}

.content {
  padding: 24px;
  display: grid;
  gap: 24px;
}

h2 {
  margin: 0 0 14px;
}

.details-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
  gap: 14px;
}

.details-grid div {
  background: #f9fafb;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  padding: 14px;
}

.details-grid span {
  display: block;
  color: #6b7280;
  font-size: 13px;
  margin-bottom: 6px;
}

.description {
  white-space: pre-line;
  line-height: 1.7;
}

.back-btn {
  width: fit-content;
}

@media (max-width: 900px) {
  .car-hero {
    grid-template-columns: 1fr;
  }

  .car-main h1 {
    font-size: 30px;
  }
}
.favorite-actions {
  margin-top: 16px;
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}
.compare-actions {
  margin-top: 12px;
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

.compare-main-btn {
  background: #111827;
}
</style>