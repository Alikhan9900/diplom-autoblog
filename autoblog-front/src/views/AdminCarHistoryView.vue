<template>
  <div>
    <h1 class="page-title">Історія автомобіля</h1>

    <div v-if="loading" class="message">Завантаження...</div>
    <div v-else-if="error" class="message message-error">{{ error }}</div>

    <div v-else-if="car" class="grid">
      <section class="card car-summary">
        <div>
          <h2>{{ car.brand }} {{ car.model }} {{ car.year }}</h2>
          <p class="meta-text">
            {{ car.statusLabel }} · {{ formatPrice(car.price, car.currency) }} · На майданчику {{ car.daysOnLot }} дн.
          </p>
        </div>

        <div class="summary-actions">
          <router-link
              :to="{ name: 'car-details', params: { id: car.id } }"
              class="btn"
          >
            Перегляд
          </router-link>

          <router-link
              :to="{ name: 'admin-car-edit', params: { id: car.id } }"
              class="btn"
          >
            Редагувати
          </router-link>
        </div>
      </section>

      <section class="card history-card">
        <h2>Додати власника</h2>

        <form class="form" @submit.prevent="addOwnerHistory">
          <div class="form-grid">
            <input
                v-model="ownerForm.ownerName"
                class="input"
                placeholder="Ім’я / назва власника *"
            />

            <input
                v-model="ownerForm.ownerPhone"
                class="input"
                placeholder="Телефон"
            />

            <input
                v-model="ownerForm.startDate"
                class="input"
                type="date"
            />

            <input
                v-model="ownerForm.endDate"
                class="input"
                type="date"
            />
          </div>

          <textarea
              v-model="ownerForm.comment"
              class="textarea"
              placeholder="Коментар"
          ></textarea>

          <button type="submit" class="btn" :disabled="ownerLoading">
            {{ ownerLoading ? 'Додавання...' : 'Додати власника' }}
          </button>
        </form>

        <div v-if="ownerError" class="message message-error">
          {{ ownerError }}
        </div>
      </section>

      <section class="card history-card">
        <h2>Історія цін</h2>

        <div v-if="history.priceHistory.length === 0" class="message">
          Історія зміни ціни поки порожня.
        </div>

        <div v-else class="history-list">
          <div
              v-for="item in history.priceHistory"
              :key="item.id"
              class="history-item"
          >
            <div>
              <strong>
                {{ formatPrice(item.oldPrice, item.currency) }}
                →
                {{ formatPrice(item.newPrice, item.currency) }}
              </strong>

              <p class="meta-text">
                Змінив:
                {{ item.changedBy?.name || 'Невідомо' }}
                ·
                {{ formatDateTime(item.changedAt) }}
              </p>
            </div>
          </div>
        </div>
      </section>

      <section class="card history-card">
        <h2>Історія статусів</h2>

        <div v-if="history.statusHistory.length === 0" class="message">
          Історія зміни статусів поки порожня.
        </div>

        <div v-else class="history-list">
          <div
              v-for="item in history.statusHistory"
              :key="item.id"
              class="history-item"
          >
            <div>
              <div class="status-change-row">
                <StatusBadge
                    :status="item.oldStatus"
                    :label="statusLabel(item.oldStatus)"
                />

                <span>→</span>

                <StatusBadge
                    :status="item.newStatus"
                    :label="statusLabel(item.newStatus)"
                />
              </div>

              <p v-if="item.comment" class="comment">
                {{ item.comment }}
              </p>

              <p class="meta-text">
                Змінив:
                {{ item.changedBy?.name || 'Невідомо' }}
                ·
                {{ formatDateTime(item.changedAt) }}
              </p>
            </div>
          </div>
        </div>
      </section>

      <section class="card history-card">
        <h2>Історія власників</h2>

        <div v-if="history.ownerHistory.length === 0" class="message">
          Історія власників поки порожня.
        </div>

        <div v-else class="history-list">
          <div
              v-for="item in history.ownerHistory"
              :key="item.id"
              class="history-item"
          >
            <div>
              <strong>{{ item.ownerName }}</strong>

              <p class="meta-text">
                Телефон: {{ item.ownerPhone || '—' }}
              </p>

              <p class="meta-text">
                Період:
                {{ item.startDate || '—' }}
                —
                {{ item.endDate || 'поточний' }}
              </p>

              <p v-if="item.comment" class="comment">
                {{ item.comment }}
              </p>

              <p class="meta-text">
                Додав:
                {{ item.createdBy?.name || 'Невідомо' }}
                ·
                {{ formatDateTime(item.createdAt) }}
              </p>
            </div>
          </div>
        </div>
      </section>

      <router-link :to="{ name: 'admin-cars' }" class="btn back-btn">
        Назад до списку авто
      </router-link>
    </div>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { useRoute } from 'vue-router'
