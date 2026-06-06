<template>
  <div>
    <h1 class="page-title">Автомобільні майданчики</h1>

    <router-link to="/admin" class="admin-back-link">
      ← Назад в адмін-панель
    </router-link>

    <section class="card form-card lot-form-card">
      <h2>{{ editingLotId ? 'Редагувати майданчик' : 'Створити майданчик' }}</h2>

      <form class="form" @submit.prevent="saveLot">
        <div class="form-grid">
          <input
              v-model="form.name"
              class="input"
              placeholder="Назва майданчика *"
          />

          <input
              v-model="form.city"
              class="input"
              placeholder="Місто *"
          />

          <input
              v-model="form.address"
              class="input full"
              placeholder="Адреса *"
          />

          <input
              v-model="form.phone"
              class="input"
              placeholder="Телефон"
          />

          <input
              v-model="form.workingHours"
              class="input"
              placeholder="Графік роботи"
          />
        </div>

        <textarea
            v-model="form.description"
            class="textarea"
            placeholder="Опис майданчика"
        ></textarea>

        <div class="actions">
          <button type="submit" class="btn" :disabled="saving">
            {{ saving ? 'Збереження...' : editingLotId ? 'Оновити' : 'Створити' }}
          </button>

          <button
              v-if="editingLotId"
              type="button"
              class="btn cancel-btn"
              @click="cancelEdit"
          >
            Скасувати
          </button>
        </div>
      </form>

      <div v-if="error" class="message message-error">
        {{ error }}
      </div>
    </section>

    <section class="card list-card">
      <h2>Список майданчиків</h2>

      <div v-if="loading" class="message">Завантаження...</div>

      <EmptyState
          v-else-if="lots.length === 0"
          icon="🏢"
          title="Майданчики ще не додані"
          description="Створіть перший автомобільний майданчик або філію, щоб прив’язувати до нього автомобілі."
      />

      <div v-else class="lots-list">
        <article
            v-for="lot in lots"
            :key="lot.id"
            class="lot-item"
        >
          <div>
            <h3>{{ lot.name }}</h3>

            <p class="meta-text">
              {{ lot.city }}, {{ lot.address }}
            </p>

            <p class="meta-text">
              Телефон: {{ lot.phone || '—' }} · Графік: {{ lot.workingHours || '—' }}
            </p>

            <p class="meta-text">
              Авто на майданчику: {{ lot.carsCount }}
            </p>

            <p v-if="lot.description" class="description">
              {{ lot.description }}
            </p>
          </div>

          <div class="lot-actions">
            <button class="btn" @click="startEdit(lot)">
              Редагувати
            </button>

            <button class="btn btn-danger" @click="deleteLot(lot)">
              Видалити
            </button>
          </div>
        </article>
      </div>
    </section>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import api from '../api/axios'
import { useNotifications } from '../composables/notifications'
import EmptyState from '../components/EmptyState.vue'

const { notifySuccess, notifyError } = useNotifications()

const lots = ref([])
const loading = ref(true)
const saving = ref(false)
const error = ref('')
const editingLotId = ref(null)

const form = reactive({
  name: '',
  city: '',
  address: '',
  phone: '',
  workingHours: '',
  description: ''
})

function resetForm() {
  form.name = ''
  form.city = ''
  form.address = ''
  form.phone = ''
  form.workingHours = ''
  form.description = ''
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

async function fetchLots() {
  loading.value = true

  try {
    const response = await api.get('/car-lots')
    lots.value = response.data
  } catch {
    notifyError('Не вдалося завантажити майданчики.')
  } finally {
    loading.value = false
  }
}

function startEdit(lot) {
  editingLotId.value = lot.id
  error.value = ''

  form.name = lot.name || ''
  form.city = lot.city || ''
  form.address = lot.address || ''
  form.phone = lot.phone || ''
  form.workingHours = lot.workingHours || ''
  form.description = lot.description || ''
}

function cancelEdit() {
  editingLotId.value = null
  error.value = ''
  resetForm()
}

async function saveLot() {
  saving.value = true
  error.value = ''

  try {
    const payload = {
      name: form.name,
      city: form.city,
      address: form.address,
      phone: form.phone,
      workingHours: form.workingHours,
      description: form.description
    }

    let response

    if (editingLotId.value) {
      response = await api.put(`/car-lots/${editingLotId.value}`, payload)
    } else {
      response = await api.post('/car-lots', payload)
    }

    notifySuccess(response.data.message)

    editingLotId.value = null
    resetForm()
    await fetchLots()
  } catch (err) {
    const message = collectErrors(err, 'Не вдалося зберегти майданчик.')
    error.value = message
    notifyError(message)
  } finally {
    saving.value = false
  }
}

async function deleteLot(lot) {
  const confirmed = window.confirm(`Видалити майданчик "${lot.name}"?`)

  if (!confirmed) return

  try {
    await api.delete(`/car-lots/${lot.id}`)
    notifySuccess('Майданчик видалено.')
    await fetchLots()
  } catch (err) {
    notifyError(err.response?.data?.message || 'Не вдалося видалити майданчик.')
  }
}

onMounted(() => {
  fetchLots()
})
</script>

<style scoped>
.admin-back-link {
  display: inline-block;
  margin-bottom: 18px;
  color: #2563eb;
  font-weight: 600;
}

.lot-form-card {
  margin-bottom: 24px;
}

.lot-form-card h2,
.list-card h2 {
  margin-top: 0;
  margin-bottom: 16px;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 12px;
}

.full {
  grid-column: 1 / -1;
}

.actions,
.lot-actions {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

.cancel-btn {
  background: #6b7280;
}

.list-card {
  padding: 24px;
}

.lots-list {
  display: grid;
  gap: 14px;
}

.lot-item {
  padding: 18px;
  border-radius: 14px;
  background: #f9fafb;
  border: 1px solid #e5e7eb;
  display: flex;
  justify-content: space-between;
  gap: 18px;
  align-items: flex-start;
}

.lot-item h3 {
  margin: 0 0 8px;
}

.description {
  margin-bottom: 0;
  line-height: 1.6;
}

@media (max-width: 768px) {
  .form-grid {
    grid-template-columns: 1fr;
  }

  .full {
    grid-column: auto;
  }

  .lot-item {
    flex-direction: column;
  }
}
</style>