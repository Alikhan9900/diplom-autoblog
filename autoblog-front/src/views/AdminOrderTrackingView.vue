<template>
  <div>
    <h1 class="page-title">Керування доставкою</h1>

    <router-link to="/admin/orders" class="admin-back-link">
      ← Назад до заявок
    </router-link>

    <div v-if="loading" class="message">
      Завантаження...
    </div>

    <div v-else class="tracking-layout">
      <section class="card tracking-card">
        <h2>Поточний стан доставки</h2>

        <div v-if="!tracking" class="empty-tracking">
          <div class="empty-icon">📦</div>

          <div>
            <h3>Трекінг ще не створено</h3>
            <p>
              Заповніть форму нижче, щоб створити перше оновлення доставки
              для цієї заявки.
            </p>
          </div>
        </div>

        <div v-else class="current-tracking">
          <div class="current-main">
            <div>
              <span class="small-label">Поточний етап</span>
              <h3>{{ tracking.currentStageLabel }}</h3>
            </div>

            <div v-if="tracking.estimatedDeliveryDate">
              <span class="small-label">Орієнтовна дата доставки</span>
              <h3>{{ tracking.estimatedDeliveryDate }}</h3>
            </div>
          </div>

          <p v-if="tracking.note" class="tracking-note">
            {{ tracking.note }}
          </p>

          <DeliveryTimeline
              :stages="tracking.stages"
              :current-stage="tracking.currentStage"
          />
        </div>
      </section>

      <section class="card tracking-card">
        <h2>Оновити доставку</h2>

        <p class="form-hint">
          Після збереження система оновить поточний етап доставки,
          додасть запис в історію та надішле користувачу повідомлення.
        </p>

        <form class="form" @submit.prevent="saveDeliveryUpdate">
          <div class="form-grid">
            <div class="field">
              <label>Поточний етап</label>

              <select v-model="form.stage" class="select">
                <option value="auction">Аукціон</option>
                <option value="purchase">Викуп</option>
                <option value="shipping">Відправка</option>
                <option value="customs">Митниця</option>
                <option value="delivery">Доставка</option>
                <option value="completed">Завершено</option>
              </select>
            </div>

            <div class="field">
              <label>Статус етапу</label>

              <select v-model="form.status" class="select">
                <option value="pending">Очікує</option>
                <option value="in_progress">В процесі</option>
                <option value="completed">Завершено</option>
              </select>
            </div>

            <div class="field full">
              <label>Орієнтовна дата доставки</label>

              <input
                  v-model="form.estimatedDeliveryDate"
                  type="date"
                  class="input"
              />
            </div>
          </div>

          <div class="field">
            <label>Загальна примітка до доставки</label>

            <textarea
                v-model="form.note"
                class="textarea"
                placeholder="Наприклад: авто передано перевізнику, очікується прибуття на майданчик..."
            ></textarea>
          </div>

          <div class="field">
            <label>Опис оновлення для історії</label>

            <textarea
                v-model="form.description"
                class="textarea"
                placeholder="Наприклад: автомобіль прибув на митний склад, документи передано брокеру..."
            ></textarea>
          </div>

          <div v-if="error" class="message message-error">
            {{ error }}
          </div>

          <button type="submit" class="btn" :disabled="saving">
            {{ saving ? 'Збереження...' : 'Зберегти оновлення доставки' }}
          </button>
        </form>
      </section>

      <section v-if="tracking" class="card tracking-card">
        <h2>Історія доставки</h2>

        <div v-if="tracking.history.length === 0" class="message">
          Оновлень поки немає.
        </div>

        <div v-else class="history-list">
          <div
              v-for="item in tracking.history"
              :key="item.id"
              class="history-item"
          >
            <div class="history-head">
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
    </div>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { useRoute } from 'vue-router'
import api from '../api/axios'
import DeliveryTimeline from '../components/DeliveryTimeline.vue'
import StatusBadge from '../components/StatusBadge.vue'
import { useNotifications } from '../composables/notifications'

const route = useRoute()
const { notifySuccess, notifyError } = useNotifications()

const tracking = ref(null)
const loading = ref(true)
const saving = ref(false)
const error = ref('')

const form = reactive({
  stage: 'auction',
  status: 'in_progress',
  estimatedDeliveryDate: '',
  note: '',
  description: ''
})

function formatDate(date) {
  if (!date) return ''
  return new Date(date).toLocaleString('uk-UA')
}

function fillFormFromTracking(data) {
  form.stage = data.currentStage || 'auction'
  form.estimatedDeliveryDate = data.estimatedDeliveryDate || ''
  form.note = data.note || ''
}

