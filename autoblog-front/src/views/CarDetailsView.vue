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
        <StatusBadge
            :status="car.status"
            :label="car.statusLabel"
        />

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
      </div>
    </div>

    <div class="content">
      <section>
        <h2>Технічні параметри</h2>

        <div class="details-grid">
          <div class="detail-item vin-detail">
            <span>VIN</span>

            <strong class="vin-code">
              {{ car.vin || '—' }}
            </strong>

            <button
                v-if="car.vin"
                class="copy-vin-btn"
                type="button"
                @click="copyVin"
            >
              Скопіювати
            </button>
          </div>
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

      <section class="similar-section">
        <div class="section-head">
          <div>
            <h2>Схожі автомобілі</h2>
            <p class="meta-text">
              Інші авто цієї ж марки або з подібним типом кузова.
            </p>
          </div>

          <router-link to="/cars" class="section-link">
            Усі авто →
          </router-link>
        </div>

        <div v-if="similarLoading" class="message">
          Завантаження схожих авто...
        </div>

        <div v-else-if="similarCars.length === 0" class="message">
          Схожих автомобілів поки не знайдено.
        </div>

        <div v-else class="similar-grid">
          <CarCard
              v-for="similarCar in similarCars"
              :key="similarCar.id"
              :car="similarCar"
          />
        </div>
      </section>

      <section class="order-cta">
        <div>
          <h2>Зацікавив цей автомобіль?</h2>

          <p v-if="car.status === 'sold'">
            Цей автомобіль уже продано. Ви можете переглянути інші доступні авто в каталозі.
          </p>

          <p v-else-if="car.hasUserOrder">
            Ви вже залишили заявку на цей автомобіль. Перейдіть до розділу заявок,
            щоб переглянути її статус.
          </p>

          <p v-else>
            Залиште заявку, і менеджер автомобільного майданчика зв’яжеться з вами
            для уточнення деталей, огляду авто або оформлення замовлення.
          </p>
        </div>

        <router-link
            v-if="car.status === 'sold'"
            to="/cars"
            class="btn order-main-btn"
        >
          Перейти до каталогу
        </router-link>

        <router-link
            v-else-if="car.hasUserOrder"
            to="/my-orders"
            class="btn order-main-btn"
        >
          Перейти до моїх заявок
        </router-link>

        <button
            v-else-if="isAuthenticated"
            class="btn order-main-btn"
            @click="openOrderModal"
        >
          Залишити заявку
        </button>

        <router-link
            v-else
            to="/login"
            class="btn order-main-btn"
        >
          Увійти, щоб залишити заявку
        </router-link>
      </section>

      <router-link to="/cars" class="btn back-btn">
        Назад до каталогу
      </router-link>
    </div>
  </div>
  <div
      v-if="isOrderModalOpen"
      class="modal-overlay"
      @click.self="closeOrderModal"
  >
    <div class="modal-card">
      <button class="modal-close" @click="closeOrderModal">
        ×
      </button>

      <h2>Залишити заявку на авто</h2>

      <p class="modal-text">
        Вкажіть номер телефону у форматі +380XXXXXXXXX.
        Коментар можна залишити за бажанням.
      </p>

      <form class="form" @submit.prevent="createOrder">
        <label class="field-label">
          Номер телефону *
        </label>

        <input
            v-model="orderForm.customerPhone"
            class="input"
            placeholder="+380991112233"
        />

        <label class="field-label">
          Коментар
        </label>

        <textarea
            v-model="orderForm.customerComment"
            class="textarea"
            maxlength="1000"
            placeholder="Наприклад: хочу уточнити комплектацію, можливість огляду або умови доставки"
        ></textarea>

        <div class="comment-counter">
          {{ orderForm.customerComment.length }}/1000
        </div>

        <div v-if="orderError" class="message message-error">
          {{ orderError }}
        </div>

        <div v-if="orderSuccess" class="message message-success">
          {{ orderSuccess }}
        </div>

        <div class="modal-actions">
          <button
              type="button"
              class="btn cancel-btn"
              @click="closeOrderModal"
          >
            Скасувати
          </button>

          <button
              type="submit"
              class="btn"
              :disabled="orderLoading"
          >
            {{ orderLoading ? 'Надсилання...' : 'Відправити заявку' }}
          </button>
        </div>
      </form>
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
import CarCard from '../components/CarCard.vue'
import StatusBadge from '../components/StatusBadge.vue'


const route = useRoute()
const { isAuthenticated } = useAuth()
const { notifySuccess, notifyError } = useNotifications()
const { isInComparison, addToComparison, removeFromComparison } = useComparison()

const car = ref(null)
const loading = ref(true)
const error = ref('')
const selectedImageUrl = ref(null)
const similarCars = ref([])
const similarLoading = ref(false)

const orderLoading = ref(false)
const orderError = ref('')
const isOrderModalOpen = ref(false)
const orderSuccess = ref('')

const orderForm = reactive({
  customerPhone: '',
  customerComment: ''
})

async function fetchSimilarCars() {
  similarLoading.value = true

  try {
    const response = await api.get(`/cars/${route.params.id}/similar`)
    similarCars.value = response.data
  } catch {
    similarCars.value = []
  } finally {
    similarLoading.value = false
  }
}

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

