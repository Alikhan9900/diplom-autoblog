<template>
  <div>
    <h1 class="page-title">Трекінг доставки</h1>

    <div v-if="loading" class="message">Завантаження...</div>

    <div v-else-if="error" class="message message-error">
      {{ error }}
    </div>

    <div v-else-if="tracking" class="grid">
      <section class="card tracking-card">
        <h2>Поточний етап: {{ tracking.currentStageLabel }}</h2>

        <p class="meta-text" v-if="tracking.estimatedDeliveryDate">
          Орієнтовна дата доставки: {{ tracking.estimatedDeliveryDate }}
        </p>

        <p v-if="tracking.note" class="note">
          {{ tracking.note }}
        </p>

        <DeliveryTimeline
            :stages="tracking.stages"
            :current-stage="tracking.currentStage"
        />
      </section>

      <section class="card tracking-card">
        <h2>Історія оновлень</h2>

        <div v-if="tracking.history.length === 0" class="message">
          Оновлень доставки поки немає.
        </div>

        <div v-else class="history-list">
          <div
              v-for="item in tracking.history"
              :key="item.id"
              class="history-item"
          >
            <div class="stage-history-head">
              <strong>{{ item.stageLabel }}</strong>

              <StatusBadge
                  :status="item.status"
                  :label="item.statusLabel"
              />
            </div>

            <p v-if="item.description" class="description">
              {{ item.description }}
            </p>

            <p class="meta-text">
              {{ formatDate(item.createdAt) }}
              <span v-if="item.createdBy">
                · {{ item.createdBy.name }}
              </span>
            </p>
          </div>
        </div>
      </section>

      <router-link to="/my-orders" class="btn back-btn">
        Назад до моїх заявок
      </router-link>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import api from '../api/axios'
import DeliveryTimeline from '../components/DeliveryTimeline.vue'
import StatusBadge from '../components/StatusBadge.vue'

const route = useRoute()

const tracking = ref(null)
const loading = ref(true)
const error = ref('')

function formatDate(date) {
  if (!date) return ''
  return new Date(date).toLocaleString('uk-UA')
}

async function fetchTracking() {
  loading.value = true
  error.value = ''

  try {
    const response = await api.get(`/orders/${route.params.id}/tracking`)
    tracking.value = response.data
  } catch (err) {
    error.value = err.response?.data?.message || 'Не вдалося завантажити трекінг.'
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  fetchTracking()
})
</script>

<style scoped>
.tracking-card {
  padding: 24px;
}

.tracking-card h2 {
  margin-top: 0;
  margin-bottom: 12px;
}

.note {
  line-height: 1.6;
  padding: 12px;
  border-radius: 12px;
  background: #f9fafb;
  border: 1px solid #e5e7eb;
}

.history-list {
  display: grid;
  gap: 12px;
}

.history-item {
  padding: 14px;
  border-radius: 12px;
  border: 1px solid #e5e7eb;
  background: #f9fafb;
}

.description {
  line-height: 1.6;
}

.back-btn {
  width: fit-content;
}

.stage-history-head {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  align-items: center;
  flex-wrap: wrap;
}
</style>