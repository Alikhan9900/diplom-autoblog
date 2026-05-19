<template>
  <div>
    <h1 class="page-title">Заявки на автомобілі</h1>

    <router-link to="/admin" class="admin-back-link">
      ← Назад в адмін-панель
    </router-link>

    <div class="card filters">
      <select v-model="selectedStatus" class="select" @change="fetchOrders">
        <option value="">Усі заявки</option>
        <option value="new">Нові</option>
        <option value="processing">В обробці</option>
        <option value="approved">Підтверджені</option>
        <option value="cancelled">Скасовані</option>
        <option value="completed">Завершені</option>
      </select>
    </div>

    <div v-if="loading" class="message">Завантаження...</div>
    <div v-else-if="error" class="message message-error">{{ error }}</div>
    <div v-else-if="orders.length === 0" class="message">
      Заявок поки немає.
    </div>

    <div v-else class="orders-list">
      <article
          v-for="order in orders"
          :key="order.id"
          class="card order-card"
      >
        <div class="order-main">
          <span class="status-badge" :class="`status-${order.status}`">
            {{ order.statusLabel }}
          </span>

          <h2>
            {{ order.car?.brand }} {{ order.car?.model }} {{ order.car?.year }}
          </h2>

          <p class="meta-text">
            Клієнт: {{ order.user?.name }} · {{ order.user?.email }}
          </p>

          <p class="meta-text">
            Телефон: {{ order.customerPhone }}
          </p>

          <p class="meta-text">
            Створено: {{ formatDate(order.createdAt) }}
          </p>

          <p v-if="order.customerComment" class="comment">
            <strong>Коментар клієнта:</strong> {{ order.customerComment }}
          </p>

          <p v-if="order.adminComment" class="comment">
            <strong>Коментар адміністратора:</strong> {{ order.adminComment }}
          </p>
        </div>

        <div class="order-actions">
          <select v-model="order.editStatus" class="select">
            <option value="new">Нова заявка</option>
            <option value="processing">В обробці</option>
            <option value="approved">Підтверджено</option>
            <option value="cancelled">Скасовано</option>
            <option value="completed">Завершено</option>
          </select>

          <textarea
              v-model="order.editAdminComment"
              class="textarea small-textarea"
              placeholder="Коментар адміністратора"
          ></textarea>

          <button @click="updateOrderStatus(order)" class="btn">
            Оновити статус
          </button>

          <router-link
              :to="{ name: 'admin-order-tracking', params: { id: order.id } }"
              class="btn"
          >
            Доставка
          </router-link>

          <router-link
              v-if="order.car"
              :to="{ name: 'car-details', params: { id: order.car.id } }"
              class="btn"
          >
            Переглянути авто
          </router-link>
        </div>
      </article>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import api from '../api/axios'
import { useNotifications } from '../composables/notifications'

const orders = ref([])
const loading = ref(true)
const error = ref('')
const selectedStatus = ref('')

const { notifySuccess, notifyError } = useNotifications()

function formatDate(date) {
  if (!date) return ''
  return new Date(date).toLocaleString('uk-UA')
}

async function fetchOrders() {
  loading.value = true
  error.value = ''

  try {
    const query = selectedStatus.value ? `?status=${selectedStatus.value}` : ''
    const response = await api.get(`/admin/orders${query}`)

    orders.value = response.data.items.map((order) => ({
      ...order,
      editStatus: order.status,
      editAdminComment: order.adminComment || ''
    }))
  } catch {
    error.value = 'Не вдалося завантажити заявки.'
  } finally {
    loading.value = false
  }
}

async function updateOrderStatus(order) {
  try {
    await api.patch(`/admin/orders/${order.id}/status`, {
      status: order.editStatus,
      adminComment: order.editAdminComment
    })

    notifySuccess('Статус заявки оновлено.')
    await fetchOrders()
  } catch (err) {
    notifyError(err.response?.data?.message || 'Не вдалося оновити статус заявки.')
  }
}

onMounted(() => {
  fetchOrders()
})
</script>

<style scoped>
.filters {
  padding: 16px;
  margin-bottom: 20px;
}

.orders-list {
  display: grid;
  gap: 18px;
}

.order-card {
  padding: 20px;
  display: grid;
  grid-template-columns: 1.2fr 0.8fr;
  gap: 20px;
}

.order-main h2 {
  margin: 12px 0 8px;
}

.order-actions {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.small-textarea {
  min-height: 100px;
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

@media (max-width: 900px) {
  .order-card {
    grid-template-columns: 1fr;
  }
}
.admin-back-link {
  display: inline-block;
  margin-bottom: 18px;
  color: #2563eb;
  font-weight: 600;
}
</style>