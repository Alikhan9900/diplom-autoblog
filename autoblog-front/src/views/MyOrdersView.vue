<template>
  <div>
    <h1 class="page-title">Мої заявки</h1>

    <div v-if="loading" class="message">Завантаження...</div>
    <div v-else-if="error" class="message message-error">{{ error }}</div>
    <div v-else-if="orders.length === 0" class="message">
      У тебе поки немає заявок на авто.
    </div>

    <div v-else class="orders-list">
      <article
          v-for="order in orders"
          :key="order.id"
          class="card order-card"
      >
        <div>
          <span class="status-badge" :class="`status-${order.status}`">
            {{ order.statusLabel }}
          </span>

          <h2>
            {{ order.car?.brand }} {{ order.car?.model }} {{ order.car?.year }}
          </h2>

          <p class="meta-text">
            {{ formatPrice(order.car?.price, order.car?.currency) }}
            · Заявка створена: {{ formatDate(order.createdAt) }}
          </p>

          <p v-if="order.customerComment" class="comment">
            <strong>Мій коментар:</strong> {{ order.customerComment }}
          </p>

          <p v-if="order.adminComment" class="comment">
            <strong>Коментар адміністратора:</strong> {{ order.adminComment }}
          </p>
        </div>

        <div class="order-buttons">
          <router-link
              v-if="order.car"
              :to="{ name: 'car-details', params: { id: order.car.id } }"
              class="btn"
          >
            Переглянути авто
          </router-link>

          <router-link
              :to="{ name: 'order-tracking', params: { id: order.id } }"
              class="btn"
          >
            Трекінг доставки
          </router-link>
        </div>
      </article>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import api from '../api/axios'

const orders = ref([])
const loading = ref(true)
const error = ref('')

function formatPrice(price, currency) {
  if (!price) return 'Ціна не вказана'
  return `${Number(price).toLocaleString('uk-UA')} ${currency || 'USD'}`
}

function formatDate(date) {
  if (!date) return ''
  return new Date(date).toLocaleString('uk-UA')
}

async function fetchOrders() {
  loading.value = true
  error.value = ''

  try {
    const response = await api.get('/my-orders')
    orders.value = response.data
  } catch {
    error.value = 'Не вдалося завантажити заявки.'
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  fetchOrders()
})
</script>

<style scoped>
.orders-list {
  display: grid;
  gap: 18px;
}

.order-buttons {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.order-card {
  padding: 20px;
  display: flex;
  justify-content: space-between;
  gap: 18px;
  align-items: center;
}

.order-card h2 {
  margin: 12px 0 8px;
}

.comment {
  line-height: 1.6;
}

.status-badge {
  display: inline-block;
  border-radius: 999px;
  padding: 7px 11px;
  font-weight: 700;
  background: #e5e7eb;
}

.status-new {
  background: #dbeafe;
  color: #1d4ed8;
}

.status-processing {
  background: #fef3c7;
  color: #92400e;
}

.status-approved {
  background: #dcfce7;
  color: #166534;
}

.status-cancelled {
  background: #fee2e2;
  color: #991b1b;
}

.status-completed {
  background: #ede9fe;
  color: #5b21b6;
}

@media (max-width: 768px) {
  .order-card {
    flex-direction: column;
    align-items: stretch;
  }
}
</style>