import api from '../api/axios'
import { useNotifications } from '../composables/notifications'
import StatusBadge from '../components/StatusBadge.vue'

const route = useRoute()
const { notifySuccess, notifyError } = useNotifications()

const car = ref(null)
const loading = ref(true)
const error = ref('')
const ownerLoading = ref(false)
const ownerError = ref('')

const history = reactive({
  priceHistory: [],
  statusHistory: [],
  ownerHistory: []
})

const ownerForm = reactive({
  ownerName: '',
  ownerPhone: '',
  startDate: new Date().toISOString().slice(0, 10),
  endDate: '',
  comment: ''
})

function formatPrice(price, currency) {
  return `${Number(price).toLocaleString('uk-UA')} ${currency || 'USD'}`
}

function formatDateTime(date) {
  if (!date) return ''
  return new Date(date).toLocaleString('uk-UA')
}

function statusLabel(status) {
  const labels = {
    available: 'В наявності',
    under_order: 'Під замовлення',
    sold: 'Продано',
    in_transit: 'В дорозі',
    reserved: 'Заброньовано'
  }

  return labels[status] || status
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
  const response = await api.get(`/cars/${route.params.id}`)
  car.value = response.data
}

async function fetchHistory() {
  const response = await api.get(`/cars/${route.params.id}/history`)
  history.priceHistory = response.data.priceHistory
  history.statusHistory = response.data.statusHistory
  history.ownerHistory = response.data.ownerHistory
}

async function loadPage() {
  loading.value = true
  error.value = ''

  try {
    await Promise.all([
      fetchCar(),
      fetchHistory()
    ])
  } catch {
    error.value = 'Не вдалося завантажити історію авто.'
  } finally {
    loading.value = false
  }
}

async function addOwnerHistory() {
  ownerError.value = ''
  ownerLoading.value = true

  try {
    await api.post(`/cars/${route.params.id}/owner-history`, {
      ownerName: ownerForm.ownerName,
      ownerPhone: ownerForm.ownerPhone,
      startDate: ownerForm.startDate,
      endDate: ownerForm.endDate || null,
      comment: ownerForm.comment
    })

    ownerForm.ownerName = ''
    ownerForm.ownerPhone = ''
    ownerForm.startDate = new Date().toISOString().slice(0, 10)
    ownerForm.endDate = ''
    ownerForm.comment = ''

    notifySuccess('Запис про власника додано.')
    await fetchHistory()
  } catch (err) {
    const message = collectErrors(err, 'Не вдалося додати власника.')
    ownerError.value = message
    notifyError(message)
  } finally {
    ownerLoading.value = false
  }
}

onMounted(() => {
  loadPage()
})
</script>

<style scoped>
.car-summary {
  padding: 20px;
  display: flex;
  justify-content: space-between;
  gap: 18px;
  align-items: center;
}

.car-summary h2 {
  margin: 0 0 8px;
}

.summary-actions {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

.history-card {
  padding: 24px;
}

.history-card h2 {
  margin-top: 0;
  margin-bottom: 16px;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 12px;
}

.history-list {
  display: grid;
  gap: 12px;
}

.history-item {
  border: 1px solid #e5e7eb;
  background: #f9fafb;
  border-radius: 12px;
  padding: 14px;
}

.comment {
  margin: 8px 0;
  line-height: 1.6;
}

.back-btn {
  width: fit-content;
}

@media (max-width: 768px) {
  .car-summary {
    flex-direction: column;
    align-items: stretch;
  }

  .form-grid {
    grid-template-columns: 1fr;
  }
}

.status-change-row {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
  margin-bottom: 8px;
}
</style>