function validateOrderForm() {
  const errors = []

  const phoneRegex = /^\+380\d{9}$/

  if (!orderForm.customerPhone.trim()) {
    errors.push('Введіть номер телефону.')
  } else if (!phoneRegex.test(orderForm.customerPhone.trim())) {
    errors.push('Номер телефону має бути у форматі +380XXXXXXXXX.')
  }

  if (
      orderForm.customerComment.trim() &&
      orderForm.customerComment.trim().length < 10
  ) {
    errors.push('Коментар має містити мінімум 10 символів.')
  }

  if (orderForm.customerComment.length > 1000) {
    errors.push('Коментар не повинен перевищувати 1000 символів.')
  }

  return errors
}

async function createOrder() {
  orderError.value = ''
  orderSuccess.value = ''

  const validationErrors = validateOrderForm()

  if (validationErrors.length > 0) {
    orderError.value = validationErrors.join(' ')
    return
  }

  orderLoading.value = true

  try {
    const response = await api.post(`/cars/${route.params.id}/orders`, {
      customerPhone: orderForm.customerPhone.trim(),
      customerComment: orderForm.customerComment.trim()
    })

    orderForm.customerPhone = ''
    orderForm.customerComment = ''

    orderSuccess.value = response.data.message
    notifySuccess(response.data.message)

    car.value.hasUserOrder = true
    car.value.userOrderId = response.data.order.id
    car.value.canCreateOrder = false

    setTimeout(() => {
      closeOrderModal()
    }, 700)
  } catch (err) {
    const message = collectErrors(err, 'Не вдалося створити заявку.')

    if (err.response?.data?.orderId) {
      car.value.hasUserOrder = true
      car.value.userOrderId = err.response.data.orderId
      car.value.canCreateOrder = false
    }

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

function openOrderModal() {
  orderError.value = ''
  orderSuccess.value = ''
  isOrderModalOpen.value = true
}

function closeOrderModal() {
  isOrderModalOpen.value = false
  orderError.value = ''
  orderSuccess.value = ''
}

async function copyVin() {
  if (!car.value?.vin) {
    notifyError('VIN відсутній.')
    return
  }

  try {
    await navigator.clipboard.writeText(car.value.vin)
    notifySuccess('VIN скопійовано.')
  } catch {
    notifyError('Не вдалося скопіювати VIN.')
  }
}

onMounted(async () => {
  await fetchCar()
  await fetchSimilarCars()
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

.order-cta {
  padding: 22px;
  border-radius: 16px;
  background: linear-gradient(135deg, #eff6ff, #ffffff);
  border: 1px solid #dbeafe;
  display: flex;
  justify-content: space-between;
  gap: 20px;
  align-items: center;
}

.order-cta h2 {
  margin: 0 0 8px;
}

.order-cta p {
  margin: 0;
  color: #4b5563;
  line-height: 1.6;
}

.order-main-btn {
  white-space: nowrap;
}

.modal-overlay {
  position: fixed;
  inset: 0;
  z-index: 3000;
  background: rgba(17, 24, 39, 0.62);
  display: grid;
  place-items: center;
  padding: 18px;
}

.modal-card {
  width: min(520px, 100%);
  position: relative;
  background: white;
  border-radius: 18px;
  padding: 26px;
  box-shadow: 0 24px 60px rgba(0, 0, 0, 0.25);
}

.modal-card h2 {
  margin: 0 0 10px;
}

.modal-text {
  margin: 0 0 18px;
  color: #6b7280;
  line-height: 1.6;
}

.modal-close {
  position: absolute;
  top: 12px;
  right: 14px;
  border: none;
  background: #f3f4f6;
  width: 34px;
  height: 34px;
  border-radius: 10px;
  font-size: 22px;
  cursor: pointer;
}

.field-label {
  font-weight: 700;
  margin-bottom: -8px;
}

.comment-counter {
  text-align: right;
  color: #6b7280;
  font-size: 13px;
  margin-top: -10px;
}

.modal-actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  flex-wrap: wrap;
}

.cancel-btn {
  background: #6b7280;
}

@media (max-width: 768px) {
  .order-cta {
    flex-direction: column;
    align-items: stretch;
  }

  .order-main-btn {
    width: 100%;
    justify-content: center;
  }
}
.copy-vin-btn {
  width: fit-content;
  border: none;
  border-radius: 8px;
  padding: 7px 10px;
  background: #111827;
  color: white;
  font-size: 13px;
  cursor: pointer;
}

.copy-vin-btn:hover {
  background: #374151;
}

@media (max-width: 768px) {
  .vin-detail {
    grid-column: auto;
  }
}

.similar-section {
  display: grid;
  gap: 18px;
}

.section-head {
  display: flex;
  justify-content: space-between;
  gap: 18px;
  align-items: flex-end;
}

.section-head h2 {
  margin: 0 0 6px;
}

.section-link {
  color: #2563eb;
  font-weight: 700;
}

.similar-grid {
  display: grid;
  gap: 22px;
  grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
}

@media (max-width: 768px) {
  .section-head {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>