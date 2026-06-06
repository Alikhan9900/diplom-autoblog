<template>
  <div>
    <div class="page-head">
      <div>
        <h1 class="page-title">Повідомлення</h1>
        <p class="meta-text page-description">
          Тут відображаються оновлення по ваших заявках та доставці автомобілів.
        </p>
      </div>

      <button
          v-if="notifications.length && unreadCount"
          class="btn"
          @click="readAll"
      >
        Позначити всі як прочитані
      </button>
    </div>

    <div v-if="loading" class="message">Завантаження...</div>

    <div v-else-if="error" class="message message-error">
      {{ error }}
    </div>

    <EmptyState
        v-else-if="notifications.length === 0"
        icon="🔔"
        title="Повідомлень поки немає"
        description="Тут з’являтимуться оновлення щодо ваших заявок, статусів автомобілів і доставки."
    />

    <div v-else class="notifications-list">
      <article
          v-for="item in notifications"
          :key="item.id"
          class="card notification-card"
          :class="{ unread: !item.isRead }"
      >
        <div class="notification-main">
          <div class="notification-top">
            <span class="type-badge" :class="`type-${item.type}`">
              {{ typeLabel(item.type) }}
            </span>

            <span v-if="!item.isRead" class="unread-label">
              Нове
            </span>
          </div>

          <h2>{{ item.title }}</h2>

          <p>{{ item.message }}</p>

          <p class="meta-text">
            {{ formatDate(item.createdAt) }}
          </p>
        </div>

        <div class="notification-actions">
          <router-link
              v-if="item.relatedOrderId"
              :to="{ name: 'order-tracking', params: { id: item.relatedOrderId } }"
              class="btn"
          >
            Перейти до трекінгу
          </router-link>

          <router-link
              v-else-if="item.relatedCarId"
              :to="{ name: 'car-details', params: { id: item.relatedCarId } }"
              class="btn"
          >
            Перейти до авто
          </router-link>

          <button
              v-if="!item.isRead"
              class="btn read-btn"
              @click="readOne(item.id)"
          >
            Прочитано
          </button>
        </div>
      </article>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { useNotificationsApi } from '../composables/notificationsApi'
import { useNotifications } from '../composables/notifications'
import EmptyState from '../components/EmptyState.vue'

const {
  notifications,
  unreadCount,
  fetchNotifications,
  markAsRead,
  markAllAsRead
} = useNotificationsApi()

const { notifySuccess, notifyError } = useNotifications()

const loading = ref(true)
const error = ref('')

function formatDate(date) {
  if (!date) return ''
  return new Date(date).toLocaleString('uk-UA')
}

function typeLabel(type) {
  const labels = {
    order: 'Заявка',
    delivery: 'Доставка',
    system: 'Система'
  }

  return labels[type] || 'Повідомлення'
}

async function loadNotifications() {
  loading.value = true
  error.value = ''

  try {
    await fetchNotifications()
  } catch {
    error.value = 'Не вдалося завантажити повідомлення.'
  } finally {
    loading.value = false
  }
}

async function readOne(id) {
  try {
    await markAsRead(id)
    notifySuccess('Повідомлення прочитано.')
  } catch {
    notifyError('Не вдалося оновити повідомлення.')
  }
}

async function readAll() {
  try {
    await markAllAsRead()
    notifySuccess('Усі повідомлення прочитані.')
  } catch {
    notifyError('Не вдалося оновити повідомлення.')
  }
}

onMounted(() => {
  loadNotifications()
})
</script>

<style scoped>
.page-head {
  display: flex;
  justify-content: space-between;
  gap: 18px;
  align-items: flex-start;
  margin-bottom: 24px;
}

.page-description {
  margin-top: -10px;
  line-height: 1.6;
}

.notifications-list {
  display: grid;
  gap: 16px;
}

.notification-card {
  padding: 20px;
  display: flex;
  justify-content: space-between;
  gap: 18px;
  align-items: flex-start;
  border-left: 5px solid transparent;
}

.notification-card.unread {
  border-left-color: #2563eb;
  background: #eff6ff;
}

.notification-top {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
  margin-bottom: 10px;
}

.type-badge,
.unread-label {
  display: inline-flex;
  border-radius: 999px;
  padding: 6px 10px;
  font-size: 13px;
  font-weight: 700;
}

.type-order {
  background: #dbeafe;
  color: #1d4ed8;
}

.type-delivery {
  background: #dcfce7;
  color: #166534;
}

.type-system {
  background: #f3f4f6;
  color: #374151;
}

.unread-label {
  background: #2563eb;
  color: white;
}

.notification-card h2 {
  margin: 0 0 8px;
}

.notification-card p {
  line-height: 1.6;
}

.notification-actions {
  display: flex;
  gap: 10px;
  flex-direction: column;
}

.read-btn {
  background: #111827;
}

@media (max-width: 768px) {
  .page-head,
  .notification-card {
    flex-direction: column;
  }

  .notification-actions {
    width: 100%;
  }
}
</style>