<template>
  <div>
    <h1 class="page-title">Аналітика майданчика</h1>

    <router-link to="/admin" class="admin-back-link">
      ← Назад в адмін-панель
    </router-link>

    <div v-if="loading" class="message">Завантаження...</div>

    <div v-else-if="error" class="message message-error">
      {{ error }}
    </div>

    <div v-else-if="analytics" class="analytics-page">
      <section class="stats-grid">
        <div class="card stat-card">
          <span>Авто всього</span>
          <strong>{{ analytics.cars.total }}</strong>
        </div>

        <div class="card stat-card">
          <span>Заявок всього</span>
          <strong>{{ analytics.orders.total }}</strong>
        </div>

        <div class="card stat-card">
          <span>Середній термін на майданчику</span>
          <strong>{{ analytics.cars.averageDaysOnLot }} дн.</strong>
        </div>

        <div class="card stat-card">
          <span>Середній термін продажу</span>
          <strong>{{ analytics.cars.averageDaysToSell }} дн.</strong>
        </div>
      </section>

      <section class="grid-two">
        <div class="card analytics-card">
          <h2>Авто за статусами</h2>

          <div v-if="analytics.cars.byStatus.length === 0" class="message">
            Немає даних.
          </div>

          <div v-else class="rows-list">
            <div
                v-for="item in analytics.cars.byStatus"
                :key="item.status"
                class="row-item"
            >
              <span>{{ item.label }}</span>
              <strong>{{ item.count }}</strong>
            </div>
          </div>
        </div>

        <div class="card analytics-card">
          <h2>Заявки за статусами</h2>

          <div v-if="analytics.orders.byStatus.length === 0" class="message">
            Немає даних.
          </div>

          <div v-else class="rows-list">
            <div
                v-for="item in analytics.orders.byStatus"
                :key="item.status"
                class="row-item"
            >
              <span>{{ item.label }}</span>
              <strong>{{ item.count }}</strong>
            </div>
          </div>
        </div>
      </section>

      <section class="grid-two">
        <div class="card analytics-card">
          <h2>Популярні марки</h2>

          <div v-if="analytics.cars.popularBrands.length === 0" class="message">
            Немає даних.
          </div>

          <div v-else class="bars-list">
            <div
                v-for="item in analytics.cars.popularBrands"
                :key="item.name"
                class="bar-row"
            >
              <div class="bar-top">
                <span>{{ item.name }}</span>
                <strong>{{ item.count }}</strong>
              </div>

              <div class="bar-track">
                <div
                    class="bar-fill"
                    :style="{ width: getPercent(item.count, maxBrandCount) + '%' }"
                ></div>
              </div>
            </div>
          </div>
        </div>

        <div class="card analytics-card">
          <h2>Популярні моделі</h2>

          <div v-if="analytics.cars.popularModels.length === 0" class="message">
            Немає даних.
          </div>

          <div v-else class="bars-list">
            <div
                v-for="item in analytics.cars.popularModels"
                :key="item.name"
                class="bar-row"
            >
              <div class="bar-top">
                <span>{{ item.name }}</span>
                <strong>{{ item.count }}</strong>
              </div>

              <div class="bar-track">
                <div
                    class="bar-fill"
                    :style="{ width: getPercent(item.count, maxModelCount) + '%' }"
                ></div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <section class="card analytics-card">
        <h2>Останні заявки</h2>

        <div v-if="analytics.orders.latest.length === 0" class="message">
          Заявок поки немає.
        </div>

        <div v-else class="latest-list">
          <div
              v-for="order in analytics.orders.latest"
              :key="order.id"
              class="latest-item"
          >
            <div>
              <strong>
                {{ order.car?.brand }} {{ order.car?.model }} {{ order.car?.year }}
              </strong>

              <p class="meta-text">
                Клієнт: {{ order.user?.name || 'Невідомо' }}
                ·
                {{ order.statusLabel }}
                ·
                {{ formatDate(order.createdAt) }}
              </p>
            </div>

            <router-link
                :to="{ name: 'admin-order-tracking', params: { id: order.id } }"
                class="btn"
            >
              Доставка
            </router-link>
          </div>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import api from '../api/axios'

const analytics = ref(null)
const loading = ref(true)
const error = ref('')

const maxBrandCount = computed(() => {
  if (!analytics.value?.cars.popularBrands.length) return 1
  return Math.max(...analytics.value.cars.popularBrands.map((item) => item.count))
})

const maxModelCount = computed(() => {
  if (!analytics.value?.cars.popularModels.length) return 1
  return Math.max(...analytics.value.cars.popularModels.map((item) => item.count))
})

function getPercent(value, max) {
  if (!max) return 0
  return Math.max(8, Math.round((value / max) * 100))
}

function formatDate(date) {
  if (!date) return ''
  return new Date(date).toLocaleString('uk-UA')
}

async function fetchAnalytics() {
  loading.value = true
  error.value = ''

  try {
    const response = await api.get('/admin/analytics')
    analytics.value = response.data
  } catch {
    error.value = 'Не вдалося завантажити аналітику.'
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  fetchAnalytics()
})
</script>

<style scoped>
.analytics-page {
  display: grid;
  gap: 22px;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
  gap: 16px;
}

.stat-card {
  padding: 22px;
}

.stat-card span {
  display: block;
  color: #6b7280;
  margin-bottom: 10px;
}

.stat-card strong {
  font-size: 30px;
}

.grid-two {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 22px;
}

.analytics-card {
  padding: 24px;
}

.analytics-card h2 {
  margin-top: 0;
  margin-bottom: 16px;
}

.rows-list {
  display: grid;
  gap: 10px;
}

.row-item {
  display: flex;
  justify-content: space-between;
  gap: 16px;
  padding: 12px 14px;
  border: 1px solid #e5e7eb;
  background: #f9fafb;
  border-radius: 12px;
}

.bars-list {
  display: grid;
  gap: 14px;
}

.bar-row {
  display: grid;
  gap: 8px;
}

.bar-top {
  display: flex;
  justify-content: space-between;
  gap: 12px;
}

.bar-track {
  height: 10px;
  border-radius: 999px;
  background: #e5e7eb;
  overflow: hidden;
}

.bar-fill {
  height: 100%;
  border-radius: 999px;
  background: #2563eb;
}

.latest-list {
  display: grid;
  gap: 12px;
}

.latest-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
  padding: 14px;
  border-radius: 14px;
  background: #f9fafb;
  border: 1px solid #e5e7eb;
}

.latest-item p {
  margin-bottom: 0;
}

@media (max-width: 900px) {
  .grid-two {
    grid-template-columns: 1fr;
  }

  .latest-item {
    flex-direction: column;
    align-items: stretch;
  }
}
.admin-back-link {
  display: inline-block;
  margin-bottom: 18px;
  color: #2563eb;
  font-weight: 600;
}
</style>