function validateForm() {
  const errors = []

  if (!form.stage) {
    errors.push('Оберіть етап доставки.')
  }

  if (!form.status) {
    errors.push('Оберіть статус етапу.')
  }

  if (form.description.trim() && form.description.trim().length < 5) {
    errors.push('Опис оновлення має містити мінімум 5 символів.')
  }

  if (form.description.length > 1000) {
    errors.push('Опис оновлення не повинен перевищувати 1000 символів.')
  }

  if (form.note.length > 1000) {
    errors.push('Загальна примітка не повинна перевищувати 1000 символів.')
  }

  return errors
}

async function fetchTracking() {
  loading.value = true
  error.value = ''

  try {
    const response = await api.get(`/orders/${route.params.id}/tracking`)
    tracking.value = response.data
    fillFormFromTracking(response.data)
  } catch (err) {
    if (err.response?.status === 404) {
      tracking.value = null
    } else {
      error.value = err.response?.data?.message || 'Не вдалося завантажити трекінг.'
    }
  } finally {
    loading.value = false
  }
}

async function saveDeliveryUpdate() {
  error.value = ''

  const validationErrors = validateForm()

  if (validationErrors.length > 0) {
    error.value = validationErrors.join(' ')
    return
  }

  saving.value = true

  try {
    const trackingResponse = await api.post(`/admin/orders/${route.params.id}/tracking`, {
      currentStage: form.stage,
      estimatedDeliveryDate: form.estimatedDeliveryDate || null,
      note: form.note.trim()
    })

    tracking.value = trackingResponse.data.tracking

    const stageResponse = await api.post(`/admin/orders/${route.params.id}/tracking/stages`, {
      stage: form.stage,
      status: form.status,
      description: form.description.trim()
    })

    tracking.value = stageResponse.data.tracking

    fillFormFromTracking(stageResponse.data.tracking)
    form.status = 'in_progress'
    form.description = ''

    notifySuccess('Оновлення доставки збережено.')
  } catch (err) {
    const message = err.response?.data?.message || 'Не вдалося зберегти оновлення доставки.'
    error.value = message
    notifyError(message)
  } finally {
    saving.value = false
  }
}

onMounted(() => {
  fetchTracking()
})
</script>

<style scoped>
.admin-back-link {
  display: inline-block;
  margin-bottom: 18px;
  color: #2563eb;
  font-weight: 600;
}

.tracking-layout {
  display: grid;
  gap: 22px;
}

.tracking-card {
  padding: 24px;
}

.tracking-card h2 {
  margin-top: 0;
  margin-bottom: 16px;
}

.empty-tracking {
  display: flex;
  gap: 16px;
  align-items: flex-start;
  padding: 18px;
  border-radius: 14px;
  background: #eff6ff;
  border: 1px solid #dbeafe;
}

.empty-icon {
  width: 52px;
  height: 52px;
  display: grid;
  place-items: center;
  border-radius: 16px;
  background: white;
  font-size: 28px;
}

.empty-tracking h3 {
  margin: 0 0 6px;
}

.empty-tracking p {
  margin: 0;
  color: #4b5563;
  line-height: 1.6;
}

.current-tracking {
  display: grid;
  gap: 18px;
}

.current-main {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 14px;
}

.current-main > div {
  padding: 16px;
  border-radius: 14px;
  background: #f9fafb;
  border: 1px solid #e5e7eb;
}

.small-label {
  display: block;
  color: #6b7280;
  font-size: 13px;
  margin-bottom: 6px;
}

.current-main h3 {
  margin: 0;
  font-size: 20px;
}

.tracking-note {
  margin: 0;
  padding: 14px;
  border-radius: 12px;
  background: #f9fafb;
  border: 1px solid #e5e7eb;
  line-height: 1.6;
}

.form-hint {
  margin-top: -8px;
  margin-bottom: 16px;
  color: #6b7280;
  line-height: 1.6;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 12px;
}

.field {
  display: grid;
  gap: 8px;
}

.field label {
  font-weight: 700;
  color: #374151;
}

.full {
  grid-column: 1 / -1;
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

.history-head {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  align-items: center;
  flex-wrap: wrap;
}

.description {
  line-height: 1.6;
  margin-bottom: 8px;
}

@media (max-width: 768px) {
  .form-grid {
    grid-template-columns: 1fr;
  }

  .full {
    grid-column: auto;
  }

  .empty-tracking {
    flex-direction: column;
  }
}
</style>