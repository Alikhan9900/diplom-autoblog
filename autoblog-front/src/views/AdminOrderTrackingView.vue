<template>
  <div>
    <h1 class="page-title">Керування доставкою</h1>

    <div v-if="loading" class="message">Завантаження...</div>

    <div v-else class="grid">
      <section class="card tracking-card">
        <h2>Основні дані трекінгу</h2>

        <form class="form" @submit.prevent="saveTracking">
          <select v-model="trackingForm.currentStage" class="select">
            <option value="auction">Аукціон</option>
            <option value="purchase">Викуп</option>
            <option value="shipping">Відправка</option>
            <option value="customs">Митниця</option>
            <option value="delivery">Доставка</option>
            <option value="completed">Завершено</option>
          </select>

          <input
              v-model="trackingForm.estimatedDeliveryDate"
              type="date"
              class="input"
          />

          <textarea
              v-model="trackingForm.note"
              class="textarea"
              placeholder="Загальна примітка до доставки"
          ></textarea>

          <button type="submit" class="btn" :disabled="saveLoading">
            {{ saveLoading ? 'Збереження...' : 'Зберегти трекінг' }}
          </button>
        </form>
      </section>

      <section class="card tracking-card">
        <h2>Додати оновлення етапу</h2>

        <form class="form" @submit.prevent="addStage">
          <select v-model="stageForm.stage" class="select">
            <option value="auction">Аукціон</option>
            <option value="purchase">Викуп</option>
            <option value="shipping">Відправка</option>
            <option value="customs">Митниця</option>
            <option value="delivery">Доставка</option>
            <option value="completed">Завершено</option>
          </select>

          <select v-model="stageForm.status" class="select">
            <option value="pending">Очікує</option>
            <option value="in_progress">В процесі</option>
            <option value="completed">Завершено</option>
          </select>

          <textarea
              v-model="stageForm.description"
              class="textarea"
              placeholder="Опис оновлення"
          ></textarea>

          <button type="submit" class="btn" :disabled="stageLoading">
            {{ stageLoading ? 'Додавання...' : 'Додати оновлення' }}
          </button>
        </form>
      </section>

      <section v-if="tracking" class="card tracking-card">
        <h2>Поточний трекінг</h2>

        <p class="meta-text">
          Поточний етап: {{ tracking.currentStageLabel }}
        </p>

        <p class="meta-text" v-if="tracking.estimatedDeliveryDate">
          Орієнтовна дата доставки: {{ tracking.estimatedDeliveryDate }}
        </p>

        <DeliveryTimeline
            :stages="tracking.stages"
            :current-stage="tracking.currentStage"
        />
      </section>

      <section v-if="tracking" class="card tracking-card">
        <h2>Історія оновлень</h2>

        <div v-if="tracking.history.length === 0" class="message">
          Оновлень поки немає.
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

      <router-link to="/admin/orders" class="btn back-btn">
        Назад до заявок
      </router-link>
    </div>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { useRoute } from 'vue-router'
import api from '../api/axios'
import DeliveryTimeline from '../components/DeliveryTimeline.vue'
import { useNotifications } from '../composables/notifications'
import StatusBadge from '../components/StatusBadge.vue'

const route = useRoute()
const { notifySuccess, notifyError } = useNotifications()

const tracking = ref(null)
const loading = ref(true)
const saveLoading = ref(false)
const stageLoading = ref(false)

const trackingForm = reactive({
  currentStage: 'auction',
  estimatedDeliveryDate: '',
  note: ''
})

const stageForm = reactive({
  stage: 'auction',
  status: 'in_progress',
  description: ''
})

function formatDate(date) {
  if (!date) return ''
  return new Date(date).toLocaleString('uk-UA')
}

function fillTrackingForm(data) {
  trackingForm.currentStage = data.currentStage || 'auction'
  trackingForm.estimatedDeliveryDate = data.estimatedDeliveryDate || ''
  trackingForm.note = data.note || ''
  stageForm.stage = data.currentStage || 'auction'
}

async function fetchTracking() {
  loading.value = true

  try {
    const response = await api.get(`/orders/${route.params.id}/tracking`)
    tracking.value = response.data
    fillTrackingForm(response.data)
  } catch {
    tracking.value = null
  } finally {
    loading.value = false
  }
}

async function saveTracking() {
  saveLoading.value = true

  try {
    const response = await api.post(`/admin/orders/${route.params.id}/tracking`, {
      currentStage: trackingForm.currentStage,
      estimatedDeliveryDate: trackingForm.estimatedDeliveryDate || null,
      note: trackingForm.note
    })

    tracking.value = response.data.tracking
    fillTrackingForm(response.data.tracking)
    notifySuccess('Трекінг збережено.')
  } catch (err) {
    notifyError(err.response?.data?.message || 'Не вдалося зберегти трекінг.')
  } finally {
    saveLoading.value = false
  }
}

async function addStage() {
  stageLoading.value = true

  try {
    const response = await api.post(`/admin/orders/${route.params.id}/tracking/stages`, {
      stage: stageForm.stage,
      status: stageForm.status,
      description: stageForm.description
    })

    tracking.value = response.data.tracking
    fillTrackingForm(response.data.tracking)
    stageForm.description = ''
    notifySuccess('Оновлення доставки додано.')
  } catch (err) {
    notifyError(err.response?.data?.message || 'Не вдалося додати оновлення.')
  } finally {
    stageLoading.value = false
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
  margin-bottom: 16px;
}

.history-list {
  display: grid;
  gap: 12px;
}

.history-item {
  padding: 14px;
  border-radius: 12px;
  background: #f9fafb;
  border: 1px solid #e5e7eb;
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